'use strict';

document.querySelectorAll('form[data-confirm]').forEach((form) => {
    form.addEventListener('submit', (event) => {
        if (!window.confirm(form.dataset.confirm)) event.preventDefault();
    });
});
document.querySelectorAll('.main-nav a').forEach((link) => {
    if (window.location.pathname === new URL(link.href).pathname) link.setAttribute('aria-current', 'page');
});

const gameRoom = document.getElementById('game-room');
if (gameRoom) startRoom(gameRoom);

function startRoom(root) {
    const roomId = root.dataset.roomId;
    const isTic = root.dataset.game === 'tic-tac-toe';
    const board = document.getElementById('game-board');
    const banner = document.getElementById('turn-banner');
    const errorBox = document.getElementById('game-error');
    const sync = document.getElementById('sync-status');
    const resultBox = document.getElementById('game-result');
    const resign = document.getElementById('resign-button');
    const cancel = document.getElementById('cancel-button');
    const token = document.querySelector('meta[name="csrf-token"]').content;
    const cells = [];
    const controls = [];
    let state = null;
    let busy = false;
    let connected = false;
    let stopped = false;
    let timer;
    let sequence = 0;

    // Build the controls once, preserving keyboard focus during polling.
    if (!isTic) {
        for (let col = 0; col < 7; col++) {
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'column-button';
            button.textContent = String(col + 1);
            button.setAttribute('aria-label', `Опустить фишку в столбец ${col + 1}`);
            button.disabled = true;
            button.addEventListener('click', () => mutate('move', { action: col }));
            controls.push(button);
            board.append(button);
        }
    }
    for (let i = 0; i < (isTic ? 9 : 42); i++) {
        const cell = document.createElement(isTic ? 'button' : 'span');
        cell.className = 'board-cell';
        if (isTic) {
            cell.type = 'button';
            cell.disabled = true;
            cell.addEventListener('click', () => mutate('move', { action: i }));
        } else {
            cell.setAttribute('role', 'img');
        }
        cells.push(cell);
        board.append(cell);
    }

    function schedule() {
        clearTimeout(timer);
        if (!stopped) timer = setTimeout(poll, document.hidden ? 5000 : 1500);
    }

    async function request(path, options = {}) {
        const response = await fetch(path, {
            credentials: 'same-origin', cache: 'no-store', signal: AbortSignal.timeout(10000), ...options,
        });
        const data = await response.json();
        if (!response.ok) {
            const error = new Error(data.error || 'Не удалось выполнить запрос.');
            error.status = response.status;
            throw error;
        }
        return data;
    }

    function showError(error) {
        errorBox.hidden = false;
        errorBox.textContent = error.message;
        if ([401, 403, 404].includes(error.status)) {
            stopped = true;
            connected = false;
            sync.textContent = 'Доступ прекращён. Обновите страницу.';
        }
    }

    function render() {
        if (!state) return;
        const ownTurn = state.status === 'active' && state.turn_id === state.viewer_id;
        const allowed = ownTurn && connected && !busy && !stopped;
        cells.forEach((cell, index) => {
            const value = state.board[index];
            cell.className = `board-cell piece-${value}`;
            cell.textContent = isTic ? ['', '×', '○'][value] : '';
            const piece = isTic ? ['Свободно', 'Крестик', 'Нолик'][value] : ['Свободно', 'Синяя фишка', 'Фиолетовая фишка'][value];
            cell.setAttribute('aria-label', `${isTic ? 'Клетка' : 'Ячейка'} ${index + 1}: ${piece}`);
            if (isTic) cell.disabled = !allowed || value !== 0;
        });
        controls.forEach((control, index) => { control.disabled = !allowed || state.board[index] !== 0; });
        document.getElementById('host-name').textContent = state.host.name;
        document.getElementById('guest-name').textContent = state.guest?.name || 'Ожидаем игрока';
        document.getElementById('move-count').textContent = String(state.move_count);
        document.getElementById('host-card').classList.toggle('player-active', state.turn_id === state.host.id);
        document.getElementById('guest-card').classList.toggle('player-active', Boolean(state.guest && state.turn_id === state.guest.id));
        const participant = state.viewer_id === state.host.id || state.viewer_id === state.guest?.id;
        resign.hidden = state.status !== 'active' || !participant;
        cancel.hidden = state.status !== 'waiting' || state.viewer_id !== state.host.id;
        resign.disabled = cancel.disabled = busy || !connected || stopped;
        banner.classList.toggle('your-turn', ownTurn);
        resultBox.hidden = true;
        if (state.status === 'waiting') {
            banner.textContent = 'Ожидаем второго игрока';
            document.getElementById('board-caption').textContent = `Попросите друга войти в аккаунт и найти комнату #${roomId} в списке.`;
        } else if (state.status === 'active') {
            const turnName = state.turn_id === state.host.id ? state.host.name : state.guest.name;
            banner.textContent = ownTurn ? 'Твой ход. Выбирай стратегию.' : `Ходит ${turnName}`;
            document.getElementById('board-caption').textContent = isTic ? 'Нажмите на свободную клетку, когда наступит ваш ход.' : 'Нажмите номер столбца, чтобы опустить фишку.';
        } else if (state.status === 'cancelled') {
            banner.textContent = 'Комната отменена';
            document.getElementById('board-caption').textContent = 'Эта партия не началась и не учитывается в статистике.';
        } else {
            banner.textContent = 'Партия завершена';
            resultBox.hidden = false;
            const winner = state.result.winner_id;
            const winnerName = winner === state.host.id ? state.host.name : state.guest.name;
            resultBox.textContent = winner === null ? 'Ничья. Достойные соперники!' : (winner === state.viewer_id ? 'Победа! Отличная партия.' : `Победитель — ${winnerName}.`);
            const reasons = { win: 'Победная комбинация собрана.', draw: 'Поле заполнено.', resign: 'Один из игроков сдался.', blocked: 'Игрок заблокирован администратором.' };
            document.getElementById('board-caption').textContent = `${reasons[state.result.reason]} Результат сохранён в истории.`;
        }
    }

    async function poll() {
        if (busy || stopped) { schedule(); return; }
        const id = ++sequence;
        try {
            const data = await request(`/api/rooms/${roomId}`);
            if (id !== sequence) return;
            state = data;
            connected = true;
            sync.textContent = 'Состояние синхронизировано';
            errorBox.hidden = true;
            if (['finished', 'cancelled'].includes(state.status)) stopped = true;
            render();
        } catch (error) {
            if (id !== sequence) return;
            connected = false;
            sync.textContent = 'Связь потеряна · переподключаемся…';
            if (error.status) showError(error);
            render();
        } finally {
            schedule();
        }
    }

    async function mutate(action, extra = {}) {
        if (busy || !state || stopped || !connected) return;
        busy = true;
        ++sequence; // Ignore a polling response started before this mutation.
        clearTimeout(timer);
        errorBox.hidden = true;
        render();
        try {
            state = await request(`/api/rooms/${roomId}/${action}`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': token },
                body: JSON.stringify({ ...extra, version: state.version }),
            });
            connected = true;
            if (['finished', 'cancelled'].includes(state.status)) stopped = true;
        } catch (error) {
            showError(error.status ? error : new Error('Ответ не получен. Поле обновится с сервера; дождитесь синхронизации.'));
            if (!error.status) connected = false;
        } finally {
            busy = false;
            render();
            schedule();
        }
    }

    resign.addEventListener('click', () => {
        if (window.confirm('Сдаться? Сопернику будет засчитана победа.')) mutate('resign');
    });
    cancel.addEventListener('click', () => {
        if (window.confirm('Отменить комнату до начала игры?')) mutate('cancel');
    });
    document.addEventListener('visibilitychange', () => { if (!document.hidden && !stopped && !busy) poll(); });
    poll();
}
