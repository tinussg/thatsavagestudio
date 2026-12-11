<?php
// Install helpers shared by admin/install.php and docker/auto-install.php.
// Requires app/lib.php to be loaded first.
declare(strict_types=1);

function install_schema(PDO $p): void
{
    $file = $p->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite'
        ? APP_DIR . '/schema.sqlite.sql' : APP_DIR . '/schema.mysql.sql';
    foreach (array_filter(array_map('trim', explode(';', file_get_contents($file)))) as $stmt) {
        $p->exec($stmt);
    }
}

function site_is_seeded(PDO $p): bool
{
    foreach (['images', 'settings'] as $t) {
        try { if ((int)$p->query("SELECT COUNT(*) FROM $t")->fetchColumn() > 0) return true; }
        catch (Throwable $ex) { /* table missing */ }
    }
    return false;
}

// Seeds images (copies static derivatives into UPLOAD_DIR), placements and settings.
// Caller owns the transaction.
function seed_site(PDO $p): void
{
    $manifestRaw = file_get_contents(ROOT_DIR . '/assets/img/work/manifest.js');
    $json = substr($manifestRaw, strpos($manifestRaw, '['));
    $json = rtrim($json, "; \n\r\t");
    $entries = json_decode($json, true) ?: [];
    if (!is_dir(UPLOAD_DIR)) mkdir(UPLOAD_DIR, 0755, true);
    $ins = $p->prepare('INSERT INTO images (file_key, w, h, color, alt, tags, in_portfolio, portfolio_order) VALUES (?,?,?,?,?, ?,1,?)');
    $keyOf = []; // NN -> image id
    $ord = 0;
    foreach ($entries as $en) {
        $nn  = $en['id'];
        $key = 'seed-' . $nn;
        foreach (['800.webp', '1600.webp', '1600.jpg'] as $suf) {
            $srcFile = ROOT_DIR . '/assets/img/work/' . $nn . '-' . $suf;
            if (is_file($srcFile)) copy($srcFile, UPLOAD_DIR . '/' . $key . '-' . $suf);
        }
        $ins->execute([$key, $en['w'], $en['h'], $en['color'], '', implode(',', $en['tags'] ?? []), ++$ord]);
        $keyOf[$nn] = (int)$p->lastInsertId();
    }
    $seed = require APP_DIR . '/seed.php';
    $pl = $p->prepare('INSERT INTO placements (image_id, slot, sort) VALUES (?,?,?)');
    foreach ($seed['placements'] as $slot => $nnList) {
        $s = 0;
        foreach ($nnList as $nn) if (isset($keyOf[$nn])) $pl->execute([$keyOf[$nn], $slot, ++$s]);
    }
    $sv = $p->prepare('INSERT INTO settings (`key`, value) VALUES (?,?)');
    foreach ($seed['settings'] as $k => $v) $sv->execute([$k, $v]);
}

function create_admin(PDO $p, string $user, string $pass): void
{
    $user = trim($user);
    if ($user === '' || strlen($pass) < 10) {
        throw new InvalidArgumentException('Username required; password must be at least 10 characters.');
    }
    $p->prepare('INSERT INTO users (username, password_hash) VALUES (?, ?)')
      ->execute([$user, password_hash($pass, PASSWORD_DEFAULT)]);
}
