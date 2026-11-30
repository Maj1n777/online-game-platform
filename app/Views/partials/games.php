<div class="game-cards">
<?php foreach ($games as $game): $isTic = $game['slug'] === 'tic-tac-toe'; ?>
    <article class="game-card <?= $isTic ? 'tic-card' : 'four-card' ?>">
        <div class="game-art" aria-hidden="true">
            <span class="art-caption"><?= $isTic ? 'КЛАССИКА, КОТОРАЯ ВСЕГДА С ТОБОЙ' : 'ПРОДУМАЙ НА ОДИН ХОД ВПЕРЁД' ?></span>
            <?php if ($isTic): ?><div class="art-tic"><span>×</span><span>○</span><span>×</span><span></span><span>×</span><span>○</span><span>○</span><span></span><span>×</span></div>
            <?php else: ?><div class="art-four"><?php foreach ([0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,2,0,0,0,0,0,1,1,2,0,0,0,2,2,1,1,0,0,2,1,1,2,2,1,0] as $chip): ?><i class="chip-<?= $chip ?>"></i><?php endforeach ?></div><?php endif ?>
            <span class="art-label"><?= $isTic ? 'X / O' : 'CONNECT FOUR' ?></span>
        </div>
        <div class="game-card-body"><div class="game-meta"><span>2 игрока</span><span>Пошаговая</span><span><?= $isTic ? '3 × 3' : '7 × 6' ?></span></div><h3><?= e($game['title']) ?></h3><p><?= $isTic ? 'Три символа в линию. Девять клеток для твоей стратегии. Знакомая классика в новом формате.' : 'Собери четыре фишки в ряд, пока соперник строит свои планы. Простые правила, непростые решения.' ?></p>
            <div class="game-card-bottom"><span class="availability <?= $game['enabled'] ? '' : 'muted' ?>"><?= $game['enabled'] ? 'Доступна для игры' : 'Временно недоступна' ?></span>
                <?php if (!$game['enabled']): ?><span class="badge">Скоро вернётся</span><?php elseif ($currentUser): ?><form method="post" action="/rooms"><?= csrf_field() ?><input type="hidden" name="game_id" value="<?= e($game['id']) ?>"><button class="btn btn-primary btn-small">Создать комнату</button></form><?php else: ?><a class="btn btn-primary btn-small" href="/register">Начать играть</a><?php endif ?>
            </div>
        </div>
    </article>
<?php endforeach ?>
</div>
