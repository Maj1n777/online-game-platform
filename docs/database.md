# База данных

Схема: `app/Database/schema.sql`, `PRAGMA user_version = 1`. Инициализация: `php bin/init-db.php`. Повторный запуск сохраняет данные и настройки каталога (`INSERT OR IGNORE`). Файл задаётся `APP_DB`, по умолчанию `storage/gamehub.sqlite`.

## ER-диаграмма

```mermaid
erDiagram
    USERS ||--o{ ROOMS : host
    USERS o|--o{ ROOMS : guest
    GAMES ||--o{ ROOMS : game
    ROOMS ||--o{ MOVES : journal
    USERS ||--o{ MOVES : actor
    ROOMS ||--o| RESULTS : outcome
    USERS o|--o{ RESULTS : winner
    USERS {
        integer id PK
        text username UK
        text email UK
        text password_hash
        text role
        integer blocked
        integer auth_version
        text created_at
    }
    GAMES {
        integer id PK
        text slug UK
        text title
        integer enabled
    }
    ROOMS {
        integer id PK
        integer game_id FK
        integer host_id FK
        integer guest_id FK
        text status
        text board_json
        integer move_count
        integer version
        text created_at
        text started_at
        text finished_at
    }
    MOVES {
        integer id PK
        integer room_id FK
        integer user_id FK
        integer ply
        integer position
        integer symbol
        text created_at
    }
    RESULTS {
        integer room_id PK,FK
        integer winner_id FK
        text reason
        text created_at
    }
    LOGIN_ATTEMPTS {
        integer id PK
        text ip_hash
        integer attempted_at
    }
```

## users

`id` — PK AUTOINCREMENT. `username` — UNIQUE COLLATE NOCASE, 3–24 символа; сервис допускает ASCII (латиница, цифры, `_`, `-`), поэтому NOCASE корректно обеспечивает независимость от регистра. `email` — уникальный регистронезависимый адрес, формат/максимум 254 байта проверяет сервис, хранится в нижнем регистре. `password_hash` содержит только хеш.

`role`: CHECK player/admin, по умолчанию player. `blocked`: CHECK 0/1. `auth_version`: положительная версия отзыва сессий. `created_at`: UTC `YYYY-MM-DD HH:MM:SS`.

## games

`id` — PK, `slug` — UNIQUE и CHECK tic-tac-toe/connect-four, `title` — название, `enabled` — CHECK 0/1. Начальные ID 1 и 2. Игра не содержит результата конкретной партии.

## rooms

`id` — PK AUTOINCREMENT. FK: `game_id`, `host_id`, необязательный `guest_id`. CHECK запрещает одинаковых участников. Состояния: waiting/active/finished/cancelled. Active/finished требуют гостя, waiting требует его отсутствия. Терминальное состояние требует `finished_at`, остальные — NULL.

`board_json`: CHECK json_valid, плоский массив 9/42 чисел: 0 — свободно, 1 — хозяин, 2 — гость. Размер/содержимое формирует сервер. Индексация сверху вниз, слева направо. `move_count`: 0–42, определяет очередь. `version`: неотрицательный растущий номер состояния. Завершающий ход повышает его дважды (ход и завершение), поэтому клиент использует фактическое значение ответа. `created_at`, `started_at`, `finished_at` — UTC-времена жизненного цикла.

## moves

`id`, FK `room_id`, FK `user_id`, `ply` (1–42), `position` (0–41), `symbol` (1/2), `created_at`. UNIQUE `(room_id, ply)` запрещает повтор номера хода, UNIQUE `(room_id, position)` — повтор занятия клетки. Для Connect Four сохраняется реальная клетка после падения.

Триггер `move_participant` требует активную комнату и соответствие символа участнику. Очередь и допустимость позиции проверяет RoomService/движок до записи.

## results

`room_id` — PK и FK, один результат на комнату. `winner_id` — FK, NULL при ничьей. `reason`: CHECK win/draw/resign/blocked. CHECK разрешает NULL-победителя только для draw. `created_at` — UTC. Триггер `result_participant` требует finished-комнату и победителя из её участников.

Отмена не создаёт результата. История показывает также отмены, статистика учитывает только results. Отдельных изменяемых счётчиков побед нет.

## login_attempts

`id` — PK, `ip_hash` — SHA-256 от REMOTE_ADDR, `attempted_at` — Unix-время. Последние 15 минут ограничивают вход/регистрацию. Старые строки удаляются при следующей попытке. Введённые пароли и логины не сохраняются.

## Нормализация и транзакции

Пользователи, игры, комнаты, ходы и результаты разделены; названия и логины получаются JOIN. JSON-поле и move_count — осознанный снимок для дешёвого polling. Он обновляется атомарно с журналом ходов.

На каждом подключении включены foreign_keys, journal_mode WAL, busy_timeout 5000. Создание/подключение/ход/сдача/отмена/блокировка/смена доступности используют BEGIN IMMEDIATE, при исключении ROLLBACK. Удаление игровых сущностей через приложение не предусмотрено.

Индексы: статус комнат, хозяин, гость, победитель, IP/время попыток и UNIQUE-ограничения. Тесты выполняют integrity_check и foreign_key_check. Схема v1 служит первоначальной установке; будущие изменения требуют отдельной миграции.
