<?php
declare(strict_types=1);
namespace App\Core;

use App\Models\User;

final class Auth
{
    public static function user(): ?array
    {
        if (!isset($_SESSION['user_id'])) {
            return null;
        }
        $user = User::find((int) $_SESSION['user_id']);
        if (!$user || $user['blocked'] || (int) $user['auth_version'] !== (int) ($_SESSION['auth_version'] ?? 0)) {
            Session::clear();
            throw new HttpException(403, 'Доступ к аккаунту прекращён. Аккаунт заблокирован или пароль изменён.');
        }
        return $user;
    }

    public static function requireUser(): array
    {
        return self::user() ?? throw new HttpException(401, 'Войдите в аккаунт, чтобы продолжить.');
    }

    public static function requireAdmin(): array
    {
        $user = self::requireUser();
        if ($user['role'] !== 'admin') {
            throw new HttpException(403, 'Эта страница доступна только администратору.');
        }
        return $user;
    }

    public static function login(array $user): void
    {
        Session::clear();
        $_SESSION['user_id'] = (int) $user['id'];
        $_SESSION['auth_version'] = (int) $user['auth_version'];
    }
}
