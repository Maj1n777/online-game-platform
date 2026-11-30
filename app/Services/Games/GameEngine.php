<?php
declare(strict_types=1);
namespace App\Services\Games;

interface GameEngine
{
    public function initial(): array;

    /** Returns board, actual position, and outcome: null = ongoing, 0 = draw, 1/2 = winner. */
    public function play(array $board, int $symbol, int $action): array;
}
