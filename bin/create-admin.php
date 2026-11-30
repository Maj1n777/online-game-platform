<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\Database;
use App\Models\User;

if (PHP_SAPI !== 'cli') {
    exit(1);
}
try {
    echo "Создание нового администратора (существующий аккаунт не изменяется).\n";
    echo 'Логин: ';
    $username = trim((string) fgets(STDIN));
    echo 'Email: ';
    $email = trim((string) fgets(STDIN));
    echo "Пароль (10–72 байта; ввод виден в терминале): ";
    $password = rtrim((string) fgets(STDIN), "\r\n");
    $user = Database::transaction(static function () use ($username, $email, $password): array {
        $user = User::register($username, $email, $password);
        Database::query("UPDATE users SET role = 'admin' WHERE id = ?", [$user['id']]);
        return $user;
    });
    echo 'Администратор ' . $user['username'] . " создан.\n";
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . "\n");
    exit(1);
}
