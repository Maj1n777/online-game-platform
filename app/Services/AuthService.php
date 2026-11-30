<?php
declare(strict_types=1);
namespace App\Services;

use App\Core\Database;
use App\Core\HttpException;
use App\Models\User;

final class AuthService
{
    public static function throttle(string $ip): void
    {
        Database::transaction(static function () use ($ip): void {
            $hash = hash('sha256', $ip);
            $cutoff = time() - 900;
            Database::query('DELETE FROM login_attempts WHERE attempted_at < ?', [$cutoff]);
            $count = Database::query('SELECT COUNT(*) FROM login_attempts WHERE ip_hash = ?', [$hash])->fetchColumn();
            if ((int) $count >= 15) {
                throw new HttpException(429, 'Слишком много попыток входа или регистрации. Попробуйте через 15 минут.');
            }
            Database::query('INSERT INTO login_attempts(ip_hash, attempted_at) VALUES (?, ?)', [$hash, time()]);
        });
    }

    public static function authenticate(string $username, string $password): array
    {
        $user = User::byUsername(trim($username));
        // A fixed valid dummy hash reduces username timing disclosure.
        $hash = $user['password_hash'] ?? '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.';
        $valid = strlen($password) <= 72 && password_verify($password, $hash);
        if (!$user || !$valid) {
            throw new HttpException(422, 'Неверный логин или пароль.');
        }
        if ($user['blocked']) {
            throw new HttpException(403, 'Аккаунт заблокирован администратором.');
        }
        if (password_needs_rehash($hash, PASSWORD_DEFAULT)) {
            Database::query('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($password, PASSWORD_DEFAULT), $user['id']]);
        }
        return $user;
    }
}
