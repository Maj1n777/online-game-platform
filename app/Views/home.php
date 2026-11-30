<section class="hero">
<div class="hero-copy">
<span class="eyebrow">
<span class="tiny-square">
</span> ТВОЯ ТЕРРИТОРИЯ ИГРЫ</span>
<h1>Знакомые игры.<br>Новые <span class="gradient-text">победы.</span>
</h1>
<p>Сделай паузу. Найди соперника. Покажи свой лучший ход.<br class="desktop-only"> Играй с друзьями прямо в браузере — всё просто.</p>
<div class="button-row">
<a class="btn btn-primary" href="<?= $currentUser ? '/rooms' : '/register' ?>"><?= $currentUser ? 'Найти соперника' : 'Присоединиться к игре' ?></a>
<a class="btn btn-secondary" href="/catalog">Выбрать игру</a>
</div>
<div class="hero-details">
<span>
<b>01</b> Выбери игру</span>
<span>
<b>02</b> Найди соперника</span>
<span>
<b>03</b> Сделай свой ход</span>
</div>
</div>
<div class="hero-visual" aria-hidden="true">
<div class="orbit orbit-one">
</div>
<div class="orbit orbit-two">
</div>
<div class="floating-symbol float-x">×</div>
<div class="floating-symbol float-o">○</div>
<div class="hero-board">
<div class="hero-board-top">
<span>КРЕСТИКИ-НОЛИКИ</span>
<span class="badge">1 на 1</span>
</div>
<div class="hero-tic">
<span>×</span>
<span>○</span>
<span>
</span>
<span>
</span>
<span>×</span>
<span>○</span>
<span>○</span>
<span>
</span>
<span class="winning-cell">×</span>
</div>
<div class="hero-board-bottom">
<span class="small-avatar">X</span>
<span>Твой следующий ход</span>
<span class="decorative-dot">
</span>
</div>
</div>
<div class="visual-note">
<span class="note-icon">✦</span>
<div>
<strong>Маленькое поле. Большие эмоции.</strong>
<span>Проверь свою стратегию</span>
</div>
</div>
</div>
</section>
<div class="feature-strip">
<div>
<span class="feature-icon">◎</span>
<span>
<strong>Живые соперники</strong>
<small>Играйте друг против друга</small>
</span>
</div>
<div>
<span class="feature-icon">◇</span>
<span>
<strong>Без установки</strong>
<small>Открывай браузер и играй</small>
</span>
</div>
<div>
<span class="feature-icon">♜</span>
<span>
<strong>Каждая победа в зачёт</strong>
<small>История, статистика и рейтинг</small>
</span>
</div>
</div>
<section class="section">
<div class="section-heading">
<div>
<span class="eyebrow">НАЙДИ СВОЮ ИГРУ</span>
<h2>Классика с характером</h2>
</div>
<a class="text-link" href="/catalog">Весь каталог <span class="link-count">02</span>
</a>
</div><?php require BASE_PATH . '/app/Views/partials/games.php' ?></section>
<section class="start-banner">
<div>
<span class="eyebrow">СОПЕРНИК УЖЕ БЛИЖЕ, ЧЕМ КАЖЕТСЯ</span>
<h2>Хорошая партия начинается с тебя.</h2>
<p>Создай комнату и позови друга. Или присоединяйся к открытой.</p>
</div>
<a class="btn btn-primary" href="<?= $currentUser ? '/rooms' : '/register' ?>">В игру</a>
</section>
