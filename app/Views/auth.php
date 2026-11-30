<div class="auth-shell">
    <aside class="auth-aside"><span class="eyebrow">GAMEHUB / СООБЩЕСТВО ИГРОКОВ</span><h1>Большие победы<br>начинаются<br>с одного хода<span class="accent">.</span></h1><p>Знакомые игры. Живые соперники.<br>И ещё одна причина сыграть реванш.</p><div class="mini-grid" aria-hidden="true"><span>×</span><span>○</span><span></span><span></span><span>×</span><span>○</span><span>○</span><span></span><span>×</span></div></aside>
    <section class="panel auth-panel"><span class="eyebrow"><?= $register ? 'ПРИСОЕДИНЯЙСЯ К ИГРЕ' : 'С ВОЗВРАЩЕНИЕМ' ?></span><h2><?= $register ? 'Создать аккаунт' : 'Войти в GameHub' ?></h2><p class="muted"><?= $register ? 'Твой игровой профиль — в паре шагов.' : 'Твои соперники уже ждут следующего хода.' ?></p>
        <?php if (isset($error)): ?><div class="notice error" role="alert"><?= e($error) ?></div><?php endif ?>
        <form method="post" action="<?= $register ? '/register' : '/login' ?>" class="stack">
            <?= csrf_field() ?>
            <label>Логин<input name="username" required minlength="3" maxlength="24" pattern="[a-zA-Z0-9_-]{3,24}" autocomplete="username" placeholder="Например, PlayerOne" value="<?= e(is_string($_POST['username'] ?? null) ? $_POST['username'] : '') ?>"></label>
            <?php if ($register): ?><label>Электронная почта<input type="email" name="email" required maxlength="254" autocomplete="email" placeholder="you@example.com" value="<?= e(is_string($_POST['email'] ?? null) ? $_POST['email'] : '') ?>"></label><?php endif ?>
            <label>Пароль<input type="password" name="password" required <?= $register ? 'minlength="10" maxlength="72"' : '' ?> autocomplete="<?= $register ? 'new-password' : 'current-password' ?>" placeholder="<?= $register ? 'От 10 символов' : 'Ваш пароль' ?>"></label>
            <?php if ($register): ?><label>Повторите пароль<input type="password" name="password_confirmation" required minlength="10" maxlength="72" autocomplete="new-password"></label><p class="field-help">Логин: латиница, цифры, дефис и _. Пароль: 10–72 байта; русские буквы занимают по 2 байта. Почта не публикуется.</p><?php endif ?>
            <button class="btn btn-primary btn-block"><?= $register ? 'Зарегистрироваться' : 'Войти' ?></button>
        </form>
        <p class="auth-switch"><?= $register ? 'Уже есть аккаунт?' : 'Первый раз здесь?' ?> <a href="<?= $register ? '/login' : '/register' ?>"><?= $register ? 'Войти' : 'Создать аккаунт' ?></a></p>
    </section>
</div>
