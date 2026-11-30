<?php
declare(strict_types=1);

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(\App\Core\Session::token()) . '">';
}

function status_label(string $status): string
{
    return ['waiting' => 'Ожидание соперника', 'active' => 'Идёт игра', 'finished' => 'Завершена', 'cancelled' => 'Отменена'][$status] ?? $status;
}

function date_label(string $value): string
{
    return (new DateTimeImmutable($value, new DateTimeZone('UTC')))->setTimezone(new DateTimeZone('Europe/Moscow'))->format('d.m.Y H:i');
}
