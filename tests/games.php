<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\HttpException;
use App\Services\Games\ConnectFour;
use App\Services\Games\TicTacToe;

$checks = 0;
function check(bool $condition, string $label): void
{
    global $checks;
    $checks++;
    if (!$condition) {
        throw new RuntimeException('FAIL: ' . $label);
    }
}
function rejects(callable $callback, string $label): void
{
    try {
        $callback();
    } catch (HttpException $error) {
        check($error->status === 422, $label);
        return;
    }
    throw new RuntimeException('FAIL: did not reject ' . $label);
}

$tic = new TicTacToe();
foreach ([[0,1,2], [3,4,5], [6,7,8], [0,3,6], [1,4,7], [2,5,8], [0,4,8], [2,4,6]] as $line) {
    foreach ([1, 2] as $symbol) {
        $board = $tic->initial();
        $board[$line[0]] = $board[$line[1]] = $symbol;
        check($tic->play($board, $symbol, $line[2])['outcome'] === $symbol, 'Tic-tac-toe winning line');
    }
}
check($tic->play([1,2,1,1,2,2,2,1,0], 1, 8)['outcome'] === 0, 'Tic-tac-toe draw');
check($tic->play($tic->initial(), 1, 4)['outcome'] === null, 'Tic-tac-toe ongoing');
rejects(fn() => $tic->play([1,0,0,0,0,0,0,0,0], 2, 0), 'occupied cell');
rejects(fn() => $tic->play($tic->initial(), 1, -1), 'negative cell');
rejects(fn() => $tic->play($tic->initial(), 1, 9), 'out-of-bounds cell');

$four = new ConnectFour();
check($four->play($four->initial(), 1, 3)['position'] === 38, 'gravity to bottom');
$board = $four->initial();
$board[38] = 1;
check($four->play($board, 2, 3)['position'] === 31, 'gravity stacks');
// Check every geometric four-cell segment, for both symbols, with a legal landing cell.
foreach ([[0,1], [1,0], [1,1], [1,-1]] as [$dy, $dx]) {
    for ($row = 0; $row < 6; $row++) {
        for ($col = 0; $col < 7; $col++) {
            $endY = $row + 3 * $dy;
            $endX = $col + 3 * $dx;
            if ($endY < 0 || $endY > 5 || $endX < 0 || $endX > 6) {
                continue;
            }
            foreach ([1, 2] as $symbol) {
                $board = $four->initial();
                for ($i = 0; $i < 3; $i++) {
                    $board[($row + $dy * $i) * 7 + $col + $dx * $i] = $symbol;
                }
                for ($support = $endY + 1; $support < 6; $support++) {
                    if ($board[$support * 7 + $endX] === 0) {
                        $board[$support * 7 + $endX] = 3 - $symbol;
                    }
                }
                check($four->play($board, $symbol, $endX)['outcome'] === $symbol, 'Connect Four geometric winning segment');
            }
        }
    }
}
$board = [];
for ($row = 0; $row < 6; $row++) {
    for ($col = 0; $col < 7; $col++) {
        $board[] = ((intdiv($col, 2) + $row) % 2) + 1;
    }
}
$last = $board[0];
$board[0] = 0;
check($four->play($board, $last, 0)['outcome'] === 0, 'Connect Four draw');
$full = $four->initial();
for ($row = 0; $row < 6; $row++) {
    $full[$row * 7] = $row % 2 + 1;
}
rejects(fn() => $four->play($full, 1, 0), 'full column');
rejects(fn() => $four->play($full, 1, 7), 'invalid column');
rejects(fn() => $four->play($full, 1, -1), 'negative column');
echo "PASS: {$checks} проверок игровых алгоритмов.\n";
