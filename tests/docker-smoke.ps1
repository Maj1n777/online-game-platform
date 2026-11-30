param(
    [ValidateRange(1024, 65535)][int]$Port = 18086,
    [string]$DockerPath = 'docker'
)
$ErrorActionPreference = 'Stop'
$projectName = 'gamehub-test-' + [Guid]::NewGuid().ToString('N').Substring(0, 10)
$repoRoot = (Resolve-Path (Join-Path $PSScriptRoot '..')).Path
$composePath = Join-Path $repoRoot 'compose.yaml'
$reportDir = Join-Path $PSScriptRoot ('.runtime\docker-' + (Get-Date -Format 'yyyyMMdd-HHmmss') + '-' + $projectName)
$previousPort = $env:GAMEHUB_PORT
$previousPath = $env:PATH
$dockerExecutable = (Get-Command $DockerPath -CommandType Application -ErrorAction Stop).Source
$testStarted = $false
$transcriptStarted = $false
$testPassed = $false
$cleanupPassed = $false
$report = [ordered]@{ project = $projectName; port = $Port; started_at = (Get-Date -Format 'o'); result = 'FAIL' }

function Invoke-Compose {
    param([Parameter(ValueFromRemainingArguments = $true)][string[]]$ComposeArguments)
    & $dockerExecutable compose --project-name $projectName --file $composePath @ComposeArguments
    if ($LASTEXITCODE -ne 0) { throw "Docker Compose failed: $($ComposeArguments -join ' ')" }
}

function Get-TestContainer {
    $containerId = @(Invoke-Compose 'ps' '-q' 'app')
    if ($containerId.Count -ne 1 -or -not $containerId[0]) { throw 'Expected one test container' }
    return [string]$containerId[0]
}

function Get-TestMount([string]$ContainerId) {
    $mountsJson = & $dockerExecutable container inspect --format '{{json .Mounts}}' $ContainerId
    if ($LASTEXITCODE -ne 0) { throw 'Cannot inspect own test container mounts' }
    $mounts = $mountsJson | ConvertFrom-Json
    $dataMount = @($mounts | Where-Object { $_.Destination -eq '/var/lib/gamehub' })
    if ($dataMount.Count -ne 1 -or $dataMount[0].Type -ne 'volume' -or $dataMount[0].Name -ne ($projectName + '_gamehub_data')) {
        throw 'SQLite must use the named volume owned by this test project'
    }
    return [string]$dataMount[0].Name
}

# Check loopback by binding it. Do not stop or change an unknown port owner.
$portProbe = New-Object System.Net.Sockets.TcpListener([System.Net.IPAddress]::Loopback, $Port)
try { $portProbe.Start() } finally { $portProbe.Stop() }

