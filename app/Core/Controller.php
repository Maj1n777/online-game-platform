<?php
declare(strict_types=1);
namespace App\Core;

abstract class Controller
{
    protected function view(string $name, array $data = [], int $status = 200): void
    {
        self::render($name, $data, $status);
    }

    public static function render(string $name, array $data = [], int $status = 200): void
    {
        http_response_code($status);
        $currentUser = Auth::user();
        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);
        extract($data, EXTR_SKIP);
        ob_start();
        require BASE_PATH . '/app/Views/' . $name . '.php';
        $content = ob_get_clean();
        require BASE_PATH . '/app/Views/layout.php';
    }

    protected function redirect(string $path): never
    {
        header('Location: ' . $path, true, 303);
        exit;
    }

    public static function json(array $data, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }

    protected function input(): array
    {
        if (str_contains($_SERVER['CONTENT_TYPE'] ?? '', 'application/json')) {
            try {
                $input = json_decode(file_get_contents('php://input'), true, 32, JSON_THROW_ON_ERROR);
            } catch (\JsonException) {
                throw new HttpException(422, 'Некорректный JSON-запрос.');
            }
            if (!is_array($input) || array_is_list($input)) {
                throw new HttpException(422, 'Ожидается JSON-объект.');
            }
            return $input;
        }
        return $_POST;
    }

    protected function integer(array $data, string $key): int
    {
        $value = $data[$key] ?? null;
        if (is_int($value) && $value >= 0) {
            return $value;
        }
        if (is_string($value) && preg_match('/^(0|[1-9][0-9]{0,8})$/D', $value)) {
            return (int) $value;
        }
        throw new HttpException(422, 'Некорректное поле: ' . $key . '.');
    }

    protected function text(array $data, string $key): string
    {
        if (!isset($data[$key]) || !is_string($data[$key])) {
            throw new HttpException(422, 'Заполните поле: ' . $key . '.');
        }
        return $data[$key];
    }
}
