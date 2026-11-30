<?php
declare(strict_types=1);

// No PHPUnit or Composer required. Never touches the application database.
$runtime = __DIR__ . '/.runtime/' . date('Ymd-His') . '-' . bin2hex(random_bytes(4));
mkdir($runtime . '/sessions', 0777, true);
putenv('APP_DB=' . $runtime . '/test.sqlite');
require dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\Database;
use App\Core\HttpException;
use App\Models\Room;
use App\Models\Statistics;
use App\Models\User;
use App\Services\AdminService;
use App\Services\AuthService;
use App\Services\RoomService;

$assertions = 0;
function expect(bool $value, string $label): void
{
    global $assertions;
    $assertions++;
    if (!$value) throw new RuntimeException('FAIL: ' . $label);
}
function expectStatus(array $response, int $status, string $label): void
{
    expect($response['status'] === $status, $label . ': expected ' . $status . ', got ' . $response['status'] . ' ' . substr($response['body'], 0, 250));
}
function denied(callable $action, int $status, string $label): void
{
    try {
        $action();
    } catch (HttpException $error) {
        expect($error->status === $status, $label);
        return;
    }
    throw new RuntimeException('FAIL: not rejected: ' . $label);
}

final class Client
{
    public string $cookie = '';
    public string $csrf = '';
    public function __construct(private string $base) {}

    public function request(string $method, string $path, array|string $data = [], bool $json = false, bool $csrf = true): array
    {
        $headers = ['Cookie: ' . $this->cookie, 'Connection: close'];
        if ($method === 'POST') {
            if ($json) {
                $headers[] = 'Content-Type: application/json';
                if ($csrf) $headers[] = 'X-CSRF-Token: ' . $this->csrf;
                $body = is_string($data) ? $data : json_encode($data, JSON_THROW_ON_ERROR);
            } else {
                $headers[] = 'Content-Type: application/x-www-form-urlencoded';
                $body = http_build_query(($csrf ? ['_csrf' => $this->csrf] : []) + $data);
            }
        } else {
            $body = '';
        }
        $context = stream_context_create(['http' => [
            'method' => $method, 'header' => implode("\r\n", $headers), 'content' => $body,
            'ignore_errors' => true, 'follow_location' => 0, 'timeout' => 5,
        ]]);
        $http_response_header = [];
        $response = @file_get_contents($this->base . $path, false, $context);
        if ($response === false || !$http_response_header) throw new RuntimeException('HTTP request failed: ' . $path);
        preg_match('/\s(\d{3})\s/', $http_response_header[0], $match);
        foreach ($http_response_header as $header) {
            if (preg_match('/^Set-Cookie: (gamehub_session=[^;]+)/i', $header, $cookie)) $this->cookie = $cookie[1];
        }
        if (preg_match('/name="csrf-token" content="([a-f0-9]+)"/', $response, $token)) $this->csrf = $token[1];
        return ['status' => (int) $match[1], 'body' => $response, 'headers' => $http_response_header, 'json' => json_decode($response, true)];
    }

    public function get(string $path): array { return $this->request('GET', $path); }
    public function post(string $path, array $data = [], bool $csrf = true): array { return $this->request('POST', $path, $data, false, $csrf); }
    public function api(string $path, array|string $data): array { return $this->request('POST', $path, $data, true); }
}

function startServer(string $runtime, int $port): mixed
{
    $process = proc_open([PHP_BINARY, '-d', 'session.save_path=' . $runtime . '/sessions', '-S', '127.0.0.1:' . $port,
        '-t', BASE_PATH . '/public', BASE_PATH . '/public/router.php'], [0 => ['pipe', 'r'], 1 => ['file', $runtime . '/server.log', 'a'], 2 => ['redirect', 1]], $pipes, BASE_PATH);
    if (!is_resource($process)) throw new RuntimeException('Unable to start PHP server');
    fclose($pipes[0]);
    $client = new Client('http://127.0.0.1:' . $port);
    for ($i = 0; $i < 50; $i++) {
        try {
            if ($client->get('/health')['status'] === 200) return $process;
        } catch (RuntimeException) {}
        usleep(100000);
    }
    proc_terminate($process);
    throw new RuntimeException('Server did not become ready: ' . $runtime . '/server.log');
}

