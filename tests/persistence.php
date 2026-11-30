<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';
require __DIR__ . '/HttpClient.php';

use App\Core\Database;
use App\Models\Room;
use App\Models\Statistics;
use App\Models\User;
use GameHubTests\HttpClient;

// Requires the disposable Compose project created by docker-smoke.ps1.
if (PHP_SAPI !== 'cli' || getenv('GAMEHUB_DISPOSABLE_TEST') !== '1') {
    fwrite(STDERR, "Only for a disposable Docker test container.\n");
    exit(1);
}

function verify(bool $condition, string $label): void
{
    if (!$condition) throw new RuntimeException('FAIL: ' . $label);
}

function status(array $response, int $expected, string $label): array
{
    verify($response['status'] === $expected, $label . ': HTTP ' . $response['status']);
    return $response;
}

/** Compare logical rows, not SQLite file bytes, which WAL/checkpoints may change. */
function snapshot(): array
{
    $data = [];
    foreach (['users', 'games', 'rooms', 'moves', 'results'] as $table) {
        $data[$table] = Database::query('SELECT * FROM ' . $table . ' ORDER BY ' . ($table === 'results' ? 'room_id' : 'id'))->fetchAll();
    }
    return $data;
}

function loginPlayer(): HttpClient
{
    $client = new HttpClient('http://127.0.0.1');
    status($client->get('/login'), 200, 'Apache login form');
    status($client->post('/login', ['username' => 'PersistenceOne', 'password' => 'Deployment-fixture-only-26']), 303, 'Apache login after container lifecycle');
    return $client;
}

