<?php
// Container-start installer: schema, seed content, first admin from env. CLI only; never prints secrets.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$web = getenv('WEB_ROOT') ?: '/var/www/html';
try {
    require $web . '/app/lib.php';
    require $web . '/app/installer.php';
    $p = db();
    install_schema($p);
    echo "auto-install: schema ok\n";
    if (!site_is_seeded($p)) {
        $p->beginTransaction();
        try { seed_site($p); $p->commit(); }
        catch (Throwable $ex) { $p->rollBack(); throw $ex; }
        echo "auto-install: seeded site\n";
    }
    if ((int)$p->query('SELECT COUNT(*) FROM users')->fetchColumn() === 0) {
        $user = trim((string)getenv('ADMIN_USER'));
        $pass = (string)getenv('ADMIN_PASSWORD');
        if ($user !== '' && $pass !== '') {
            create_admin($p, $user, $pass);
            echo "auto-install: created admin user $user\n";
        } else {
            echo "auto-install: admin env not set; /admin/install.php stays available\n";
        }
    }
} catch (Throwable $ex) {
    fwrite(STDERR, 'auto-install: failed: ' . $ex->getMessage() . "\n");
    exit(1);
}
