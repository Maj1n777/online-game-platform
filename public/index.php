<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\Controller;
use App\Core\HttpException;
use App\Core\Router;
use App\Core\Session;

ini_set('display_errors', '0');
error_reporting(E_ALL);
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: same-origin');
header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self'; img-src 'self' data:; connect-src 'self'; frame-ancestors 'none'; base-uri 'none'; form-action 'self'");
header('Cache-Control: no-store');
Session::start();
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/';
try {
    $router = new Router();
    require BASE_PATH . '/app/routes.php';
    $router->dispatch($_SERVER['REQUEST_METHOD'], $path);
} catch (Throwable $error) {
    $status = $error instanceof HttpException ? $error->status : 500;
    $message = $status === 500 ? 'Ошибка сервера. Попробуйте позже.' : $error->getMessage();
    if ($status === 500) {
        error_log((string) $error);
    }
    if (str_starts_with($path, '/api/')) {
        Controller::json(['error' => $message], $status);
    } else {
        Controller::render('error', ['title' => 'Ошибка ' . $status, 'message' => $message, 'status' => $status], $status);
    }
}
