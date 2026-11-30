<?php
// Router for the optional PHP development server; Apache uses .htaccess.
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if (in_array($path, ['/css/app.css', '/js/app.js', '/favicon.svg'], true)) {
    return false;
}
require __DIR__ . '/index.php';
