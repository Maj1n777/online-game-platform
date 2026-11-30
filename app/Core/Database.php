<?php
declare(strict_types=1);
namespace App\Core;

use PDO;

final class Database
{
    private static ?PDO $connection = null;

    public static function connection(): PDO
    {
        if (self::$connection === null) {
            $path = getenv('APP_DB') ?: BASE_PATH . '/storage/gamehub.sqlite';
            self::$connection = new PDO('sqlite:' . $path, null, null, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
            self::$connection->exec('PRAGMA foreign_keys = ON; PRAGMA busy_timeout = 5000; PRAGMA journal_mode = WAL;');
        }
        return self::$connection;
    }

    /** BEGIN IMMEDIATE serializes readers that intend to write, across PHP workers. */
    public static function transaction(callable $work): mixed
    {
        $db = self::connection();
        $db->exec('BEGIN IMMEDIATE');
        try {
            $result = $work($db);
            $db->exec('COMMIT');
            return $result;
        } catch (\Throwable $error) {
            $db->exec('ROLLBACK');
            throw $error;
        }
    }

    public static function query(string $sql, array $params = []): \PDOStatement
    {
        $statement = self::connection()->prepare($sql);
        $statement->execute($params);
        return $statement;
    }
}
