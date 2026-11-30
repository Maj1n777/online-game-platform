<?php
declare(strict_types=1);
namespace App\Services;

use App\Core\Database;
use App\Core\HttpException;
use App\Models\Game;
use App\Models\Room;
use App\Models\User;
use App\Services\Games\EngineFactory;

final class RoomService
{
    public static function availableUser(int $id): array
    {
        $user = User::find($id);
        if (!$user || $user['blocked']) {
            throw new HttpException(403, 'Аккаунт недоступен.');
        }
        return $user;
    }

    private static function get(int $id): array
    {
        return Room::find($id) ?? throw new HttpException(404, 'Комната не найдена.');
    }

    private static function participant(array $room, int $userId): void
    {
        if ($userId !== (int) $room['host_id'] && $userId !== (int) $room['guest_id']) {
            throw new HttpException(403, 'Вы не являетесь участником этой комнаты.');
        }
    }

    private static function version(array $room, int $expected): void
    {
        if ((int) $room['version'] !== $expected) {
            throw new HttpException(409, 'Состояние игры изменилось. Дождитесь обновления и повторите действие.');
        }
    }

    public static function create(int $userId, int $gameId): int
    {
        return Database::transaction(static function () use ($userId, $gameId): int {
            self::availableUser($userId);
            $game = Game::find($gameId);
            if (!$game || !$game['enabled']) {
                throw new HttpException(422, 'Эта игра сейчас недоступна.');
            }
            $waiting = Database::query("SELECT COUNT(*) FROM rooms WHERE host_id = ? AND status = 'waiting'", [$userId])->fetchColumn();
            if ((int) $waiting >= 3) {
                throw new HttpException(409, 'У вас уже три ожидающие комнаты. Отмените одну из них.');
            }
            Database::query('INSERT INTO rooms(game_id, host_id, board_json) VALUES (?, ?, ?)', [
                $gameId, $userId, json_encode(EngineFactory::for($game['slug'])->initial(), JSON_THROW_ON_ERROR),
            ]);
            return (int) Database::connection()->lastInsertId();
        });
    }

    public static function join(int $id, int $userId): void
    {
        Database::transaction(static function () use ($id, $userId): void {
            self::availableUser($userId);
            $room = self::get($id);
            if ($room['status'] !== 'waiting' || $room['guest_id'] !== null) {
                throw new HttpException(409, 'В комнате уже нет свободного места.');
            }
            if ((int) $room['host_id'] === $userId) {
                throw new HttpException(409, 'Для игры нужен другой участник.');
            }
            self::availableUser((int) $room['host_id']);
            if (!$room['game_enabled']) {
                throw new HttpException(409, 'Игра временно отключена администратором.');
            }
            Database::query("UPDATE rooms SET guest_id = ?, status = 'active', started_at = datetime('now'), version = version + 1 WHERE id = ?", [$userId, $id]);
        });
    }

    public static function move(int $id, int $userId, int $action, int $version): void
    {
        Database::transaction(static function () use ($id, $userId, $action, $version): void {
            self::availableUser($userId);
            $room = self::get($id);
            self::participant($room, $userId);
            self::version($room, $version);
            if ($room['status'] !== 'active') {
                throw new HttpException(409, 'В этой комнате сейчас нельзя ходить.');
            }
            $symbol = (int) $room['move_count'] % 2 + 1;
            $turnId = $symbol === 1 ? (int) $room['host_id'] : (int) $room['guest_id'];
            if ($turnId !== $userId) {
                throw new HttpException(409, 'Сейчас ход соперника.');
            }
            $board = json_decode($room['board_json'], true, 64, JSON_THROW_ON_ERROR);
            $next = EngineFactory::for($room['slug'])->play($board, $symbol, $action);
            Database::query('INSERT INTO moves(room_id, user_id, ply, position, symbol) VALUES (?, ?, ?, ?, ?)', [
                $id, $userId, (int) $room['move_count'] + 1, $next['position'], $symbol,
            ]);
            Database::query('UPDATE rooms SET board_json = ?, move_count = move_count + 1, version = version + 1 WHERE id = ?', [
                json_encode($next['board'], JSON_THROW_ON_ERROR), $id,
            ]);
            if ($next['outcome'] !== null) {
                $winnerId = match ($next['outcome']) {
                    0 => null, 1 => (int) $room['host_id'], 2 => (int) $room['guest_id'],
                };
                self::finish($room, $winnerId, $winnerId === null ? 'draw' : 'win');
            }
        });
    }

    /** Internal transaction helper. Never accepts result data from the HTTP client. */
    public static function finish(array $room, ?int $winnerId, string $reason): void
    {
        $updated = Database::query("UPDATE rooms SET status = 'finished', finished_at = datetime('now'), version = version + 1 WHERE id = ? AND status = 'active'", [$room['id']]);
        if ($updated->rowCount() !== 1) {
            throw new HttpException(409, 'Партия уже завершена.');
        }
        Database::query('INSERT INTO results(room_id, winner_id, reason) VALUES (?, ?, ?)', [$room['id'], $winnerId, $reason]);
    }

    public static function resign(int $id, int $userId, int $version): void
    {
        Database::transaction(static function () use ($id, $userId, $version): void {
            self::availableUser($userId);
            $room = self::get($id);
            self::participant($room, $userId);
            self::version($room, $version);
            if ($room['status'] !== 'active') {
                throw new HttpException(409, 'Сдаться можно только в текущей партии.');
            }
            $winnerId = $userId === (int) $room['host_id'] ? (int) $room['guest_id'] : (int) $room['host_id'];
            self::finish($room, $winnerId, 'resign');
        });
    }

    public static function cancel(int $id, int $userId, int $version): void
    {
        Database::transaction(static function () use ($id, $userId, $version): void {
            self::availableUser($userId);
            $room = self::get($id);
            if ((int) $room['host_id'] !== $userId) {
                throw new HttpException(403, 'Отменить комнату может только её создатель.');
            }
            self::version($room, $version);
            if ($room['status'] !== 'waiting') {
                throw new HttpException(409, 'Можно отменить только ожидающую комнату.');
            }
            Database::query("UPDATE rooms SET status = 'cancelled', finished_at = datetime('now'), version = version + 1 WHERE id = ?", [$id]);
        });
    }

    public static function viewable(int $id, int $userId): array
    {
        $user = self::availableUser($userId);
        $room = self::get($id);
        if ($user['role'] !== 'admin') {
            self::participant($room, $userId);
        }
        return $room;
    }

    public static function state(int $id, int $userId): array
    {
        $room = self::viewable($id, $userId);
        $host = (int) $room['host_id'];
        $guest = $room['guest_id'] === null ? null : (int) $room['guest_id'];
        return [
            'id' => (int) $room['id'], 'game' => $room['slug'], 'title' => $room['game_title'],
            'status' => $room['status'], 'version' => (int) $room['version'],
            'board' => json_decode($room['board_json'], true, 64, JSON_THROW_ON_ERROR),
            'move_count' => (int) $room['move_count'],
            'host' => ['id' => $host, 'name' => $room['host_name']],
            'guest' => $guest === null ? null : ['id' => $guest, 'name' => $room['guest_name']],
            'viewer_id' => $userId,
            'turn_id' => $room['status'] === 'active' ? ((int) $room['move_count'] % 2 === 0 ? $host : $guest) : null,
            'result' => $room['status'] === 'finished' ? [
                'winner_id' => $room['winner_id'] === null ? null : (int) $room['winner_id'], 'reason' => $room['reason'],
            ] : null,
        ];
    }
}
