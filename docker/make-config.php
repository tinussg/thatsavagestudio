<?php
// Writes app/config.php from environment variables. CLI only; never prints secrets.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$env = static function (string $k): ?string {
    $v = getenv($k);
    return ($v === false || $v === '') ? null : $v;
};

$dataDir = $env('DATA_DIR') ?? '/var/data';
$port    = $env('PORT') ?? '10000';

$config = [
    'db_dsn'        => $env('DB_DSN') ?? 'sqlite:' . $dataDir . '/db/site.sqlite',
    'db_user'       => $env('DB_USER'),
    'db_pass'       => $env('DB_PASS'),
    'install_token' => $env('INSTALL_TOKEN') ?? '',
    'site_url'      => $env('SITE_URL') ?? $env('RENDER_EXTERNAL_URL') ?? 'http://localhost:' . $port,
];

if ($config['install_token'] === '') {
    fwrite(STDERR, "make-config: WARNING INSTALL_TOKEN is empty; /admin/install.php will refuse to run.\n");
}

$out = "<?php\n// Generated at container start by make-config.php. Do not edit.\nreturn " . var_export($config, true) . ";\n";
if (file_put_contents('/var/www/html/app/config.php', $out) === false) {
    fwrite(STDERR, "make-config: failed to write app/config.php\n");
    exit(1);
}
fwrite(STDOUT, "make-config: wrote app/config.php\n");
