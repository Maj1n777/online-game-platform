<?php
use App\Controllers\AuthController;
use App\Controllers\PageController;
use App\Controllers\RoomController;

$router->add('GET', '/', [PageController::class, 'home']);
$router->add('GET', '/catalog', [PageController::class, 'catalog']);
$router->add('GET', '/health', [PageController::class, 'health']);
$router->add('GET', '/login', [AuthController::class, 'loginForm']);
$router->add('GET', '/register', [AuthController::class, 'registerForm']);
$router->add('POST', '/login', [AuthController::class, 'login']);
$router->add('POST', '/register', [AuthController::class, 'register']);
$router->add('POST', '/logout', [AuthController::class, 'logout']);
$router->add('POST', '/password', [AuthController::class, 'password']);
$router->add('GET', '/rooms', [RoomController::class, 'index']);
$router->add('POST', '/rooms', [RoomController::class, 'create']);
$router->add('GET', '/rooms/{id}', [RoomController::class, 'show']);
$router->add('POST', '/rooms/{id}/join', [RoomController::class, 'join']);
$router->add('GET', '/api/rooms/{id}', [RoomController::class, 'state']);
$router->add('POST', '/api/rooms/{id}/move', [RoomController::class, 'move']);
$router->add('POST', '/api/rooms/{id}/resign', [RoomController::class, 'resign']);
$router->add('POST', '/api/rooms/{id}/cancel', [RoomController::class, 'cancel']);
