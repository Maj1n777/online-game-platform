<?php
declare(strict_types=1);
namespace App\Models;

use App\Core\Database;
use App\Core\HttpException;

final class User
{
    public static function find(int $id): ?array
    {
        return Database::query('SELECT * FROM users WHERE id = ?', [$id])->fetch() ?: null;
    }

    public static function byUsername(string $username): ?array
    {
        return Database::query('SELECT * FROM users WHERE username = ?', [$username])->fetch() ?: null;
    }

    public static function register(string $username, string $email, string $password): array
    {
        $username = trim($username);
        $email = strtolower(trim($email));
        if (!preg_match('/^[a-zA-Z0-9_-]{3,24}$/D', $username)) {
            throw new HttpException(422, 'Логин: 3–24 латинских буквы, цифры, дефис или подчёркивание.');
        }
        if (strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new HttpException(422, 'Укажите корректный адрес электронной почты.');
        }
        self::validatePassword($password);
        try {
            Database::query('INSERT INTO users(username, email, password_hash) VALUES (?, ?, ?)', [
                $username, $email, password_hash($password, PASSWORD_DEFAULT),
            ]);
        } catch (\PDOException $error) {
            if ((int) $error->getCode() === 23000) {
                throw new HttpException(409, 'Этот логин или адрес почты уже используется.');
            }
            throw $error;
        }
        return self::find((int) Database::connection()->lastInsertId());
    }

    public static function validatePassword(string $password): void
    {
        // PASSWORD_DEFAULT is bcrypt in PHP 8.3: reject silent truncation after 72 bytes.
        if (strlen($password) < 10 || strlen($password) > 72) {
            throw new HttpException(422, 'Пароль должен содержать от 10 до 72 байт (для латиницы — символов).');
        }
    }

    public static function changePassword(int $id, string $old, string $new): array
    {
        self::validatePassword($new);
        return Database::transaction(static function () use ($id, $old, $new): array {
            $user = self::find($id);
            if (!$user || $user['blocked'] || !password_verify($old, $user['password_hash'])) {
                throw new HttpException(422, 'Текущий пароль указан неверно или аккаунт недоступен.');
            }
            Database::query('UPDATE users SET password_hash = ?, auth_version = auth_version + 1 WHERE id = ?', [password_hash($new, PASSWORD_DEFAULT), $id]);
            return self::find($id);
        });
    }

    public static function search(string $search): array
    {
        $search = substr(trim($search), 0, 100);
        // LIKE metacharacters are literal in the administrator search.
        $term = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search) . '%';
        return Database::query("SELECT id, username, email, role, blocked, created_at FROM users WHERE username LIKE ? ESCAPE '\' OR email LIKE ? ESCAPE '\' ORDER BY id DESC LIMIT 100", [$term, $term])->fetchAll();
    }
}
