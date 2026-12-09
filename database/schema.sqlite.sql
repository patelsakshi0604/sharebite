-- ShareBite schema (SQLite). Applied automatically on first run.
PRAGMA foreign_keys = ON;

CREATE TABLE IF NOT EXISTS users (
    id            INTEGER PRIMARY KEY AUTOINCREMENT,
    name          TEXT    NOT NULL,
    email         TEXT    NOT NULL UNIQUE,
    password_hash TEXT    NOT NULL,
    role          TEXT    NOT NULL CHECK (role IN ('donor', 'receiver')),
    phone         TEXT,
    city          TEXT,
    organisation  TEXT,
    created_at    TEXT    NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS donations (
    id             INTEGER PRIMARY KEY AUTOINCREMENT,
    donor_id       INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    food_name      TEXT    NOT NULL,
    quantity       INTEGER NOT NULL CHECK (quantity > 0),
    food_type      TEXT    NOT NULL CHECK (food_type IN ('vegetarian', 'non-vegetarian', 'eggetarian', 'vegan')),
    best_before    TEXT    NOT NULL,
    pickup_from    TEXT    NOT NULL,
    pickup_to      TEXT    NOT NULL,
    pickup_address TEXT    NOT NULL,
    notes          TEXT,
    status         TEXT    NOT NULL DEFAULT 'available' CHECK (status IN ('available', 'reserved', 'collected', 'cancelled')),
    created_at     TEXT    NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS requests (
    id           INTEGER PRIMARY KEY AUTOINCREMENT,
    donation_id  INTEGER NOT NULL REFERENCES donations(id) ON DELETE CASCADE,
    receiver_id  INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    people       INTEGER NOT NULL CHECK (people > 0),
    message      TEXT,
    status       TEXT    NOT NULL DEFAULT 'pending' CHECK (status IN ('pending', 'accepted', 'declined', 'collected', 'withdrawn')),
    created_at   TEXT    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE (donation_id, receiver_id)
);

CREATE INDEX IF NOT EXISTS idx_donations_status ON donations(status);
CREATE INDEX IF NOT EXISTS idx_requests_donation ON requests(donation_id);
