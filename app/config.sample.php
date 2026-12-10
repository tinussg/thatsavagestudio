<?php
// Copy to config.php and fill in. Do NOT commit config.php.
return [
    // Local dev (SQLite):
    'db_dsn'  => 'sqlite:' . __DIR__ . '/data/site.sqlite',
    'db_user' => null,
    'db_pass' => null,
    // Production (MySQL via cPanel):
    // 'db_dsn'  => 'mysql:host=localhost;dbname=YOURDB;charset=utf8mb4',
    // 'db_user' => 'db_user',
    // 'db_pass' => 'db_pass',
    // Required once by /admin/install.php so nobody else can claim the site first.
    'install_token' => 'CHANGE-ME-to-a-long-random-string',
    'site_url' => 'http://localhost:8080',
];
