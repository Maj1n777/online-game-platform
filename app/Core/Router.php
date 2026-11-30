<?php
declare(strict_types=1);
namespace App\Core;

final class Router
{
    private array $routes = [];

    public function add(string $method, string $path, array $handler): void
    {
        $this->routes[] = [$method, '#^' . preg_replace('/\{id\}/', '([1-9][0-9]{0,8})', $path) . '$#D', $handler];
    }

    public function dispatch(string $method, string $path): void
    {
        foreach ($this->routes as [$verb, $pattern, $handler]) {
            if ($method === $verb && preg_match($pattern, $path, $matches)) {
                // Recheck the account for every HTTP request, including polling and POST.
                Auth::user();
                if ($method === 'POST') {
                    Session::checkCsrf();
                }
                array_shift($matches);
                [$controller, $action] = $handler;
                (new $controller())->$action(...array_map('intval', $matches));
                return;
            }
        }
        throw new HttpException(404, 'Страница не найдена.');
    }
}
