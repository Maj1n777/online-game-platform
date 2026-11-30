<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\Database;
use App\Models\Room;
use App\Models\User;
use App\Services\RoomService;

// Run only in the disposable Compose project created by docker-smoke.ps1.
if (getenv('GAMEHUB_DISPOSABLE_TEST') !== '1') {
    fwrite(STDERR, "Только для отдельного тестового контейнера.\n");
    exit(1);
}
try {
    if (($argv[1] ?? '') === 'write') {
        $one = User::register('PersistenceOne', 'persist-one@example.test', bin2hex(random_bytes(20)));
        $two = User::register('PersistenceTwo', 'persist-two@example.test', bin2hex(random_bytes(20)));
        $id = RoomService::create((int) $one['id'], 2);
        RoomService::join($id, (int) $two['id']);
        RoomService::move($id, (int) $one['id'], 3, 1);
        echo "Persistence fixture written.\n";
    } elseif (($argv[1] ?? '') === 'read') {
        $one = User::byUsername('PersistenceOne');
        $room = $one ? Database::query('SELECT id FROM rooms WHERE host_id = ?', [$one['id']])->fetch() : null;
        $state = $room ? RoomService::state((int) $room['id'], (int) $one['id']) : null;
        if (!$state || $state['status'] !== 'active' || $state['board'][38] !== 1 || $state['move_count'] !== 1) {
            throw new RuntimeException('Persistence check failed');
        }
        echo "PASS: users, participants, board, move count and room status survived container recreation.\n";
    } else {
        throw new RuntimeException('Expected write or read');
    }
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . "\n");
    exit(1);
}
