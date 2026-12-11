<?php
// One-time installer: creates schema, seeds content, creates first admin.
// 404s permanently once a user exists.
require dirname(__DIR__) . '/app/lib.php';
require APP_DIR . '/installer.php';
send_security_headers(true);
start_session();

$done = false; $err = '';
try {
    $p = db();
    try { $hasUsers = (int)$p->query('SELECT COUNT(*) FROM users')->fetchColumn() > 0; }
    catch (Throwable $ex) { $hasUsers = false; } // no tables yet
    if ($hasUsers) { http_response_code(404); echo 'Not Found'; exit; }
    install_schema($p);
} catch (Throwable $ex) {
    error_log('install.php DB error: ' . $ex->getMessage() . ' at ' . $ex->getFile() . ':' . $ex->getLine());
    $err = 'Database error — check app/config.php and the server error log.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$err) {
    $user = trim($_POST['username'] ?? '');
    $pass = $_POST['password'] ?? '';
    $tok = (string)cfg('install_token');
    if ($tok === '' || str_starts_with($tok, 'CHANGE-ME') || !hash_equals($tok, (string)($_POST['install_token'] ?? ''))) {
        $err = 'Invalid install token (set install_token in app/config.php).';
    } elseif ($user === '' || strlen($pass) < 10) {
        $err = 'Username required; password must be at least 10 characters.';
    } else {
        $p->beginTransaction();
        try {
            $seeded = site_is_seeded($p); // auto-install may have seeded already
            create_admin($p, $user, $pass);
            if (!$seeded) seed_site($p);
            $p->commit();
            $done = true;
        } catch (Throwable $ex) {
            $p->rollBack();
            error_log('install.php install failed: ' . $ex->getMessage() . ' at ' . $ex->getFile() . ':' . $ex->getLine());
            $err = 'Install failed — see server error log.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="robots" content="noindex,nofollow">
<title>Install — That Savage Studio</title>
<link href="https://fonts.googleapis.com/css2?family=Anton&family=Space+Grotesk:wght@300;400;500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/admin/admin.css">
</head><body class="admin login-page">
<main class="login-card">
  <h1 class="adm-title">Install</h1>
  <?php if ($done): ?>
    <p>Done. First admin created and site seeded.</p>
    <p><a class="btn-pill" href="/admin/">Go to admin →</a> <a class="btn-line" href="/index.php">View site ↗</a></p>
  <?php else: ?>
    <?php if ($err): ?><p class="err"><?= e($err) ?></p><?php endif; ?>
    <form method="post">
      <label>Install token (from app/config.php) <input name="install_token" type="password" required autocomplete="off"></label>
      <label>Username <input name="username" required autocomplete="username"></label>
      <label>Password (min 10) <input name="password" type="password" required minlength="10" autocomplete="new-password"></label>
      <button class="btn-pill" type="submit">Install</button>
    </form>
  <?php endif; ?>
</main>
</body></html>
