<?php
// JSON API for the admin portal. All actions require auth + CSRF (POST only).
declare(strict_types=1);
require dirname(__DIR__) . '/app/lib.php';
send_security_headers(true);
start_session();
header('Content-Type: application/json');

$u = current_user();
if (!$u) { http_response_code(401); echo json_encode(['error' => 'auth']); exit; }
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit; }
if (!csrf_check()) { http_response_code(403); echo json_encode(['error' => 'forbidden']); exit; }

$action = $_GET['action'] ?? '';
$p = db();

function ok(array $d = []): void { echo json_encode(['ok' => true] + $d); exit; }
function fail(string $m, int $code = 400): void { http_response_code($code); echo json_encode(['error' => $m]); exit; }
function body(): array { static $b = null; if ($b === null) $b = json_decode(file_get_contents('php://input'), true) ?: []; return $b; }
function jstr(array $b, string $k, int $max = 2000): string { return substr(trim((string)($b[$k] ?? '')), 0, $max); }

/* ---- image processing ---- */
function process_upload(string $tmp, string $origName): array
{
    if (!is_uploaded_file($tmp) && !is_file($tmp)) fail('no file');
    if (filesize($tmp) > 12 * 1024 * 1024) fail('file too large (max 12MB)');

    $fi = new finfo(FILEINFO_MIME_TYPE);
    $mime = $fi->file($tmp);
    $info = @getimagesize($tmp);
    if (!$info) fail('not an image');
    $allowed = ['image/jpeg' => 'jpeg', 'image/png' => 'png', 'image/webp' => 'webp'];
    if (!isset($allowed[$mime])) fail('only jpeg, png or webp');
    if ($info[0] * $info[1] > 40000000) fail('image too large (max 40 megapixels)');
    @ini_set('memory_limit', '256M');

    switch ($allowed[$mime]) {
        case 'jpeg': $src = @imagecreatefromjpeg($tmp); break;
        case 'png':  $src = @imagecreatefrompng($tmp);  break;
        case 'webp': $src = @imagecreatefromwebp($tmp); break;
    }
    if (!$src) fail('could not decode image');

    // EXIF orientation fix when available
    if ($mime === 'image/jpeg' && function_exists('exif_read_data')) {
        $ex = @exif_read_data($tmp);
        $o = $ex['Orientation'] ?? 1;
        if ($o === 3) $src = imagerotate($src, 180, 0);
        elseif ($o === 6) $src = imagerotate($src, -90, 0);
        elseif ($o === 8) $src = imagerotate($src, 90, 0);
    }

    $w = imagesx($src); $h = imagesy($src);
    $key = bin2hex(random_bytes(8));
    if (!is_dir(UPLOAD_DIR)) mkdir(UPLOAD_DIR, 0755, true);

    // derivatives (never upscale)
    $mk = function (int $targetW) use ($src, $w, $h) {
        if ($w <= $targetW) { $d = imagecreatetruecolor($w, $h); imagecopy($d, $src, 0, 0, 0, 0, $w, $h); return $d; }
        $nh = (int)round($h * $targetW / $w);
        $d = imagescale($src, $targetW, $nh);
        return $d;
    };
    foreach ([800, 1600] as $tw) {
        $d = $mk($tw);
        imagewebp($d, UPLOAD_DIR . "/$key-$tw.webp", 82);
    }
    $d = $mk(1600);
    imagejpeg($d, UPLOAD_DIR . "/$key-1600.jpg", 85);

    // dominant color: shrink to 1px
    $px = imagescale($src, 1, 1);
    $rgb = imagecolorat($px, 0, 0);
    $color = sprintf('#%02x%02x%02x', ($rgb >> 16) & 255, ($rgb >> 8) & 255, $rgb & 255);


    $st = db()->prepare('SELECT COALESCE(MAX(portfolio_order),0)+1 FROM images');
    $st->execute();
    $ord = (int)$st->fetchColumn();
    $st = db()->prepare('INSERT INTO images (file_key, w, h, color, alt, tags, in_portfolio, portfolio_order) VALUES (?,?,?,?,?,?,1,?)');
    $st->execute([$key, $w, $h, $color, '', '', $ord]);

    $id = (int)db()->lastInsertId();
    $img = db()->query("SELECT * FROM images WHERE id = $id")->fetch();
    return ['image' => manifest_entry($img) + ['id_db' => $id, 'slots' => []]];
}

