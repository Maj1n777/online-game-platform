<div class="page-heading heading-row">
<div>
<span class="eyebrow">ВСТРЕЧАЕМСЯ ЗА ИГРОВЫМ ПОЛЕМ</span>
<h1>Игровые комнаты<span class="accent">.</span>
</h1>
<p>Присоединяйся к сопернику или начинай свою партию.</p>
</div>
<a href="/rooms" class="btn btn-secondary">Обновить список</a>
</div>
<div class="lobby-layout">
<div>
<section class="panel">
<div class="section-heading small">
<h2>Открытые комнаты</h2>
<span class="badge"><?= count($rooms) ?></span>
</div><?php $listRooms = $rooms; $emptyTitle = 'Стол свободен'; $emptyText = 'Открытых комнат пока нет. Создайте первую — она появится в общем списке.'; require BASE_PATH . '/app/Views/partials/room-list.php' ?></section>
<section class="panel section-gap">
<div class="section-heading small">
<h2>Мои текущие комнаты</h2>
</div><?php $listRooms = $myRooms; $emptyTitle = 'Время для новой партии'; $emptyText = 'Здесь появятся ваши ожидающие и активные игры.'; require BASE_PATH . '/app/Views/partials/room-list.php' ?></section>
</div>
<aside>
<section class="panel create-panel">
<span class="eyebrow">ТВОИ ПРАВИЛА ВСТРЕЧИ</span>
<h2>Создать комнату</h2>
<p class="muted">Выбери игру. Второй игрок сможет присоединиться из списка.</p>
<form method="post" action="/rooms" class="stack"><?= csrf_field() ?><label>Игра<select name="game_id" required><?php foreach ($games as $game): ?><?php if ($game['enabled']): ?><option value="<?= e($game['id']) ?>"><?= e($game['title']) ?></option><?php endif ?><?php endforeach ?></select>
</label>
<button class="btn btn-primary btn-block" <?= !array_filter($games, fn($g) => $g['enabled']) ? 'disabled' : '' ?>>Создать комнату</button>
</form>
<p class="field-help">Создатель ходит первым. Можно иметь до трёх комнат в ожидании.</p>
</section>
<div class="tip-card">
<strong>Сыграем с другом?</strong>
<p>Попросите его войти в свой аккаунт, открыть «Комнаты» и найти вашу по номеру.</p>
</div>
</aside>
</div>
