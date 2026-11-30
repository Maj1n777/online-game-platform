<?php if (!$history): ?><div class="empty-state compact">
<span class="empty-icon">◎</span>
<h3>История только начинается</h3>
<p>Завершите первую партию — её результат появится здесь.</p>
</div><?php else: ?>
<div class="table-scroll">
<table>
<thead>
<tr>
<th>Партия</th>
<th>Соперник</th>
<th>Результат</th>
<th>Дата · МСК</th>
<th>
<span class="sr-only">Просмотр</span>
</th>
</tr>
</thead>
<tbody>
<?php foreach ($history as $item): $mine = (int) $currentUser['id']; $opponent = (int) $item['host_id'] === $mine ? $item['guest_name'] : $item['host_name']; $label = $item['status'] === 'cancelled' ? 'Отменена' : ($item['winner_id'] === null ? 'Ничья' : ((int) $item['winner_id'] === $mine ? 'Победа' : 'Поражение')); ?>
<tr>
<td>
<strong><?= e($item['game_title']) ?></strong>
<small>#<?= e($item['id']) ?> · <?= e($item['move_count']) ?> ходов</small>
</td>
<td><?= e($opponent ?? 'Не подключился') ?></td>
<td>
<span class="badge <?= $label === 'Победа' ? 'badge-green' : ($label === 'Поражение' ? 'badge-red' : '') ?>"><?= e($label) ?></span><?php if ($item['reason'] === 'resign'): ?><small>Сдача игрока</small><?php elseif ($item['reason'] === 'blocked'): ?><small>Блокировка игрока</small><?php endif ?></td>
<td><?= e(date_label($item['finished_at'])) ?></td>
<td>
<a class="text-link" href="/rooms/<?= e($item['id']) ?>">Открыть</a>
</td>
</tr>
<?php endforeach ?>
</tbody>
</table>
</div><?php endif ?>
