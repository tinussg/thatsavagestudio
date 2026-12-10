<?php
// Shared library: config, PDO, settings, escaping, tags.
declare(strict_types=1);

define('APP_DIR', __DIR__);
define('ROOT_DIR', dirname(APP_DIR));
define('UPLOAD_DIR', ROOT_DIR . '/uploads/work');

function cfg(?string $key = null)
{
    static $c = null;
    if ($c === null) $c = require APP_DIR . '/config.php';
    return $key === null ? $c : ($c[$key] ?? null);
}

function e(?string $s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $pdo = new PDO(cfg('db_dsn'), cfg('db_user'), cfg('db_pass'), [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        if ($pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite') {
            $pdo->exec('PRAGMA foreign_keys = ON');
        }
    }
    return $pdo;
}

function db_driver(): string { return db()->getAttribute(PDO::ATTR_DRIVER_NAME); }

/* ---------- tags ---------- */
function tag_labels(): array
{
    return [
        'realism'   => 'Realism',
        'portraits' => 'Portraits',
        'religious' => 'Religious',
        'animals'   => 'Animals & Wildlife',
        'sleeves'   => 'Sleeves',
        'colour'    => 'Colour',
        'coverups'  => 'Cover-ups',
    ];
}

/* ---------- settings ---------- */
function setting(string $key, ?string $default = null): ?string
{
    $st = db()->prepare('SELECT value FROM settings WHERE `key` = ?');
    $st->execute([$key]);
    $v = $st->fetchColumn();
    return $v === false ? $default : (string)$v;
}
function setting_json(string $key, array $default = []): array
{
    $v = setting($key);
    if ($v === null) return $default;
    $d = json_decode($v, true);
    return is_array($d) ? $d : $default;
}
function set_setting(string $key, string $value): void
{
    $p = db();
    $chk = $p->prepare('SELECT 1 FROM settings WHERE `key` = ?');
    $chk->execute([$key]);
    $sql = $chk->fetchColumn()
        ? 'UPDATE settings SET value = ? WHERE `key` = ?'
        : 'INSERT INTO settings (value, `key`) VALUES (?, ?)';
    $p->prepare($sql)->execute([$value, $key]);
}

/* safe JSON for embedding inside <script> */
function js_json($v): string
{
    return json_encode($v, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
}

/* ---------- images / placements ---------- */
function img_url(array $img, int $w): string
{
    return 'uploads/work/' . $img['file_key'] . '-' . $w . '.webp';
}
function img_url_fallback(array $img): string
{
    return 'uploads/work/' . $img['file_key'] . '-1600.jpg';
}
function image_tags(array $img): array
{
    return $img['tags'] === '' ? [] : explode(',', $img['tags']);
}
function image_alt(array $img): string
{
    if (!empty($img['alt'])) return $img['alt'];
    $tags = image_tags($img);
    return in_array('colour', $tags, true)
        ? 'Tattoo by That Savage Studio — colour piece ' . $img['file_key']
        : 'Black and grey realism tattoo by That Savage Studio — piece ' . $img['file_key'];
}
function all_images(): array
{
    return db()->query('SELECT * FROM images ORDER BY portfolio_order, id')->fetchAll();
}
function portfolio_images(): array
{
    return db()->query('SELECT * FROM images WHERE in_portfolio = 1 ORDER BY portfolio_order, id')->fetchAll();
}
function slot_images(string $slot): array
{
    $st = db()->prepare(
        'SELECT i.* FROM placements p JOIN images i ON i.id = p.image_id
         WHERE p.slot = ? ORDER BY p.sort, i.id');
    $st->execute([$slot]);
    return $st->fetchAll();
}
function image_slots(int $image_id): array
{
    $st = db()->prepare('SELECT slot FROM placements WHERE image_id = ? ORDER BY slot');
    $st->execute([$image_id]);
    return $st->fetchAll(PDO::FETCH_COLUMN);
}
function set_slot(int $image_id, string $slot, bool $on): void
{
    $p = db();
    if ($on) {
        $chk = $p->prepare('SELECT 1 FROM placements WHERE image_id = ? AND slot = ?');
        $chk->execute([$image_id, $slot]);
        if (!$chk->fetchColumn()) {
            if ($slot === 'artist') $p->prepare('DELETE FROM placements WHERE slot = ?')->execute(['artist']);
            $max = $p->prepare('SELECT COALESCE(MAX(sort),0) FROM placements WHERE slot = ?');
            $max->execute([$slot]);
            $p->prepare('INSERT INTO placements (image_id, slot, sort) VALUES (?,?,?)')
              ->execute([$image_id, $slot, (int)$max->fetchColumn() + 1]);
        }
    } else {
        $p->prepare('DELETE FROM placements WHERE image_id = ? AND slot = ?')->execute([$image_id, $slot]);
    }
}
function manifest_entry(array $img): array
{
    return [
        'id'    => $img['file_key'],
        'w'     => (int)$img['w'],
        'h'     => (int)$img['h'],
        'color' => $img['color'],
        'tags'  => image_tags($img),
        'alt'   => image_alt($img),
        'src'   => img_url($img, 800),
        'src2x' => img_url($img, 1600),
        'jpg'   => img_url_fallback($img),
    ];
}

/* ---------- content lists (admin editor + save validation) ---------- */
function content_list_fields(): array
{
    return [
        'stats'    => ['title' => 'Stats',    'fields' => ['value' => 'Value', 'label' => 'Label']],
        'services' => ['title' => 'Services', 'fields' => ['name' => 'Name', 'service' => 'Booking select value', 'price' => 'Price', 'duration' => 'Duration', 'desc' => 'Description']],
        'process'  => ['title' => 'Process',  'fields' => ['title' => 'Title', 'desc' => 'Description']],
        'reviews'  => ['title' => 'Reviews',  'fields' => ['name' => 'Name', 'piece' => 'Piece', 'stars' => 'Stars 1-5', 'quote' => 'Quote']],
        'faq'      => ['title' => 'FAQ',      'fields' => ['q' => 'Question', 'a' => 'Answer']],
    ];
}

/* ---------- https / headers ---------- */
function is_https(): bool
{
    return (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off')
        || strtolower((string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';
}
function send_security_headers(bool $admin = false): void
{
    if (headers_sent()) return;
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header("Content-Security-Policy: frame-ancestors 'none'");
    header('Referrer-Policy: strict-origin-when-cross-origin');
    if (is_https()) header('Strict-Transport-Security: max-age=31536000');
    if ($admin) header('Cache-Control: no-store');
}

/* ---------- login hardening ---------- */
function ensure_login_attempts_schema(): void
{
    static $done = false;
    if ($done) return;
    $p = db();
    if (db_driver() === 'sqlite') {
        $has = false;
        foreach ($p->query('PRAGMA table_info(login_attempts)')->fetchAll() as $c) if ($c['name'] === 'username') $has = true;
        if (!$has) $p->exec('ALTER TABLE login_attempts ADD COLUMN username TEXT');
    } else {
        if (!$p->query("SHOW COLUMNS FROM login_attempts LIKE 'username'")->fetch()) {
            $p->exec('ALTER TABLE login_attempts ADD COLUMN username VARCHAR(64) NULL');
        }
    }
    $done = true;
}
function login_dummy_hash(): string
{
    $h = setting('login_dummy_hash');
    if ($h === null || $h === '' || password_needs_rehash($h, PASSWORD_DEFAULT)) {
        $h = password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT);
        set_setting('login_dummy_hash', $h);
    }
    return $h;
}

/* ---------- sessions / csrf ---------- */
function start_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) return;
    session_set_cookie_params([
        'lifetime' => 0, 'path' => '/', 'httponly' => true,
        'samesite' => 'Lax',
        'secure' => is_https(),
    ]);
    session_name('tss_admin');
    session_start();
}
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function csrf_check(): bool
{
    $t = $_POST['csrf'] ?? ($_SERVER['HTTP_X_CSRF'] ?? '');
    return is_string($t) && !empty($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $t);
}
function require_csrf(): void
{
    if (!csrf_check()) { http_response_code(403); echo json_encode(['error' => 'forbidden']); exit; }
}
function current_user(): ?array
{
    if (empty($_SESSION['uid'])) return null;
    if (!empty($_SESSION['last_act']) && time() - $_SESSION['last_act'] > 7200) {
        session_unset(); session_destroy(); return null;
    }
    $_SESSION['last_act'] = time();
    $st = db()->prepare('SELECT id, username, password_hash FROM users WHERE id = ?');
    $st->execute([$_SESSION['uid']]);
    $row = $st->fetch();
    // password changed elsewhere (or pre-fingerprint session) -> log out
    if (!$row || empty($_SESSION['pwfp']) || !is_string($_SESSION['pwfp'])
        || !hash_equals(hash('sha256', (string)$row['password_hash']), $_SESSION['pwfp'])) {
        session_unset(); session_destroy(); return null;
    }
    return ['id' => $row['id'], 'username' => $row['username']];
}
function require_login(): array
{
    $u = current_user();
    if (!$u) { header('Location: /admin/?login=1'); exit; }
    return $u;
}
