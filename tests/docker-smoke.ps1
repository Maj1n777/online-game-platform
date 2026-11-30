param([int]$Port = 18086)
$ErrorActionPreference = 'Stop'
$projectName = 'gamehub-test-' + [Guid]::NewGuid().ToString('N').Substring(0, 10)
$composePath = Join-Path $PSScriptRoot '..\compose.yaml'
$previousPort = $env:GAMEHUB_PORT
if (Get-NetTCPConnection -LocalPort $Port -ErrorAction SilentlyContinue) {
    throw "Порт $Port занят. Выберите другой: -Port 18087"
}
function Assert-DockerSuccess([string]$Stage) {
    if ($LASTEXITCODE -ne 0) { throw "Ошибка Docker на этапе: $Stage" }
}
try {
    $env:GAMEHUB_PORT = [string]$Port
    docker compose -p $projectName -f $composePath up --build --wait --wait-timeout 120
    Assert-DockerSuccess 'чистый запуск'
    $health = Invoke-RestMethod "http://127.0.0.1:$Port/health"
    if ($health.status -ne 'ok') { throw 'Healthcheck не пройден' }
    docker compose -p $projectName -f $composePath exec -T app php tests/run.php
    Assert-DockerSuccess 'автотесты'
    docker compose -p $projectName -f $composePath exec -T --user www-data -e GAMEHUB_DISPOSABLE_TEST=1 app php tests/persistence.php write
    Assert-DockerSuccess 'запись тестовых данных'
    docker compose -p $projectName -f $composePath up -d --force-recreate --wait --wait-timeout 120
    Assert-DockerSuccess 'пересоздание контейнера'
    docker compose -p $projectName -f $composePath exec -T --user www-data -e GAMEHUB_DISPOSABLE_TEST=1 app php tests/persistence.php read
    Assert-DockerSuccess 'сохранение данных'
    Write-Output 'PASS: чистое развёртывание Docker и сохранность данных после пересоздания контейнера.'
} finally {
    # Only the randomly named disposable project and its own volume are removed.
    docker compose -p $projectName -f $composePath down --volumes
    $env:GAMEHUB_PORT = $previousPort
}
