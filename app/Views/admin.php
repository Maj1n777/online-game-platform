<div class="page-heading">
<span class="eyebrow">ЦЕНТР УПРАВЛЕНИЯ</span>
<h1>Панель администратора<span class="accent">.</span>
</h1>
<p>Пользователи, игры и состояние платформы.</p>
</div>
<div class="stat-grid admin-stats"><?php foreach (['users' => 'Пользователей', 'blocked' => 'Заблокировано', 'active' => 'Игр сейчас', 'waiting' => 'Комнат ждут', 'finished' => 'Партий завершено', 'moves' => 'Ходов сделано'] as $key => $label): ?><article class="stat-card">
<span><?= e($label) ?></span>
<strong><?= e($stats[$key]) ?></strong>
</article><?php endforeach ?></div>
<section class="panel section-gap" id="users">
<div class="section-heading small">
<h2>Пользователи</h2>
<form method="get" action="/admin" class="search-form">
<input name="q" type="search" placeholder="Логин или email" aria-label="Поиск пользователей" value="<?= e($query) ?>" maxlength="100">
<button class="btn btn-secondary btn-small">Найти</button><?php if ($query !== ''): ?><a class="text-link" href="/admin#users">Сбросить</a><?php endif ?></form>
</div>
<p class="field-help">Последние 100 совпадений. Блокировка завершает активные партии игрока поражением.</p>
<div class="table-scroll">
<table>
<thead>
<tr>
<th>Пользователь</th>
<th>Email</th>
<th>Роль</th>
<th>Статус</th>
<th>Действие</th>
</tr>
</thead>
<tbody><?php foreach ($users as $user): ?><tr>
<td>
<strong><?= e($user['username']) ?></strong>
<small>#<?= e($user['id']) ?> · <?= e(date_label($user['created_at'])) ?></small>
</td>
<td><?= e($user['email']) ?></td>
<td><?= $user['role'] === 'admin' ? 'Администратор' : 'Игрок' ?></td>
<td>
<span class="badge <?= $user['blocked'] ? 'badge-red' : 'badge-green' ?>"><?= $user['blocked'] ? 'Заблокирован' : 'Активен' ?></span>
</td>
<td><?php if ($user['role'] !== 'admin'): ?><form method="post" action="/admin/users/<?= e($user['id']) ?>/block" <?= !$user['blocked'] ? 'data-confirm="Заблокировать игрока и завершить его активные партии?"' : '' ?>><?= csrf_field() ?><input type="hidden" name="blocked" value="<?= $user['blocked'] ? '0' : '1' ?>">
<button class="btn <?= $user['blocked'] ? 'btn-secondary' : 'btn-danger' ?> btn-small"><?= $user['blocked'] ? 'Разблокировать' : 'Заблокировать' ?></button>
</form><?php else: ?><span class="muted">Защищённая роль</span><?php endif ?></td>
</tr><?php endforeach ?><?php if (!$users): ?><tr>
<td colspan="5">Совпадений не найдено.</td>
</tr><?php endif ?></tbody>
</table>
</div>
</section>
<section class="panel section-gap" id="games">
<h2>Доступность игр</h2>
<p class="muted">Отключение отменяет ожидающие комнаты. Начатые партии сохраняются.</p><?php foreach ($games as $game): ?><div class="admin-game">
<div>
<strong><?= e($game['title']) ?></strong>
<span class="badge <?= $game['enabled'] ? 'badge-green' : '' ?>"><?= $game['enabled'] ? 'Доступна' : 'Отключена' ?></span>
</div>
<form method="post" action="/admin/games/<?= e($game['id']) ?>" <?= $game['enabled'] ? 'data-confirm="Отключить игру и отменить ожидающие комнаты?"' : '' ?>><?= csrf_field() ?><input type="hidden" name="enabled" value="<?= $game['enabled'] ? '0' : '1' ?>">
<button class="btn btn-secondary btn-small"><?= $game['enabled'] ? 'Отключить' : 'Включить' ?></button>
</form>
</div><?php endforeach ?></section>
<section class="panel section-gap">
<h2>Комнаты и партии</h2>
<p class="field-help">Последние 100 комнат. Администратор может открыть любую для просмотра.</p>
<div class="table-scroll">
<table>
<thead>
<tr>
<th>Комната</th>
<th>Участники</th>
<th>Статус</th>
<th>Результат</th>
<th>Создана · МСК</th>
</tr>
</thead>
<tbody><?php foreach ($rooms as $item): ?><tr>
<td>
<a class="text-link" href="/rooms/<?= e($item['id']) ?>">#<?= e($item['id']) ?> · <?= e($item['game_title']) ?></a>
</td>
<td><?= e($item['host_name']) ?> / <?= e($item['guest_name'] ?? 'Ожидание') ?></td>
<td><?= e(status_label($item['status'])) ?></td>
<td><?= $item['status'] === 'finished' ? ($item['winner_id'] === null ? 'Ничья' : 'Победитель: ' . e((int) $item['winner_id'] === (int) $item['host_id'] ? $item['host_name'] : $item['guest_name'])) : '—' ?></td>
<td><?= e(date_label($item['created_at'])) ?></td>
</tr><?php endforeach ?><?php if (!$rooms): ?><tr>
<td colspan="5">Комнат пока нет.</td>
</tr><?php endif ?></tbody>
</table>
</div>
</section>
