<?php
/**
 * Router for PHP's built-in server:   php -S localhost:8000 router.php
 * Blocks direct access to private folders (database file, config, SQL) and serves everything else normally.
 * (On Apache / XAMPP the .htaccess files in those folders do the same job.)
 */
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if (preg_match('#^/(data|includes|database)(/|$)#', $path) || str_starts_with(basename($path), '.')) {
    http_response_code(403);
    echo 'Forbidden';
    return true;
}
if ($path === '/') {
    require __DIR__ . '/index.php';
    return true;
}
return false;
