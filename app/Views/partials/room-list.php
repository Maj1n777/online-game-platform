<?php if (!$listRooms): ?><div class="empty-state compact">
<span class="empty-icon">◇</span>
<h3><?= e($emptyTitle ?? 'Пока нет комнат') ?></h3>
<p><?= e($emptyText ?? 'Создайте свою комнату и пригласите соперника.') ?></p>
</div><?php else: ?>
<div class="room-list">
<?php foreach ($listRooms as $item): $isMine = in_array((int) $currentUser['id'], [(int) $item['host_id'], (int) $item['guest_id']], true); ?>
<article class="room-row">
<span class="room-game-icon <?= $item['slug'] === 'connect-four' ? 'purple' : '' ?>"><?= $item['slug'] === 'connect-four' ? '●' : '×' ?></span>
<div class="room-info">
<strong><?= e($item['game_title']) ?></strong>
<span>#<?= e($item['id']) ?> · <?= e($item['host_name']) ?><?= $item['guest_name'] ? ' vs ' . e($item['guest_name']) : '' ?></span>
</div>
<span class="badge <?= $item['status'] === 'active' ? 'badge-blue' : '' ?>"><?= e(status_label($item['status'])) ?></span>
<div class="room-row-action"><?php if ($isMine): ?><a class="btn btn-secondary btn-small" href="/rooms/<?= e($item['id']) ?>">Открыть</a><?php else: ?><form method="post" action="/rooms/<?= e($item['id']) ?>/join"><?= csrf_field() ?><button class="btn btn-primary btn-small">Присоединиться</button>
</form><?php endif ?></div>
</article>
<?php endforeach ?>
</div>
<?php endif ?>
