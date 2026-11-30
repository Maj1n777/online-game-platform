CREATE TABLE IF NOT EXISTS users (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    username TEXT NOT NULL COLLATE NOCASE UNIQUE CHECK(length(username) BETWEEN 3 AND 24),
    email TEXT NOT NULL COLLATE NOCASE UNIQUE,
    password_hash TEXT NOT NULL,
    role TEXT NOT NULL DEFAULT 'player' CHECK(role IN ('player', 'admin')),
    blocked INTEGER NOT NULL DEFAULT 0 CHECK(blocked IN (0, 1)),
    auth_version INTEGER NOT NULL DEFAULT 1 CHECK(auth_version >= 1),
    created_at TEXT NOT NULL DEFAULT (strftime('%Y-%m-%d %H:%M:%S', 'now'))
);

CREATE TABLE IF NOT EXISTS games (
    id INTEGER PRIMARY KEY,
    slug TEXT NOT NULL UNIQUE CHECK(slug IN ('tic-tac-toe', 'connect-four')),
    title TEXT NOT NULL,
    enabled INTEGER NOT NULL DEFAULT 1 CHECK(enabled IN (0, 1))
);

CREATE TABLE IF NOT EXISTS rooms (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    game_id INTEGER NOT NULL REFERENCES games(id),
    host_id INTEGER NOT NULL REFERENCES users(id),
    guest_id INTEGER REFERENCES users(id),
    status TEXT NOT NULL DEFAULT 'waiting' CHECK(status IN ('waiting', 'active', 'finished', 'cancelled')),
    board_json TEXT NOT NULL CHECK(json_valid(board_json)),
    move_count INTEGER NOT NULL DEFAULT 0 CHECK(move_count BETWEEN 0 AND 42),
    version INTEGER NOT NULL DEFAULT 0 CHECK(version >= 0),
    created_at TEXT NOT NULL DEFAULT (strftime('%Y-%m-%d %H:%M:%S', 'now')),
    started_at TEXT,
    finished_at TEXT,
    CHECK(guest_id IS NULL OR guest_id <> host_id),
    CHECK(status NOT IN ('active', 'finished') OR guest_id IS NOT NULL),
    CHECK(status <> 'waiting' OR guest_id IS NULL),
    CHECK((status IN ('finished', 'cancelled') AND finished_at IS NOT NULL) OR (status IN ('waiting', 'active') AND finished_at IS NULL))
);

CREATE TABLE IF NOT EXISTS moves (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    room_id INTEGER NOT NULL REFERENCES rooms(id),
    user_id INTEGER NOT NULL REFERENCES users(id),
    ply INTEGER NOT NULL CHECK(ply BETWEEN 1 AND 42),
    position INTEGER NOT NULL CHECK(position BETWEEN 0 AND 41),
    symbol INTEGER NOT NULL CHECK(symbol IN (1, 2)),
    created_at TEXT NOT NULL DEFAULT (strftime('%Y-%m-%d %H:%M:%S', 'now')),
    UNIQUE(room_id, ply),
    UNIQUE(room_id, position)
);

CREATE TABLE IF NOT EXISTS results (
    room_id INTEGER PRIMARY KEY REFERENCES rooms(id),
    winner_id INTEGER REFERENCES users(id),
    reason TEXT NOT NULL CHECK(reason IN ('win', 'draw', 'resign', 'blocked')),
    created_at TEXT NOT NULL DEFAULT (strftime('%Y-%m-%d %H:%M:%S', 'now')),
    CHECK((reason = 'draw' AND winner_id IS NULL) OR (reason <> 'draw' AND winner_id IS NOT NULL))
);

CREATE TABLE IF NOT EXISTS login_attempts (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    ip_hash TEXT NOT NULL,
    attempted_at INTEGER NOT NULL
);

CREATE INDEX IF NOT EXISTS idx_rooms_status ON rooms(status, id DESC);
CREATE INDEX IF NOT EXISTS idx_rooms_host ON rooms(host_id, id DESC);
CREATE INDEX IF NOT EXISTS idx_rooms_guest ON rooms(guest_id, id DESC);
CREATE INDEX IF NOT EXISTS idx_results_winner ON results(winner_id);
CREATE INDEX IF NOT EXISTS idx_attempts_ip ON login_attempts(ip_hash, attempted_at);

CREATE TRIGGER IF NOT EXISTS result_participant BEFORE INSERT ON results
BEGIN
    SELECT CASE WHEN NOT EXISTS (
        SELECT 1 FROM rooms WHERE id = NEW.room_id AND status = 'finished'
        AND (NEW.winner_id IS NULL OR NEW.winner_id IN (host_id, guest_id))
    ) THEN RAISE(ABORT, 'Invalid result participant or room status') END;
END;

CREATE TRIGGER IF NOT EXISTS move_participant BEFORE INSERT ON moves
BEGIN
    SELECT CASE WHEN NOT EXISTS (
        SELECT 1 FROM rooms WHERE id = NEW.room_id AND status = 'active'
        AND ((NEW.symbol = 1 AND NEW.user_id = host_id) OR (NEW.symbol = 2 AND NEW.user_id = guest_id))
    ) THEN RAISE(ABORT, 'Invalid move participant') END;
END;

INSERT OR IGNORE INTO games(id, slug, title) VALUES (1, 'tic-tac-toe', 'Крестики-нолики');
INSERT OR IGNORE INTO games(id, slug, title) VALUES (2, 'connect-four', 'Четыре в ряд');
PRAGMA user_version = 1;
