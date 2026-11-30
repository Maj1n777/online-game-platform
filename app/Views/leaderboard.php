<div class="page-heading heading-row">
<div>
<span class="eyebrow">ИГРАЙ. ПОБЕЖДАЙ. ПОДНИМАЙСЯ.</span>
<h1>Таблица лидеров<span class="accent">.</span>
</h1>
<p>Сильные соперники делают игру интереснее.</p>
</div>
<div class="rating-key">
<span>Победа <b>+3</b>
</span>
<span>Ничья <b>+1</b>
</span>
<span>Поражение <b>0</b>
</span>
</div>
</div>
<section class="panel"><?php if (!$players): ?><div class="empty-state">
<span class="empty-icon">♜</span>
<h2>Первое место ждёт тебя</h2>
<p>Заверши партию, чтобы попасть в рейтинг.</p>
<a class="btn btn-primary" href="/rooms">Найти соперника</a>
</div><?php else: ?><div class="table-scroll">
<table class="leaderboard-table">
<thead>
<tr>
<th>Место</th>
<th>Игрок</th>
<th>Партий</th>
<th>Побед</th>
<th>Ничьих</th>
<th>Поражений</th>
<th>Очки</th>
</tr>
</thead>
<tbody><?php foreach ($players as $index => $player): ?><tr class="<?= (int) $currentUser['id'] === (int) $player['id'] ? 'own-row' : '' ?>">
<td>
<span class="rank rank-<?= min($index + 1, 4) ?>"><?= $index + 1 ?></span>
</td>
<td>
<span class="table-player">
<span class="avatar"><?= e(strtoupper(substr($player['username'], 0, 1))) ?></span>
<strong><?= e($player['username']) ?></strong><?= (int) $currentUser['id'] === (int) $player['id'] ? '<span class="badge">Вы</span>' : '' ?></span>
</td>
<td><?= e($player['played']) ?></td>
<td class="text-green"><?= e($player['wins'] ?? 0) ?></td>
<td><?= e($player['draws']) ?></td>
<td><?= e($player['losses']) ?></td>
<td class="points"><?= e($player['points']) ?></td>
</tr><?php endforeach ?></tbody>
</table>
</div><?php endif ?></section>
<p class="field-help">До 100 игроков. При равенстве очков выше игрок с большим числом побед, затем с меньшим числом партий, затем по логину. Заблокированные аккаунты скрыты.</p>
