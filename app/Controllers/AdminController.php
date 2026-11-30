<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\HttpException;
use App\Core\Session;
use App\Models\Game;
use App\Models\Room;
use App\Models\Statistics;
use App\Models\User;
use App\Services\AdminService;

final class AdminController extends Controller
{
    public function index(): void
    {
        Auth::requireAdmin();
        $query = is_string($_GET['q'] ?? null) ? substr($_GET['q'], 0, 100) : '';
        $this->view('admin', ['title' => 'Панель администратора', 'stats' => Statistics::platform(), 'users' => User::search($query), 'query' => $query, 'games' => Game::all(), 'rooms' => Room::recent()]);
    }

    public function block(int $id): void
    {
        $admin = Auth::requireAdmin();
        $flag = $this->integer($_POST, 'blocked');
        if (!in_array($flag, [0, 1], true)) {
            throw new HttpException(422, 'Недопустимое состояние блокировки.');
        }
        AdminService::block((int) $admin['id'], $id, (bool) $flag);
        Session::flash($flag ? 'Пользователь заблокирован. Его текущие партии завершены.' : 'Пользователь разблокирован. Для доступа ему нужно войти заново.');
        $this->redirect('/admin#users');
    }

    public function game(int $id): void
    {
        $admin = Auth::requireAdmin();
        $flag = $this->integer($_POST, 'enabled');
        if (!in_array($flag, [0, 1], true)) {
            throw new HttpException(422, 'Недопустимое состояние игры.');
        }
        AdminService::availability((int) $admin['id'], $id, (bool) $flag);
        Session::flash($flag ? 'Игра доступна для новых партий.' : 'Игра отключена. Ожидающие комнаты отменены, начатые партии можно доиграть.');
        $this->redirect('/admin#games');
    }
}
