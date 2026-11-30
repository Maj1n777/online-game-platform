<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\HttpException;
use App\Services\RoomService;

// A separate OS process and PDO connection; the barrier releases concurrent writers together.
[$script, $mode, $room, $user, $action, $version, $barrier, $worker] = $argv;
touch($barrier . '.' . $worker . '.ready');
$deadline = microtime(true) + 8;
while (!is_file($barrier . '.go')) {
    if (microtime(true) > $deadline) {
        exit(2);
    }
    usleep(1000);
}
try {
    if ($mode === 'join') {
        RoomService::join((int) $room, (int) $user);
    } elseif ($mode === 'move') {
        RoomService::move((int) $room, (int) $user, (int) $action, (int) $version);
    } else {
        throw new RuntimeException('Unknown worker mode');
    }
    echo json_encode(['status' => 200], JSON_THROW_ON_ERROR);
} catch (HttpException $error) {
    echo json_encode(['status' => $error->status], JSON_THROW_ON_ERROR);
}
