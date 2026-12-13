<?php

declare(strict_types=1);

/**
 * Router for PHP's built-in development server:
 *
 *   php -S 127.0.0.1:8090 router.php
 *
 * It blocks direct access to application internals (the same paths the
 * production .htaccess protects) and falls back to the static file or a
 * clean 404 page.
 */

$uri = (string) ($_SERVER['REQUEST_URI'] ?? '/');
$path = parse_url($uri, PHP_URL_PATH);
$path = is_string($path) ? rawurldecode($path) : '/';
$path = '/' . ltrim(str_replace('\\', '/', $path), '/');

if (str_contains($path, '..') || str_contains($path, "\0")) {
    http_response_code(400);
    exit('Bad request');
}

if (preg_match('#^/(app|config|database|lib|scripts|storage|tests|views|\.git)(/|$)#i', $path)
    || in_array($path, ['/README.md', '/router.php', '/composer.json', '/composer.lock'], true)
    || preg_match('/\.(sql|ini|md|log|sh)$/i', $path)
    || (basename($path) !== '' && str_starts_with(basename($path), '.'))) {
    http_response_code(404);
    header('Content-Type: text/html; charset=utf-8');
    echo '<!doctype html><html lang="en"><meta charset="utf-8"><title>Not found · ASM</title>'
        . '<style>body{font-family:system-ui,sans-serif;background:#f4f6f8;color:#0f172a;display:grid;place-items:center;min-height:100vh;margin:0}'
        . 'main{text-align:center;background:#fff;border:1px solid #e5eaf0;border-radius:18px;padding:40px 48px;box-shadow:0 18px 50px #0f172a14}'
        . 'p{color:#64748b}a{color:#0d9488;font-weight:600}</style><main><p>404</p><h1>Page not found</h1>'
        . '<p>The page you requested does not exist.</p><p><a href="/">Back to ASM</a></p></main></html>';
    return true;
}

if ($path === '/' || $path === '') {
    require __DIR__ . '/index.php';
    return true;
}

$file = __DIR__ . $path;
if (is_file($file)) {
    return false;
}

http_response_code(404);
header('Content-Type: text/html; charset=utf-8');
echo '<!doctype html><html lang="en"><meta charset="utf-8"><title>Not found · ASM</title>'
    . '<style>body{font-family:system-ui,sans-serif;background:#f4f6f8;color:#0f172a;display:grid;place-items:center;min-height:100vh;margin:0}'
    . 'main{text-align:center;background:#fff;border:1px solid #e5eaf0;border-radius:18px;padding:40px 48px;box-shadow:0 18px 50px #0f172a14}'
    . 'p{color:#64748b}a{color:#0d9488;font-weight:600}</style><main><p>404</p><h1>Page not found</h1>'
    . '<p>The page you requested does not exist.</p><p><a href="/">Back to ASM</a></p></main></html>';
return true;
