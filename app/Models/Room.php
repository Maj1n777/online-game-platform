<?php
declare(strict_types=1);
namespace App\Models;

use App\Core\Database;

final class Room
{
    private const SELECT = 'SELECT r.*, g.slug, g.title AS game_title, g.enabled AS game_enabled,
        h.username AS host_name, p.username AS guest_name, x.winner_id, x.reason
        FROM rooms r JOIN games g ON g.id = r.game_id JOIN users h ON h.id = r.host_id
        LEFT JOIN users p ON p.id = r.guest_id LEFT JOIN results x ON x.room_id = r.id';

    public static function find(int $id): ?array
    {
        return Database::query(self::SELECT . ' WHERE r.id = ?', [$id])->fetch() ?: null;
    }

    public static function open(): array
    {
        return Database::query(self::SELECT . " WHERE r.status = 'waiting' AND g.enabled = 1 AND h.blocked = 0 ORDER BY r.id DESC LIMIT 100")->fetchAll();
    }

    public static function current(int $userId): array
    {
        return Database::query(self::SELECT . " WHERE (r.host_id = ? OR r.guest_id = ?) AND r.status IN ('waiting', 'active') ORDER BY r.id DESC LIMIT 100", [$userId, $userId])->fetchAll();
    }

    public static function history(int $userId, int $page = 1): array
    {
        $offset = (max(1, $page) - 1) * 20;
        return Database::query(self::SELECT . " WHERE (r.host_id = ? OR r.guest_id = ?) AND r.status IN ('finished', 'cancelled') ORDER BY r.id DESC LIMIT 21 OFFSET " . $offset, [$userId, $userId])->fetchAll();
    }

    public static function recent(): array
    {
        return Database::query(self::SELECT . ' ORDER BY r.id DESC LIMIT 100')->fetchAll();
    }

    /** Moderation must process every active room, without the UI's 100-row limit. */
    public static function activeForUser(int $userId): array
    {
        return Database::query(self::SELECT . " WHERE (r.host_id = ? OR r.guest_id = ?) AND r.status = 'active'", [$userId, $userId])->fetchAll();
    }
}
