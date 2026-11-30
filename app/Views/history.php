<div class="page-heading">
<span class="eyebrow">КАЖДАЯ ПАРТИЯ ИМЕЕТ ЗНАЧЕНИЕ</span>
<h1>История игр<span class="accent">.</span>
</h1>
<p>Победы, ничьи и опыт — всё в одном месте.</p>
</div>
<section class="panel"><?php require BASE_PATH . '/app/Views/partials/history-table.php' ?></section>
<nav class="pagination" aria-label="Страницы истории"><?php if ($page > 1): ?><a class="btn btn-secondary btn-small" href="/history?page=<?= $page - 1 ?>">Предыдущая</a><?php endif ?><span>Страница <?= e($page) ?></span><?php if ($hasNext): ?><a class="btn btn-secondary btn-small" href="/history?page=<?= $page + 1 ?>">Следующая</a><?php endif ?></nav>
