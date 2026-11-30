<section class="empty-state panel">
<span class="eyebrow">GAMEHUB / <?= e($status) ?></span>
<h1><?= $status === 404 ? 'Здесь пока пусто' : 'Не удалось выполнить действие' ?></h1>
<p><?= e($message) ?></p>
<div class="button-row">
<a class="btn btn-primary" href="/">На главную</a><?php if ($status === 401): ?><a class="btn btn-secondary" href="/login">Войти в аккаунт</a><?php else: ?><a class="btn btn-secondary" href="/rooms">К комнатам</a><?php endif ?></div>
</section>
