<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Models\Game;

final class PageController extends Controller
{
    public function home(): void
    {
        $this->view('home', ['title' => 'Твой следующий ход', 'games' => Game::all()]);
    }

    public function catalog(): void
    {
        $this->view('catalog', ['title' => 'Каталог игр', 'games' => Game::all()]);
    }

    public function health(): void
    {
        Database::query('SELECT COUNT(*) FROM games')->fetchColumn();
        self::json(['status' => 'ok']);
    }
}
