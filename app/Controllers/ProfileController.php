<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Models\Room;
use App\Models\Statistics;

final class ProfileController extends Controller
{
    public function dashboard(): void
    {
        $user = Auth::requireUser();
        $id = (int) $user['id'];
        $this->view('dashboard', ['title' => 'Личный кабинет', 'stats' => Statistics::player($id), 'byGame' => Statistics::byGame($id), 'myRooms' => Room::current($id), 'history' => array_slice(Room::history($id), 0, 5)]);
    }

    public function history(): void
    {
        $user = Auth::requireUser();
        $page = max(1, min(100000, (int) (is_string($_GET['page'] ?? null) ? $_GET['page'] : 1)));
        $rows = Room::history((int) $user['id'], $page);
        $this->view('history', ['title' => 'История партий', 'history' => array_slice($rows, 0, 20), 'page' => $page, 'hasNext' => count($rows) > 20]);
    }

    public function leaderboard(): void
    {
        Auth::requireUser();
        $this->view('leaderboard', ['title' => 'Таблица лидеров', 'players' => Statistics::leaderboard()]);
    }
}