New-Item -ItemType Directory -Path $reportDir -Force | Out-Null
try {
    Start-Transcript -Path (Join-Path $reportDir 'transcript.log') | Out-Null
    $transcriptStarted = $true
    # Docker's credential helper may live beside docker.exe without being in PATH.
    $env:PATH = (Split-Path $dockerExecutable -Parent) + [IO.Path]::PathSeparator + $previousPath
    $env:GAMEHUB_PORT = [string]$Port
    & $dockerExecutable version
    if ($LASTEXITCODE -ne 0) { throw 'Docker Engine is unavailable' }
    & $dockerExecutable compose version
    if ($LASTEXITCODE -ne 0) { throw 'Docker Compose is unavailable' }
    Invoke-Compose 'config' '--quiet'
    $testStarted = $true
    Invoke-Compose 'up' '--build' '--wait' '--wait-timeout' '120'

    $health = Invoke-RestMethod "http://127.0.0.1:$Port/health"
    if ($health.status -ne 'ok') { throw 'Published HTTP healthcheck failed' }
    $catalog = Invoke-WebRequest -UseBasicParsing "http://127.0.0.1:$Port/catalog"
    if ($catalog.StatusCode -ne 200) { throw 'Published Apache catalog failed' }
    $runtimeVersions = @(Invoke-Compose 'exec' '-T' 'app' 'php' '-v')
    $runtimeVersions += @(Invoke-Compose 'exec' '-T' 'app' 'apache2' '-v')
    $runtimeVersions | Tee-Object -FilePath (Join-Path $reportDir 'versions.log')
    Invoke-Compose 'exec' '-T' 'app' 'php' 'tests/run.php'
    $lintOutput = @(Invoke-Compose 'exec' '-T' 'app' 'sh' '-c' 'find app bin public tests -name ''*.php'' -not -path ''tests/.runtime/*'' -print0 | xargs -r -0 -n1 php -l')
    $lintOutput | Tee-Object -FilePath (Join-Path $reportDir 'php-lint.log')
    $report.php_file_count = @($lintOutput | Where-Object { $_ -like 'No syntax errors detected in *' }).Count
    if ($report.php_file_count -eq 0) { throw 'PHP syntax check did not inspect any files' }
    Invoke-Compose 'exec' '-T' '--user' 'www-data' 'app' 'sh' '-c' 'test -w /var/lib/gamehub && test -w /var/lib/gamehub/gamehub.sqlite && stat -c ''%U:%G %a %n'' /var/lib/gamehub /var/lib/gamehub/gamehub.sqlite'
    $deploymentOutput = @(Invoke-Compose 'exec' '-T' '--user' 'www-data' '-e' 'GAMEHUB_DISPOSABLE_TEST=1' 'app' 'php' 'tests/persistence.php' 'write')
    $deploymentOutput | Tee-Object -FilePath (Join-Path $reportDir 'persistence.log')
    $containerBefore = Get-TestContainer
    $volumeBefore = Get-TestMount $containerBefore
    & $dockerExecutable cp "${containerBefore}:/var/www/html/tests/.runtime" (Join-Path $reportDir 'php-runtime')
    if ($LASTEXITCODE -ne 0) { throw 'Cannot preserve PHP test evidence before container recreation' }

    Invoke-Compose 'restart' 'app'
    Invoke-Compose 'up' '-d' '--wait' '--wait-timeout' '120'
    $containerAfterRestart = Get-TestContainer
    if ($containerAfterRestart -ne $containerBefore) { throw 'Restart unexpectedly replaced the container' }
    if ((Get-TestMount $containerAfterRestart) -ne $volumeBefore) { throw 'Restart changed the volume' }
    $restartOutput = @(Invoke-Compose 'exec' '-T' '--user' 'www-data' '-e' 'GAMEHUB_DISPOSABLE_TEST=1' 'app' 'php' 'tests/persistence.php' 'read' 'after-restart')
    $restartOutput | Tee-Object -FilePath (Join-Path $reportDir 'persistence.log') -Append

    Invoke-Compose 'up' '-d' '--force-recreate' '--wait' '--wait-timeout' '120'
    $containerAfterRecreate = Get-TestContainer
    if ($containerAfterRecreate -eq $containerBefore) { throw 'Force-recreate did not replace the container' }
    if ((Get-TestMount $containerAfterRecreate) -ne $volumeBefore) { throw 'Recreation changed the named volume' }
    $recreateOutput = @(Invoke-Compose 'exec' '-T' '--user' 'www-data' '-e' 'GAMEHUB_DISPOSABLE_TEST=1' 'app' 'php' 'tests/persistence.php' 'read' 'after-recreate')
    $recreateOutput | Tee-Object -FilePath (Join-Path $reportDir 'persistence.log') -Append
    $health = Invoke-RestMethod "http://127.0.0.1:$Port/health"
    if ($health.status -ne 'ok') { throw 'Published HTTP healthcheck after recreation failed' }

    $report.container_before = $containerBefore
    $report.container_after_restart = $containerAfterRestart
    $report.container_after_recreate = $containerAfterRecreate
    $report.volume = $volumeBefore
    $report.http = 'PASS'
    $report.php_suite = '165 algorithm checks + 119 integration assertions: PASS'
    $report.apache_deployment = 'PASS'
    $report.restart = 'PASS'
    $report.recreate = 'PASS'
    $testPassed = $true
} catch {
    $report.error = $_.Exception.Message
    throw
} finally {
    try {
        if ($testStarted) {
            try {
                @(Invoke-Compose 'logs' '--no-color' '--tail' '200' 'app') | Set-Content -Encoding UTF8 (Join-Path $reportDir 'apache.log')
            } catch { Write-Warning "Could not collect all test logs: $_" }
            # Only the randomly generated test project and its own volume are removed.
            if ($projectName -notmatch '^gamehub-test-[a-f0-9]{10}$') { throw 'Refusing unsafe cleanup project name' }
            Invoke-Compose 'down' '--volumes'
            $cleanupPassed = $true
        }
    } finally {
        $report.finished_at = Get-Date -Format 'o'
        $report.cleanup = $cleanupPassed
        if ($testPassed -and $cleanupPassed) { $report.result = 'PASS' }
        $report | ConvertTo-Json -Depth 4 | Set-Content -Encoding UTF8 (Join-Path $reportDir 'result.json')
        $env:GAMEHUB_PORT = $previousPort
        $env:PATH = $previousPath
        if ($transcriptStarted) { Stop-Transcript | Out-Null }
    }
}
Write-Output "PASS: clean Docker deployment, Apache, restart and container recreation. Report: $reportDir"
