<?php
declare(strict_types=1);
namespace App\Services\Games;

use App\Core\HttpException;

final class ConnectFour implements GameEngine
{
    public function initial(): array
    {
        return array_fill(0, 42, 0);
    }

    public function play(array $board, int $symbol, int $action): array
    {
        if ($action < 0 || $action > 6) {
            throw new HttpException(422, 'Выберите столбец от 1 до 7.');
        }
        $row = 5;
        while ($row >= 0 && $board[$row * 7 + $action] !== 0) {
            $row--;
        }
        if ($row < 0) {
            throw new HttpException(422, 'Этот столбец уже заполнен.');
        }
        $position = $row * 7 + $action;
        $board[$position] = $symbol;
        $outcome = null;
        foreach ([[0,1], [1,0], [1,1], [1,-1]] as [$dy, $dx]) {
            $count = 1;
            foreach ([-1, 1] as $direction) {
                $y = $row + $dy * $direction;
                $x = $action + $dx * $direction;
                while ($y >= 0 && $y < 6 && $x >= 0 && $x < 7 && $board[$y * 7 + $x] === $symbol) {
                    $count++;
                    $y += $dy * $direction;
                    $x += $dx * $direction;
                }
            }
            if ($count >= 4) {
                $outcome = $symbol;
                break;
            }
        }
        if ($outcome === null && !in_array(0, $board, true)) {
            $outcome = 0;
        }
        return ['board' => $board, 'position' => $position, 'outcome' => $outcome];
    }
}
