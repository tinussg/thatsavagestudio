CREATE TABLE IF NOT EXISTS users (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  username TEXT NOT NULL UNIQUE,
  password_hash TEXT NOT NULL,
  created_at TEXT NOT NULL DEFAULT (datetime('now')),
  last_login_at TEXT
);
CREATE TABLE IF NOT EXISTS images (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  file_key TEXT NOT NULL UNIQUE,
  w INTEGER NOT NULL,
  h INTEGER NOT NULL,
  color TEXT NOT NULL DEFAULT '#888888',
  alt TEXT NOT NULL DEFAULT '',
  tags TEXT NOT NULL DEFAULT '',
  in_portfolio INTEGER NOT NULL DEFAULT 1,
  portfolio_order INTEGER NOT NULL DEFAULT 0,
  created_at TEXT NOT NULL DEFAULT (datetime('now'))
);
CREATE TABLE IF NOT EXISTS placements (
  image_id INTEGER NOT NULL REFERENCES images(id) ON DELETE CASCADE,
  slot TEXT NOT NULL,
  sort INTEGER NOT NULL DEFAULT 0,
  PRIMARY KEY (image_id, slot)
);
CREATE TABLE IF NOT EXISTS settings (
  key TEXT PRIMARY KEY,
  value TEXT
);
CREATE TABLE IF NOT EXISTS login_attempts (
  ip TEXT NOT NULL,
  username TEXT,
  attempted_at INTEGER NOT NULL
);
CREATE INDEX IF NOT EXISTS idx_login_attempts_time ON login_attempts (attempted_at)
