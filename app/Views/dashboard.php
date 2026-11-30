<div class="page-heading heading-row">
<div>
<span class="eyebrow">ТВОЯ ИГРОВАЯ ТЕРРИТОРИЯ</span>
<h1>Привет, <?= e($currentUser['username']) ?><span class="accent">.</span>
</h1>
<p>Каждая партия — часть твоей истории.</p>
</div>
<a class="btn btn-primary" href="/rooms">Новая партия</a>
</div>
<div class="stat-grid">
<article class="stat-card">
<span>Всего партий</span>
<strong><?= e($stats['played']) ?></strong>
<small>Завершённые игры</small>
</article>
<article class="stat-card">
<span>Победы</span>
<strong class="text-green"><?= e($stats['wins']) ?></strong>
<small><?= $stats['played'] ? round($stats['wins'] / $stats['played'] * 100) : 0 ?>% от всех партий</small>
</article>
<article class="stat-card">
<span>Ничьи</span>
<strong><?= e($stats['draws']) ?></strong>
<small>Равные силы</small>
</article>
<article class="stat-card">
<span>Поражения</span>
<strong><?= e($stats['losses']) ?></strong>
<small>Опыт для следующего хода</small>
</article>
</div>
<div class="profile-layout">
<div>
<section class="panel">
<div class="section-heading small">
<h2>Продолжить игру</h2>
<a href="/rooms" class="text-link">Все комнаты</a>
</div><?php $listRooms = $myRooms; require BASE_PATH . '/app/Views/partials/room-list.php' ?></section>
<section class="panel section-gap">
<div class="section-heading small">
<h2>Последние партии</h2>
<a href="/history" class="text-link">Вся история</a>
</div><?php require BASE_PATH . '/app/Views/partials/history-table.php' ?></section>
</div>
<aside>
<section class="panel">
<span class="eyebrow">ПО ИГРАМ</span>
<h2>Твоя статистика</h2><?php foreach ($byGame as $gameStat): ?><div class="game-stat">
<strong><?= e($gameStat['title']) ?></strong>
<p><?= e($gameStat['played']) ?> партий · <?= e($gameStat['wins']) ?> побед</p>
</div><?php endforeach ?></section>
<section class="panel section-gap">
<h2>Сменить пароль</h2>
<form method="post" action="/password" class="stack"><?= csrf_field() ?><label>Текущий пароль<input type="password" name="current_password" required autocomplete="current-password">
</label>
<label>Новый пароль<input type="password" name="new_password" minlength="10" maxlength="72" required autocomplete="new-password">
</label>
<label>Повторите новый пароль<input type="password" name="password_confirmation" minlength="10" maxlength="72" required autocomplete="new-password">
</label>
<p class="field-help">10–72 байта. После смены пароля остальные сессии завершатся.</p>
<button class="btn btn-secondary">Обновить пароль</button>
</form>
</section>
</aside>
</div>
