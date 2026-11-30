<?php
declare(strict_types=1);
namespace App\Models;

use App\Core\Database;

final class Game
{
    public static function all(): array
    {
        return Database::query('SELECT * FROM games ORDER BY id')->fetchAll();
    }

    public static function find(int $id): ?array
    {
        return Database::query('SELECT * FROM games WHERE id = ?', [$id])->fetch() ?: null;
    }
}
