<?php
use App\Controllers\AuthController;
use App\Controllers\PageController;

$router->add('GET', '/', [PageController::class, 'home']);
$router->add('GET', '/catalog', [PageController::class, 'catalog']);
$router->add('GET', '/health', [PageController::class, 'health']);
$router->add('GET', '/login', [AuthController::class, 'loginForm']);
$router->add('GET', '/register', [AuthController::class, 'registerForm']);
$router->add('POST', '/login', [AuthController::class, 'login']);
$router->add('POST', '/register', [AuthController::class, 'register']);
$router->add('POST', '/logout', [AuthController::class, 'logout']);
$router->add('POST', '/password', [AuthController::class, 'password']);
