<?php
declare(strict_types=1);
namespace App\Services\Games;

final class EngineFactory
{
    public static function for(string $slug): GameEngine
    {
        return match ($slug) {
            'tic-tac-toe' => new TicTacToe(),
            'connect-four' => new ConnectFour(),
            default => throw new \LogicException('Unknown game engine'),
        };
    }
}
