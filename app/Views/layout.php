<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="<?= e(\App\Core\Session::token()) ?>">
    <meta name="description" content="GameHub — онлайн-платформа пошаговых игр. Соревнуйтесь с друзьями в крестиках-ноликах и четырёх в ряд.">
    <title><?= e($title ?? 'Игровая платформа') ?> · GameHub</title>
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <link rel="stylesheet" href="/css/app.css">
    <script src="/js/app.js" defer></script>
</head>
<body>
<a class="skip-link" href="#main">Перейти к содержимому</a>
<header class="site-header">
    <div class="nav-shell">
        <a class="brand" href="/" aria-label="GameHub — главная"><span class="brand-icon">g<span>+</span></span>Game<span>Hub</span></a>
        <nav class="main-nav" aria-label="Главная навигация">
            <a href="/catalog">Игры</a><a href="/rooms">Комнаты</a><a href="/leaderboard">Рейтинг</a>
            <?php if ($currentUser): ?><a href="/dashboard">Мой профиль</a><?php endif ?>
            <?php if (($currentUser['role'] ?? '') === 'admin'): ?><a href="/admin">Управление</a><?php endif ?>
        </nav>
        <div class="nav-actions">
            <?php if ($currentUser): ?>
                <span class="user-chip"><span class="avatar"><?= e(strtoupper(substr($currentUser['username'], 0, 1))) ?></span><?= e($currentUser['username']) ?></span>
                <form method="post" action="/logout"><?= csrf_field() ?><button class="btn btn-quiet btn-small">Выйти</button></form>
            <?php else: ?><a class="btn btn-quiet btn-small" href="/login">Войти</a><a class="btn btn-primary btn-small" href="/register">Регистрация</a><?php endif ?>
        </div>
    </div>
</header>
<main id="main" class="container">
    <?php if ($flash): ?><div class="notice <?= e($flash['type']) ?>" role="status"><?= e($flash['message']) ?></div><?php endif ?>
    <?= $content ?>
</main>
<footer class="site-footer"><div class="container footer-inner"><a class="brand brand-small" href="/">Game<span>Hub</span></a><span>Два игрока. Одна стратегия. Твой ход.</span><span>Курсовой проект · РТУ МИРЭА</span></div></footer>
</body>
</html>
