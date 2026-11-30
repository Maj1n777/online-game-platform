<?php
declare(strict_types=1);
namespace App\Services;

use App\Core\Database;
use App\Core\HttpException;
use App\Models\Game;
use App\Models\Room;
use App\Models\User;

final class AdminService
{
    private static function requireAdmin(int $id): void
    {
        if (RoomService::availableUser($id)['role'] !== 'admin') {
            throw new HttpException(403, 'Требуются права администратора.');
        }
    }

    public static function block(int $adminId, int $targetId, bool $blocked): void
    {
        Database::transaction(static function () use ($adminId, $targetId, $blocked): void {
            self::requireAdmin($adminId);
            $target = User::find($targetId) ?? throw new HttpException(404, 'Пользователь не найден.');
            if ($target['role'] === 'admin') {
                throw new HttpException(403, 'Блокировка администратора через веб-панель запрещена.');
            }
            if ((bool) $target['blocked'] === $blocked) {
                return;
            }
            Database::query('UPDATE users SET blocked = ?, auth_version = auth_version + 1 WHERE id = ?', [(int) $blocked, $targetId]);
            if ($blocked) {
                Database::query("UPDATE rooms SET status = 'cancelled', finished_at = datetime('now'), version = version + 1 WHERE host_id = ? AND status = 'waiting'", [$targetId]);
                foreach (Room::current($targetId) as $room) {
                    if ($room['status'] === 'active') {
                        $winner = (int) $room['host_id'] === $targetId ? (int) $room['guest_id'] : (int) $room['host_id'];
                        RoomService::finish($room, $winner, 'blocked');
                    }
                }
            }
        });
    }

    public static function availability(int $adminId, int $gameId, bool $enabled): void
    {
        Database::transaction(static function () use ($adminId, $gameId, $enabled): void {
            self::requireAdmin($adminId);
            Game::find($gameId) ?? throw new HttpException(404, 'Игра не найдена.');
            Database::query('UPDATE games SET enabled = ? WHERE id = ?', [(int) $enabled, $gameId]);
            if (!$enabled) {
                Database::query("UPDATE rooms SET status = 'cancelled', finished_at = datetime('now'), version = version + 1 WHERE game_id = ? AND status = 'waiting'", [$gameId]);
            }
        });
    }
}
