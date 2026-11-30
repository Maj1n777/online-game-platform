<?php
declare(strict_types=1);
namespace App\Services\Games;

use App\Core\HttpException;

final class TicTacToe implements GameEngine
{
    private const LINES = [[0,1,2], [3,4,5], [6,7,8], [0,3,6], [1,4,7], [2,5,8], [0,4,8], [2,4,6]];

    public function initial(): array
    {
        return array_fill(0, 9, 0);
    }

    public function play(array $board, int $symbol, int $action): array
    {
        if ($action < 0 || $action > 8 || $board[$action] !== 0) {
            throw new HttpException(422, 'Выберите свободную клетку поля.');
        }
        $board[$action] = $symbol;
        $outcome = null;
        foreach (self::LINES as [$a, $b, $c]) {
            if ($board[$a] !== 0 && $board[$a] === $board[$b] && $board[$b] === $board[$c]) {
                $outcome = $board[$a];
                break;
            }
        }
        if ($outcome === null && !in_array(0, $board, true)) {
            $outcome = 0;
        }
        return ['board' => $board, 'position' => $action, 'outcome' => $outcome];
    }
}
