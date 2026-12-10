<?php
// Render health check: no DB, no session. Exempted from the HTTPS redirect in .htaccess.
header('Content-Type: text/plain; charset=utf-8');
header('Cache-Control: no-store');
echo 'ok';