function stopServer(mixed $process): void
{
    proc_terminate($process);
    proc_close($process);
}

function race(string $mode, int $room, array $users, int $version, string $runtime): array
{
    $barrier = $runtime . '/race-' . bin2hex(random_bytes(4));
    $workers = [];
    foreach ($users as $index => $user) {
        $process = proc_open([PHP_BINARY, __DIR__ . '/worker.php', $mode, (string) $room, (string) $user, '0', (string) $version, $barrier, (string) $index],
            [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, BASE_PATH);
        if (!is_resource($process)) throw new RuntimeException('Cannot start race worker');
        fclose($pipes[0]);
        $workers[] = [$process, $pipes];
    }
    $deadline = microtime(true) + 5;
    while (!is_file($barrier . '.0.ready') || !is_file($barrier . '.1.ready')) {
        if (microtime(true) > $deadline) throw new RuntimeException('Worker barrier timed out');
        usleep(1000);
    }
    touch($barrier . '.go');
    $statuses = [];
    foreach ($workers as [$process, $pipes]) {
        $output = stream_get_contents($pipes[1]);
        $errors = stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        $exit = proc_close($process);
        if ($exit !== 0) throw new RuntimeException('Worker failed: ' . $errors);
        $statuses[] = json_decode($output, true, 16, JSON_THROW_ON_ERROR)['status'];
    }
    sort($statuses);
    return $statuses;
}

$server = null;
$failed = false;
try {
    require __DIR__ . '/games.php';
    Database::transaction(static fn(PDO $db) => $db->exec(file_get_contents(BASE_PATH . '/app/Database/schema.sql')));
    expect((int) Database::query('PRAGMA user_version')->fetchColumn() === 1, 'schema version');
    $socket = stream_socket_server('tcp://127.0.0.1:0', $errno, $error);
    if (!$socket) throw new RuntimeException($error);
    $port = (int) substr(strrchr(stream_socket_get_name($socket, false), ':'), 1);
    fclose($socket);
    $server = startServer($runtime, $port);
    $base = 'http://127.0.0.1:' . $port;
    $guest = new Client($base);
    expectStatus($guest->get('/'), 200, 'public homepage');
    expectStatus($guest->get('/catalog'), 200, 'public catalog');
    expectStatus($guest->get('/dashboard'), 401, 'anonymous dashboard rejected');
    expectStatus($guest->get('/admin'), 401, 'anonymous admin rejected');
    expectStatus($guest->get('/no-such-page'), 404, 'HTML 404');
    expectStatus($guest->get('/api/rooms/999999'), 401, 'anonymous API rejected');
    expectStatus($guest->post('/register', [] , false), 403, 'CSRF required for registration');

    $password = 'Fixture-only-Password-25';
    $clients = [];
    $ids = [];
    foreach (['PlayerOne', 'PlayerTwo', 'PlayerThree'] as $name) {
        $client = new Client($base);
        $client->get('/register');
        $before = $client->cookie;
        expectStatus($client->post('/register', ['username' => $name, 'email' => strtolower($name) . '@example.test', 'password' => $password, 'password_confirmation' => $password]), 303, 'register ' . $name);
        expect($before !== $client->cookie, 'session regenerated on registration');
        expectStatus($client->get('/dashboard'), 200, 'registered dashboard');
        $clients[] = $client;
        $ids[] = (int) User::byUsername($name)['id'];
    }
    [$one, $two, $three] = $clients;
    [$id1, $id2, $id3] = $ids;
    expect(password_verify($password, User::find($id1)['password_hash']), 'password hash verifies');
    expect(User::find($id1)['password_hash'] !== $password, 'password not plaintext');
    $guest->get('/register');
    expectStatus($guest->post('/register', ['username' => 'playerone', 'email' => 'other@example.test', 'password' => $password, 'password_confirmation' => $password]), 409, 'case-insensitive unique username');
    expectStatus($guest->post('/register', ['username' => '<script>', 'email' => 'bad', 'password' => 'short', 'password_confirmation' => 'short']), 422, 'registration validation');
    $echo = $guest->post('/login', ['username' => '<script>alert(1)</script>', 'password' => 'incorrect']);
    expectStatus($echo, 422, 'invalid credentials rejected');
    expect(!str_contains($echo['body'], '<script>alert(1)</script>') && str_contains($echo['body'], '&lt;script&gt;'), 'HTML output escaped');
    $guest->get('/login');
    $oldCookie = $guest->cookie;
    expectStatus($guest->post('/login', ['username' => 'PlayerOne', 'password' => $password]), 303, 'login succeeds');
    expect($oldCookie !== $guest->cookie, 'session regenerated on login');
    $guest->get('/dashboard');
    expectStatus($guest->post('/logout'), 303, 'logout succeeds');
    expectStatus($guest->get('/dashboard'), 401, 'logged out session rejected');
    expectStatus($one->get('/admin'), 403, 'player cannot view admin');
    expectStatus($one->post('/admin/users/' . $id2 . '/block', ['blocked' => 1]), 403, 'player cannot block');
    expectStatus($one->post('/rooms', ['game_id' => 1], false), 403, 'room creation CSRF');
    expectStatus($one->post('/rooms', ['game_id' => ['1']]), 422, 'array injection rejected');
    echo "PASS: HTTP регистрация, авторизация, CSRF, XSS и роли.\n";

    $created = $one->post('/rooms', ['game_id' => 1]);
    expectStatus($created, 303, 'create room');
    $roomId = (int) Database::query('SELECT MAX(id) FROM rooms')->fetchColumn();
    expectStatus($one->get('/rooms/' . $roomId), 200, 'room page');
    $state = $one->get('/api/rooms/' . $roomId)['json'];
    expect($state['status'] === 'waiting', 'room starts waiting');
    expectStatus($one->post('/rooms/' . $roomId . '/join'), 409, 'self join rejected');
    expectStatus($two->post('/rooms/' . $roomId . '/join'), 303, 'second player joins');
    expectStatus($three->post('/rooms/' . $roomId . '/join'), 409, 'third player rejected');
    expectStatus($three->get('/api/rooms/' . $roomId), 403, 'foreign state hidden');
    expectStatus($three->get('/rooms/' . $roomId), 403, 'foreign room hidden');
    $state = $one->get('/api/rooms/' . $roomId)['json'];
    expect($state['status'] === 'active' && $state['turn_id'] === $id1, 'join automatically starts game');
    expectStatus($two->api('/api/rooms/' . $roomId . '/move', ['action' => 1, 'version' => $state['version']]), 409, 'wrong turn rejected');
    expectStatus($three->api('/api/rooms/' . $roomId . '/move', ['action' => 0, 'version' => $state['version']]), 403, 'foreign move rejected');
    expectStatus($one->api('/api/rooms/' . $roomId . '/move', '{bad json'), 422, 'invalid JSON rejected');
    $version = $state['version'];
    $state = $one->api('/api/rooms/' . $roomId . '/move', ['action' => 0, 'version' => $version])['json'];
    expect($state['board'][0] === 1 && $state['move_count'] === 1, 'first move saved');
    expectStatus($one->api('/api/rooms/' . $roomId . '/move', ['action' => 0, 'version' => $version]), 409, 'duplicate stale move rejected');
    expectStatus($two->api('/api/rooms/' . $roomId . '/move', ['action' => 0, 'version' => $state['version']]), 422, 'occupied cell rejected');
    expectStatus($two->api('/api/rooms/' . $roomId . '/move', ['action' => 9, 'version' => $state['version']]), 422, 'out of bounds HTTP rejected');
    foreach ([[1,3], [0,1], [1,4], [0,2]] as [$player, $action]) {
        $response = $clients[$player]->api('/api/rooms/' . $roomId . '/move', ['action' => $action, 'version' => $state['version'], 'winner_id' => $id3, 'status' => 'finished']);
        expectStatus($response, 200, 'legal tic-tac-toe move');
        $state = $response['json'];
    }
    expect($state['status'] === 'finished' && $state['result']['winner_id'] === $id1, 'server determines winner, ignores forged result');
    expect((int) Database::query('SELECT COUNT(*) FROM moves WHERE room_id = ?', [$roomId])->fetchColumn() === 5, 'five immutable moves');
    expect((int) Statistics::player($id1)['wins'] === 1, 'win counted');
    for ($i = 0; $i < 3; $i++) {
        $one->get('/api/rooms/' . $roomId);
        $one->get('/dashboard');
    }
    expect((int) Statistics::player($id1)['wins'] === 1, 'refresh does not duplicate win');
    expectStatus($one->api('/api/rooms/' . $roomId . '/move', ['action' => 5, 'version' => $state['version']]), 409, 'finished game rejects moves');
    expectStatus($one->get('/history'), 200, 'history renders');
    expectStatus($one->get('/leaderboard'), 200, 'leaderboard renders');
    expect(count(Room::history($id1)) === 1, 'history stores actual match');

    $draw = RoomService::create($id1, 1);
    RoomService::join($draw, $id2);
    foreach ([0,1,2,4,3,5,7,6,8] as $ply => $action) {
        RoomService::move($draw, $ply % 2 ? $id2 : $id1, $action, (int) Room::find($draw)['version']);
    }
    expect(Room::find($draw)['reason'] === 'draw', 'persisted tic-tac-toe draw');
    $four = RoomService::create($id1, 2);
    RoomService::join($four, $id2);
    foreach ([0,1,0,1,0,1,0] as $ply => $action) {
        $client = $ply % 2 ? $two : $one;
        $response = $client->api('/api/rooms/' . $four . '/move', ['action' => $action, 'version' => (int) Room::find($four)['version']]);
        expectStatus($response, 200, 'Connect Four HTTP move');
    }
    expect((int) Room::find($four)['winner_id'] === $id1, 'Connect Four result persisted');
    $fourDraw = RoomService::create($id1, 2);
    RoomService::join($fourDraw, $id2);
    // Reachable 42-ply draw; every intermediate position is sent through RoomService.
    foreach ([2,0,0,0,0,0,0,1,1,1,1,1,1,2,2,2,2,2,3,3,3,3,3,3,6,4,4,4,4,4,4,5,5,5,5,5,5,6,6,6,6,6] as $ply => $action) {
        RoomService::move($fourDraw, $ply % 2 ? $id2 : $id1, $action, (int) Room::find($fourDraw)['version']);
    }
    expect(Room::find($fourDraw)['reason'] === 'draw', 'reachable Connect Four draw persisted');
    expect((int) Room::find($fourDraw)['move_count'] === 42, 'Connect Four draw after 42 legal moves');
    $resignRoom = RoomService::create($id1, 2);
    RoomService::join($resignRoom, $id2);
    expectStatus($two->api('/api/rooms/' . $resignRoom . '/resign', ['version' => 1]), 200, 'resign');
    expect(Room::find($resignRoom)['reason'] === 'resign' && (int) Room::find($resignRoom)['winner_id'] === $id1, 'resign awards opponent');
    expectStatus($two->api('/api/rooms/' . $resignRoom . '/resign', ['version' => 1]), 409, 'repeat resignation rejected');
    $cancelRoom = RoomService::create($id1, 1);
    expectStatus($three->api('/api/rooms/' . $cancelRoom . '/cancel', ['version' => 0]), 403, 'foreign cancel rejected');
    expectStatus($one->api('/api/rooms/' . $cancelRoom . '/cancel', ['version' => 0]), 200, 'host cancels waiting');
    expect(Room::find($cancelRoom)['status'] === 'cancelled', 'cancelled state');
    expect((int) Database::query('SELECT COUNT(*) FROM results WHERE room_id = ?', [$cancelRoom])->fetchColumn() === 0, 'cancel not a result');
    expectStatus($one->get('/api/rooms/999999'), 404, 'API missing room');
    echo "PASS: комнаты, две игры, ничья, сдача, история и статистика без дублирования.\n";

    $concurrent = RoomService::create($id1, 1);
    expect(race('join', $concurrent, [$id2, $id3], 0, $runtime) === [200,409], 'concurrent joins allow exactly one guest');
    expect(race('move', $concurrent, [$id1, $id1], 1, $runtime) === [200,409], 'concurrent duplicate move committed once');
    expect((int) Room::find($concurrent)['move_count'] === 1, 'one move after writer race');
    expect((int) Database::query('SELECT COUNT(*) FROM moves WHERE room_id = ?', [$concurrent])->fetchColumn() === 1, 'one journal record after race');
    echo "PASS: гонки двух независимых PHP-процессов при подключении и повторном ходе.\n";

    $adminProcess = proc_open([PHP_BINARY, BASE_PATH . '/bin/create-admin.php'], [0 => ['pipe','r'], 1 => ['pipe','w'], 2 => ['pipe','w']], $adminPipes, BASE_PATH);
    fwrite($adminPipes[0], "AdminOne\nadmin@example.test\n{$password}\n");
    fclose($adminPipes[0]);
    $adminOutput = stream_get_contents($adminPipes[1]);
    $adminErrors = stream_get_contents($adminPipes[2]);
    fclose($adminPipes[1]); fclose($adminPipes[2]);
    expect(proc_close($adminProcess) === 0, 'CLI create admin: ' . $adminErrors);
    $adminId = (int) User::byUsername('AdminOne')['id'];
    expect(User::find($adminId)['role'] === 'admin', 'CLI grants admin role');
    $admin = new Client($base);
    $admin->get('/login');
    expectStatus($admin->post('/login', ['username' => 'AdminOne', 'password' => $password]), 303, 'admin login');
    $admin->get('/admin');
    expectStatus($admin->get('/admin?q=Player'), 200, 'admin user search');
    expectStatus($admin->get('/admin?q=%25'), 200, 'escaped LIKE metacharacter');
    expectStatus($admin->get('/rooms/' . $roomId), 200, 'admin can view foreign room');
    expectStatus($admin->api('/api/rooms/' . $concurrent . '/move', ['action' => 1, 'version' => 2]), 403, 'admin cannot play for others');
    expectStatus($admin->post('/admin/users/' . $adminId . '/block', ['blocked' => 1]), 403, 'admin protected from self-block');
    $blockRoom = RoomService::create($id3, 2);
    RoomService::join($blockRoom, $id2);
    $blockWaiting = RoomService::create($id3, 1);
    expectStatus($admin->post('/admin/users/' . $id3 . '/block', ['blocked' => 1]), 303, 'admin blocks player');
    expectStatus($three->get('/api/rooms/' . $blockRoom), 403, 'previously authenticated blocked session denied');
    expect(Room::find($blockWaiting)['status'] === 'cancelled', 'blocking cancels waiting room');
    expect(Room::find($blockRoom)['reason'] === 'blocked' && (int) Room::find($blockRoom)['winner_id'] === $id2, 'blocking resolves active match');
    denied(fn() => RoomService::create($id3, 1), 403, 'blocked user cannot create through service');
    $blockedLogin = new Client($base);
    $blockedLogin->get('/login');
    expectStatus($blockedLogin->post('/login', ['username' => 'PlayerThree', 'password' => $password]), 403, 'blocked login rejected');
    expectStatus($admin->post('/admin/users/' . $id3 . '/block', ['blocked' => 0]), 303, 'unblock');
    expectStatus($three->get('/dashboard'), 401, 'unblock does not restore revoked session');
    $disableWaiting = RoomService::create($id1, 2);
    $disableActive = RoomService::create($id1, 2);
    RoomService::join($disableActive, $id2);
    expectStatus($admin->post('/admin/games/2', ['enabled' => 0]), 303, 'disable game');
    expect(Room::find($disableWaiting)['status'] === 'cancelled', 'disable cancels waiting rooms');
    expectStatus($one->post('/rooms', ['game_id' => 2]), 422, 'disabled game rejects room');
    expectStatus($one->api('/api/rooms/' . $disableActive . '/move', ['action' => 0, 'version' => 1]), 200, 'active disabled game remains playable');
    expectStatus($admin->post('/admin/games/2', ['enabled' => 1]), 303, 'enable game');
    echo "PASS: администрирование, блокировки открытых сессий, доступность игр.\n";

    $bulkUser = User::register('BulkPlayer', 'bulk@example.test', $password);
    for ($i = 0; $i < 101; $i++) {
        $bulkRoom = RoomService::create((int) $bulkUser['id'], 1);
        RoomService::join($bulkRoom, $id2);
    }
    AdminService::block($adminId, (int) $bulkUser['id'], true);
    expect(Room::activeForUser((int) $bulkUser['id']) === [], 'blocking resolves all 101 active rooms without UI limit');
    expect((int) Statistics::player((int) $bulkUser['id'])['losses'] === 101, 'all blocked games have results');
    expect(!in_array((int) $bulkUser['id'], array_map('intval', array_column(Statistics::leaderboard(), 'id')), true), 'blocked player excluded from leaderboard');

    $otherSession = new Client($base);
    $otherSession->get('/login');
    expectStatus($otherSession->post('/login', ['username' => 'PlayerOne', 'password' => $password]), 303, 'second session for password test');
    $one->get('/dashboard');
    expectStatus($one->post('/password', ['current_password' => 'wrong', 'new_password' => 'New-fixture-Password-26', 'password_confirmation' => 'New-fixture-Password-26']), 422, 'wrong current password rejected');
    expectStatus($one->post('/password', ['current_password' => $password, 'new_password' => 'New-fixture-Password-26', 'password_confirmation' => 'New-fixture-Password-26']), 303, 'change password');
    expectStatus($one->get('/dashboard'), 200, 'current session survives password change');
    expectStatus($otherSession->get('/dashboard'), 403, 'other session revoked by password change');
    for ($i = 0; $i < 15; $i++) AuthService::throttle('isolated-test-address');
    denied(fn() => AuthService::throttle('isolated-test-address'), 429, 'login rate limit');
    echo "PASS: смена пароля, отзыв других сессий и ограничение попыток.\n";

    $beforeRestart = $one->get('/api/rooms/' . $disableActive)['json'];
    $statsBefore = Statistics::player($id1);
    stopServer($server);
    $server = null;
    $server = startServer($runtime, $port);
    $afterRestart = $one->get('/api/rooms/' . $disableActive)['json'];
    expect($afterRestart === $beforeRestart, 'board and session survive PHP process restart');
    expect(Statistics::player($id1) === $statsBefore, 'statistics survive process restart');
    $beforeInit = Database::query('SELECT COUNT(*) FROM rooms')->fetchColumn();
    Database::transaction(static fn(PDO $db) => $db->exec(file_get_contents(BASE_PATH . '/app/Database/schema.sql')));
    expect(Database::query('SELECT COUNT(*) FROM rooms')->fetchColumn() === $beforeInit, 'reinitialization preserves data');
    expect(Database::query('PRAGMA integrity_check')->fetchColumn() === 'ok', 'SQLite integrity check');
    expect(Database::query('PRAGMA foreign_key_check')->fetchAll() === [], 'foreign keys intact');
    try {
        Database::query('INSERT INTO results(room_id, winner_id, reason) VALUES (?, ?, ?)', [$roomId, $id1, 'win']);
        expect(false, 'duplicate result constraint');
    } catch (PDOException) {
        expect(true, 'database rejects duplicate result');
    }
    echo "PASS: перезапуск PHP, повторная инициализация и целостность SQLite.\n";

    stopServer($server);
    $server = null;
    $logs = file_get_contents($runtime . '/server.log');
    expect(!preg_match('/PHP (Warning|Fatal error|Parse error|Deprecated)|Uncaught/', $logs), 'no PHP runtime errors in server log');
    $report = "GameHub / PHP " . PHP_VERSION . " / " . PHP_OS_FAMILY . "\n" . date(DATE_ATOM)
        . "\nPASS: 165 algorithm checks + {$assertions} integration assertions\n"
        . "Docker build/restart: NOT RUN (requires Docker Desktop)\n";
    file_put_contents($runtime . '/result.txt', $report);
    echo "\nPASS: {$assertions} интеграционных проверок. Логи: {$runtime}\n";
} catch (Throwable $error) {
    fwrite(STDERR, $error . "\nЛоги: {$runtime}\n");
    $failed = true;
} finally {
    if (is_resource($server)) stopServer($server);
}
exit($failed ? 1 : 0);
