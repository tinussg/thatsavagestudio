<?php
// Dev-only router for `php -S localhost:8080 router.php`.
// Mimics .htaccess: blocks /app/*, denies scripts under uploads/, redirects old .html.
$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$uri = rawurldecode((string)$uri);
if (preg_match('#(^|/)\.(?!well-known(/|$))#', $uri)
    || preg_match('#^/scripts(/|$)#', $uri)
    || $uri === '/README.md' || $uri === '/router.php'
    || preg_match('#\.(sql|md|sh|py)$#i', $uri)) { http_response_code(404); echo 'Not Found'; return true; }
if (preg_match('#^/app(/|$)#', $uri)) { http_response_code(404); echo 'Not Found'; return true; }
if (preg_match('#^/uploads/.*\.(php\d?|phtml|phar|pl|cgi|sh)$#i', $uri)) { http_response_code(403); echo 'Forbidden'; return true; }
if ($uri === '/index.html') { header('Location: /index.php', true, 301); return true; }
if ($uri === '/work.html') { header('Location: /work.php', true, 301); return true; }
$path = __DIR__ . $uri;
if (is_file($path)) {
    if (substr($path, -4) === '.php') return false; // let server execute
    return false; // static
}
if (is_file($path . '.php')) return false;
// route /admin and /admin/ to admin index
if ($uri === '/admin' || $uri === '/admin/') { require __DIR__ . '/admin/index.php'; return true; }
return false;
