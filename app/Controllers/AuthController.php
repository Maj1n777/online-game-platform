<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\HttpException;
use App\Core\Session;
use App\Models\User;
use App\Services\AuthService;

final class AuthController extends Controller
{
    public function loginForm(): void
    {
        $this->view('auth', ['title' => 'Вход в GameHub', 'register' => false]);
    }

    public function registerForm(): void
    {
        $this->view('auth', ['title' => 'Создать аккаунт', 'register' => true]);
    }

    public function login(): void
    {
        $this->submit(false);
    }

    public function register(): void
    {
        $this->submit(true);
    }

    private function submit(bool $register): void
    {
        try {
            AuthService::throttle($_SERVER['REMOTE_ADDR'] ?? 'unknown');
            $username = $this->text($_POST, 'username');
            $password = $this->text($_POST, 'password');
            if ($register) {
                if ($password !== $this->text($_POST, 'password_confirmation')) {
                    throw new HttpException(422, 'Пароли не совпадают.');
                }
                $user = User::register($username, $this->text($_POST, 'email'), $password);
            } else {
                $user = AuthService::authenticate($username, $password);
            }
            Auth::login($user);
            Session::flash($register ? 'Аккаунт создан. Добро пожаловать в GameHub!' : 'Вы вошли в аккаунт.');
            $this->redirect('/dashboard');
        } catch (HttpException $error) {
            $this->view('auth', ['title' => $register ? 'Создать аккаунт' : 'Вход в GameHub', 'register' => $register, 'error' => $error->getMessage()], $error->status);
        }
    }

    public function logout(): void
    {
        Auth::requireUser();
        Session::clear();
        $this->redirect('/');
    }

    public function password(): void
    {
        $user = Auth::requireUser();
        $new = $this->text($_POST, 'new_password');
        if ($new !== $this->text($_POST, 'password_confirmation')) {
            throw new HttpException(422, 'Пароли не совпадают.');
        }
        $updated = User::changePassword((int) $user['id'], $this->text($_POST, 'current_password'), $new);
        Auth::login($updated);
        Session::flash('Пароль обновлён. Остальные сессии завершены.');
        $this->redirect('/dashboard');
    }
}