try {
    $expectedPath = dirname((string) getenv('APP_DB')) . '/deployment-expected.json';
    if (($argv[1] ?? '') === 'write') {
        verify((int) Database::query('SELECT COUNT(*) FROM users')->fetchColumn() === 0, 'fresh volume has no users');
        verify((int) Database::query('SELECT COUNT(*) FROM rooms')->fetchColumn() === 0, 'fresh volume has no rooms');
        verify((int) Database::query('SELECT COUNT(*) FROM games')->fetchColumn() === 2, 'catalog seeded automatically');
        $guest = new HttpClient('http://127.0.0.1');
        foreach (['/', '/catalog', '/health', '/css/app.css', '/js/app.js', '/favicon.svg'] as $path) {
            status($guest->get($path), 200, 'Apache route ' . $path);
        }
        foreach (['/missing-page', '/app/Database/schema.sql', '/storage/gamehub.sqlite', '/bin/create-admin.php', '/.git/config'] as $path) {
            status($guest->get($path), 404, 'public directory isolation ' . $path);
        }
        $home = $guest->get('/');
        verify((bool) preg_grep('/^Content-Security-Policy:/i', $home['headers']), 'CSP delivered by Apache');
        status($guest->get('/admin'), 401, 'anonymous admin access');
        status($guest->post('/rooms', ['game_id' => 1], false), 403, 'Apache POST rejects missing CSRF');

        $clients = [];
        foreach (['PersistenceOne', 'PersistenceTwo'] as $name) {
            $client = new HttpClient('http://127.0.0.1');
            $client->get('/register');
            status($client->post('/register', ['username' => $name, 'email' => strtolower($name) . '@example.test',
                'password' => 'Deployment-fixture-only-26', 'password_confirmation' => 'Deployment-fixture-only-26']), 303, 'Apache registration ' . $name);
            status($client->get('/dashboard'), 200, 'Apache authenticated profile');
            $clients[] = $client;
        }
        [$one, $two] = $clients;
        $hostId = (int) User::byUsername('PersistenceOne')['id'];
        status($one->post('/rooms', ['game_id' => 1]), 303, 'create tic-tac-toe through Apache');
        $finishedId = (int) Database::query('SELECT MAX(id) FROM rooms')->fetchColumn();
        status($two->post('/rooms/' . $finishedId . '/join'), 303, 'join through Apache');
        $state = status($one->get('/api/rooms/' . $finishedId), 200, 'initial polling')['json'];
        foreach ([0, 3, 1, 4, 2] as $ply => $action) {
            $state = status($clients[$ply % 2]->api('/api/rooms/' . $finishedId . '/move', [
                'action' => $action, 'version' => $state['version'],
            ]), 200, 'tic-tac-toe HTTP move')['json'];
        }
        verify($state['status'] === 'finished' && $state['result']['winner_id'] === $hostId, 'Apache saved winning result');
        status($one->post('/rooms', ['game_id' => 2]), 303, 'create active Connect Four through Apache');
        $activeId = (int) Database::query('SELECT MAX(id) FROM rooms')->fetchColumn();
        status($two->post('/rooms/' . $activeId . '/join'), 303, 'join Connect Four');
        $state = $one->get('/api/rooms/' . $activeId)['json'];
        foreach ([3, 4, 3] as $ply => $action) {
            $state = status($clients[$ply % 2]->api('/api/rooms/' . $activeId . '/move', [
                'action' => $action, 'version' => $state['version'],
            ]), 200, 'Connect Four HTTP move')['json'];
        }
        verify($state['board'][38] === 1 && $state['board'][39] === 2 && $state['board'][31] === 1, 'Apache gravity and alternating players');
        $peerState = status($two->get('/api/rooms/' . $activeId), 200, 'second session polling')['json'];
        verify($peerState['board'] === $state['board'] && $peerState['version'] === $state['version'], 'independent sessions receive the same board');

        $process = proc_open([PHP_BINARY, BASE_PATH . '/bin/create-admin.php'], [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, BASE_PATH);
        verify(is_resource($process), 'admin CLI starts as www-data');
        fwrite($pipes[0], "PersistenceAdmin\npersist-admin@example.test\nDeployment-admin-fixture-26\n");
        fclose($pipes[0]);
        $output = stream_get_contents($pipes[1]);
        $error = stream_get_contents($pipes[2]);
        fclose($pipes[1]); fclose($pipes[2]);
        verify(proc_close($process) === 0, 'admin CLI: ' . $error);
        $admin = new HttpClient('http://127.0.0.1');
        $admin->get('/login');
        status($admin->post('/login', ['username' => 'PersistenceAdmin', 'password' => 'Deployment-admin-fixture-26']), 303, 'admin login through Apache');
        status($admin->get('/admin?q=Persistence'), 200, 'admin panel through Apache');
        status($one->get('/admin'), 403, 'player denied admin panel through Apache');
        status($one->get('/history'), 200, 'history through Apache');
        status($one->get('/leaderboard'), 200, 'leaderboard through Apache');

        $snapshot = snapshot();
        file_put_contents($expectedPath, json_encode(['snapshot' => $snapshot, 'active_id' => $activeId,
            'host_id' => $hostId, 'state' => $state, 'stats' => Statistics::player($hostId)], JSON_THROW_ON_ERROR));
        echo 'PASS: fresh Apache deployment, two HTTP sessions, both games, admin CLI and permissions. Snapshot SHA-256: '
            . hash('sha256', json_encode($snapshot, JSON_THROW_ON_ERROR)) . "\n";
    } elseif (($argv[1] ?? '') === 'read') {
        verify(is_file($expectedPath), 'expected snapshot survives in the named volume');
        $expected = json_decode(file_get_contents($expectedPath), true, 64, JSON_THROW_ON_ERROR);
        $snapshot = snapshot();
        verify($snapshot === $expected['snapshot'], 'all user/game/room/move/result rows unchanged');
        verify(Statistics::player($expected['host_id']) === $expected['stats'], 'statistics unchanged');
        verify(Database::query('PRAGMA integrity_check')->fetchColumn() === 'ok', 'SQLite integrity');
        verify(Database::query('PRAGMA foreign_key_check')->fetchAll() === [], 'SQLite foreign keys');
        $client = loginPlayer();
        $state = status($client->get('/api/rooms/' . $expected['active_id']), 200, 'Apache retrieves saved active match')['json'];
        verify($state === $expected['state'], 'same board, version, players, current turn and status over HTTP');
        $history = status($client->get('/history'), 200, 'saved history after lifecycle');
        verify(str_contains($history['body'], 'Победа'), 'finished match remains in history');
        echo 'PASS: ' . ($argv[2] ?? 'persistence') . ': 3 users, 2 games, 2 rooms, 8 moves and 1 result unchanged; active board and finished history available through Apache. Snapshot SHA-256: '
            . hash('sha256', json_encode($snapshot, JSON_THROW_ON_ERROR)) . "\n";
    } else {
        throw new RuntimeException('Expected write or read');
    }
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . "\n");
    exit(1);
}