try {
    switch ($action) {

        case 'upload':
            if (empty($_FILES['file'])) fail('no file');
            ok(process_upload($_FILES['file']['tmp_name'], $_FILES['file']['name']));
            break;

        case 'update_image': {
            $b = body();
            $id = (int)($b['id'] ?? 0);
            $img = $p->prepare('SELECT * FROM images WHERE id = ?'); $img->execute([$id]);
            $img = $img->fetch();
            if (!$img) fail('not found', 404);

            $tags = array_values(array_intersect(array_keys(tag_labels()), (array)($b['tags'] ?? [])));
            $alt = jstr($b, 'alt', 255);
            $p->prepare('UPDATE images SET tags = ?, alt = ?, in_portfolio = ? WHERE id = ?')
              ->execute([implode(',', $tags), $alt, !empty($b['in_portfolio']) ? 1 : 0, $id]);

            foreach (['hero', 'slider', 'teaser', 'artist'] as $slot) {
                if (array_key_exists($slot, (array)($b['slots'] ?? []))) {
                    set_slot($id, $slot, !empty($b['slots'][$slot]));
                }
            }
            $img = $p->prepare('SELECT * FROM images WHERE id = ?'); $img->execute([$id]); $img = $img->fetch();
            ok(['image' => manifest_entry($img) + ['id_db' => $id, 'slots' => image_slots($id)]]);
        }

        case 'delete_image': {
            $b = body();
            $id = (int)($b['id'] ?? 0);
            $img = $p->prepare('SELECT file_key FROM images WHERE id = ?'); $img->execute([$id]);
            $key = $img->fetchColumn();
            if (!$key) fail('not found', 404);
            $p->prepare('DELETE FROM placements WHERE image_id = ?')->execute([$id]);
            $p->prepare('DELETE FROM images WHERE id = ?')->execute([$id]);
            foreach (glob(UPLOAD_DIR . '/' . $key . '-*') as $f) unlink($f);
            ok();
        }

        case 'reorder': {
            // {slot: 'hero'|'slider'|'teaser'|'portfolio', order: [image_id,...]}
            $b = body();
            $slot = (string)($b['slot'] ?? '');
            $order = array_map('intval', (array)($b['order'] ?? []));
            if ($slot === 'portfolio') {
                $st = $p->prepare('UPDATE images SET portfolio_order = ? WHERE id = ?');
                foreach ($order as $i => $id) $st->execute([$i + 1, $id]);
            } elseif (in_array($slot, ['hero', 'slider', 'teaser'], true)) {
                $p->prepare('DELETE FROM placements WHERE slot = ?')->execute([$slot]);
                $st = $p->prepare('INSERT INTO placements (image_id, slot, sort) VALUES (?,?,?)');
                foreach ($order as $i => $id) $st->execute([$id, $slot, $i + 1]);
            } else fail('bad slot');
            ok();
        }

        case 'slot_add': {
            $b = body();
            $id = (int)($b['id'] ?? 0); $slot = (string)($b['slot'] ?? '');
            if (!in_array($slot, ['hero', 'slider', 'teaser', 'artist'], true)) fail('bad slot');
            set_slot($id, $slot, true);
            ok();
        }
        case 'slot_remove': {
            $b = body();
            set_slot((int)($b['id'] ?? 0), (string)($b['slot'] ?? ''), false);
            ok();
        }

        case 'save_settings': {
            $b = body();
            $scalarKeys = ['hero_tagline', 'artist_name', 'artist_quote', 'artist_bio',
                           'contact_email', 'instagram_url', 'address', 'hours', 'phone',
                           'meta_description', 'marquee_words'];
            if (isset($b['instagram_url']) && jstr($b, 'instagram_url') !== '' && !preg_match('#^https?://#i', jstr($b, 'instagram_url'))) fail('Instagram URL must start with https://');
            if (isset($b['contact_email']) && jstr($b, 'contact_email') !== '' && !filter_var(jstr($b, 'contact_email'), FILTER_VALIDATE_EMAIL)) fail('Invalid contact email');
            foreach ($scalarKeys as $k) if (isset($b[$k])) set_setting($k, jstr($b, $k, 4000));
            foreach (content_list_fields() as $k => $def) {
                if (!array_key_exists($k, $b)) continue;
                if (!is_array($b[$k])) fail('bad list');
                if (count($b[$k]) > 100) fail('too many rows (max 100)');
                $clean = [];
                foreach ($b[$k] as $r) {
                    if (!is_array($r)) fail('bad list');
                    $row = [];
                    foreach (array_keys($def['fields']) as $f) {
                        $v = $r[$f] ?? '';
                        $row[$f] = is_scalar($v) ? substr(trim((string)$v), 0, 4000) : '';
                    }
                    if ($k === 'reviews') $row['stars'] = (string)max(1, min(5, (int)$row['stars']));
                    $clean[] = $row;
                }
                set_setting($k, json_encode($clean, JSON_UNESCAPED_UNICODE));
            }
            ok();
        }

        case 'add_user': {
            $b = body();
            $name = jstr($b, 'username', 64); $pass = (string)($b['password'] ?? '');
            if ($name === '' || strlen($pass) < 10) fail('username required, password min 10 chars');
            $chk = $p->prepare('SELECT 1 FROM users WHERE username = ?'); $chk->execute([$name]);
            if ($chk->fetchColumn()) fail('username taken');
            $p->prepare('INSERT INTO users (username, password_hash) VALUES (?,?)')
              ->execute([$name, password_hash($pass, PASSWORD_DEFAULT)]);
            ok();
        }

        case 'delete_user': {
            $b = body();
            $id = (int)($b['id'] ?? 0);
            if ($id === (int)$u['id']) fail('cannot delete yourself');
            $n = (int)$p->query('SELECT COUNT(*) FROM users')->fetchColumn();
            if ($n <= 1) fail('cannot delete the last user');
            $p->prepare('DELETE FROM users WHERE id = ?')->execute([$id]);
            ok();
        }

        case 'change_password': {
            $b = body();
            $cur = (string)($b['current'] ?? ''); $new = (string)($b['password'] ?? '');
            $st = $p->prepare('SELECT password_hash FROM users WHERE id = ?'); $st->execute([$u['id']]);
            if (!password_verify($cur, (string)$st->fetchColumn())) fail('current password wrong');
            if (strlen($new) < 10) fail('new password min 10 chars');
            $nh = password_hash($new, PASSWORD_DEFAULT);
            $p->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([$nh, $u['id']]);
            $_SESSION['pwfp'] = hash('sha256', $nh); // keep this session; others are invalidated
            ok();
        }

        default: fail('unknown action', 404);
    }
} catch (Throwable $ex) {
    error_log('admin/api.php [' . $action . ']: ' . $ex->getMessage() . ' at ' . $ex->getFile() . ':' . $ex->getLine());
    fail('server error', 500);
}
