<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Session;
use App\Models\Game;
use App\Models\Room;
use App\Services\RoomService;

final class RoomController extends Controller
{
    public function index(): void
    {
        $user = Auth::requireUser();
        $this->view('rooms', ['title' => 'Игровые комнаты', 'rooms' => Room::open(), 'myRooms' => Room::current((int) $user['id']), 'games' => Game::all()]);
    }

    public function create(): void
    {
        $user = Auth::requireUser();
        $id = RoomService::create((int) $user['id'], $this->integer($_POST, 'game_id'));
        Session::flash('Комната создана. Пригласите соперника из списка комнат.');
        $this->redirect('/rooms/' . $id);
    }

    public function join(int $id): void
    {
        $user = Auth::requireUser();
        RoomService::join($id, (int) $user['id']);
        $this->redirect('/rooms/' . $id);
    }

    public function show(int $id): void
    {
        $user = Auth::requireUser();
        $room = RoomService::viewable($id, (int) $user['id']);
        $this->view('room', ['title' => $room['game_title'] . ' · Комната #' . $id, 'room' => $room]);
    }

    public function state(int $id): void
    {
        $user = Auth::requireUser();
        self::json(RoomService::state($id, (int) $user['id']));
    }

    public function move(int $id): void
    {
        $user = Auth::requireUser();
        $input = $this->input();
        RoomService::move($id, (int) $user['id'], $this->integer($input, 'action'), $this->integer($input, 'version'));
        self::json(RoomService::state($id, (int) $user['id']));
    }

    public function resign(int $id): void
    {
        $user = Auth::requireUser();
        RoomService::resign($id, (int) $user['id'], $this->integer($this->input(), 'version'));
        self::json(RoomService::state($id, (int) $user['id']));
    }

    public function cancel(int $id): void
    {
        $user = Auth::requireUser();
        RoomService::cancel($id, (int) $user['id'], $this->integer($this->input(), 'version'));
        self::json(RoomService::state($id, (int) $user['id']));
    }
}
