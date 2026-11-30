<?php
declare(strict_types=1);
namespace App\Models;

use App\Core\Database;

final class Statistics
{
    public static function player(int $id): array
    {
        return Database::query('SELECT COUNT(*) AS played,
            COALESCE(SUM(x.winner_id = ?), 0) AS wins,
            COALESCE(SUM(x.winner_id IS NULL), 0) AS draws,
            COALESCE(SUM(x.winner_id IS NOT NULL AND x.winner_id <> ?), 0) AS losses
            FROM results x JOIN rooms r ON r.id = x.room_id WHERE r.host_id = ? OR r.guest_id = ?', [$id, $id, $id, $id])->fetch();
    }

    public static function byGame(int $id): array
    {
        return Database::query('SELECT g.title, COUNT(x.room_id) AS played,
            COALESCE(SUM(x.winner_id = ?), 0) AS wins
            FROM games g LEFT JOIN rooms r ON r.game_id = g.id AND (r.host_id = ? OR r.guest_id = ?)
            LEFT JOIN results x ON x.room_id = r.id GROUP BY g.id ORDER BY g.id', [$id, $id, $id])->fetchAll();
    }

    public static function leaderboard(): array
    {
        return Database::query('WITH participation AS (
            SELECT r.host_id AS user_id, x.winner_id FROM results x JOIN rooms r ON r.id = x.room_id
            UNION ALL
            SELECT r.guest_id AS user_id, x.winner_id FROM results x JOIN rooms r ON r.id = x.room_id
        ) SELECT u.id, u.username, COUNT(*) AS played,
            COALESCE(SUM(p.winner_id = u.id), 0) AS wins,
            SUM(p.winner_id IS NULL) AS draws,
            SUM(p.winner_id IS NOT NULL AND p.winner_id <> u.id) AS losses,
            SUM(CASE WHEN p.winner_id = u.id THEN 3 WHEN p.winner_id IS NULL THEN 1 ELSE 0 END) AS points
            FROM participation p JOIN users u ON u.id = p.user_id WHERE u.blocked = 0
            GROUP BY u.id ORDER BY points DESC, wins DESC, played ASC, u.username ASC LIMIT 100')->fetchAll();
    }

    public static function platform(): array
    {
        return [
            'users' => (int) Database::query('SELECT COUNT(*) FROM users')->fetchColumn(),
            'blocked' => (int) Database::query('SELECT COUNT(*) FROM users WHERE blocked = 1')->fetchColumn(),
            'active' => (int) Database::query("SELECT COUNT(*) FROM rooms WHERE status = 'active'")->fetchColumn(),
            'waiting' => (int) Database::query("SELECT COUNT(*) FROM rooms WHERE status = 'waiting'")->fetchColumn(),
            'finished' => (int) Database::query('SELECT COUNT(*) FROM results')->fetchColumn(),
            'moves' => (int) Database::query('SELECT COUNT(*) FROM moves')->fetchColumn(),
        ];
    }
}
