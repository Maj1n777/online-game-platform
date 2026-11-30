<div class="breadcrumbs">
<a href="/rooms">Комнаты</a>
<span>/</span>
<span>Комната #<?= e($room['id']) ?></span>
</div>
<div class="page-heading heading-row compact-heading">
<div>
<span class="eyebrow">ДУЭЛЬ / <?= $room['slug'] === 'tic-tac-toe' ? '3 × 3' : '7 × 6' ?></span>
<h1><?= e($room['game_title']) ?></h1>
</div>
<span id="sync-status" class="sync-status" role="status">Загрузка состояния…</span>
</div>
<div class="play-layout" id="game-room" data-room-id="<?= e($room['id']) ?>" data-game="<?= e($room['slug']) ?>">
<section class="panel game-stage">
<div id="turn-banner" class="turn-banner" aria-live="polite">Подключаемся к комнате…</div>
<div id="game-error" class="notice error" role="alert" hidden>
</div>
<div id="game-board" class="board <?= $room['slug'] === 'tic-tac-toe' ? 'board-tic' : 'board-four' ?>" aria-label="Игровое поле">
</div>
<div id="game-result" class="result-panel" role="status" hidden>
</div>
<p class="board-caption" id="board-caption">Состояние партии сохраняется после обновления страницы.</p>
<noscript>
<div class="notice error">Для игры включите JavaScript. Он отправляет ходы и обновляет поле с сервера.</div>
</noscript>
</section>
<aside class="play-sidebar">
<section class="panel">
<span class="eyebrow">УЧАСТНИКИ</span>
<div class="player-card" id="host-card">
<span class="player-symbol symbol-one"><?= $room['slug'] === 'tic-tac-toe' ? '×' : '●' ?></span>
<div>
<strong id="host-name"><?= e($room['host_name']) ?></strong>
<span>Создатель · первый ход</span>
</div>
</div>
<div class="versus">VS</div>
<div class="player-card" id="guest-card">
<span class="player-symbol symbol-two"><?= $room['slug'] === 'tic-tac-toe' ? '○' : '●' ?></span>
<div>
<strong id="guest-name"><?= e($room['guest_name'] ?? 'Ожидаем игрока') ?></strong>
<span>Соперник</span>
</div>
</div>
<div class="match-details">
<span>Комната<strong>#<?= e($room['id']) ?></strong>
</span>
<span>Ходов сделано<strong id="move-count"><?= e($room['move_count']) ?></strong>
</span>
</div>
<div class="stack">
<button type="button" class="btn btn-danger" id="resign-button" hidden>Сдаться</button>
<button type="button" class="btn btn-secondary" id="cancel-button" hidden>Отменить комнату</button>
<a href="/rooms" class="btn btn-secondary">К списку комнат</a>
</div>
</section>
<section class="tip-card">
<strong>Как победить</strong>
<p><?= $room['slug'] === 'tic-tac-toe' ? 'Соберите три своих символа в линию: горизонталь, вертикаль или диагональ.' : 'Выберите столбец. Фишка опустится вниз. Соберите четыре фишки своего цвета в любом направлении.' ?></p>
<p>Ходите по очереди. При потере связи партия останется на месте — просто вернитесь в комнату.</p>
</section>
</aside>
</div>
