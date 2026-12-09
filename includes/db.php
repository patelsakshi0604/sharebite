<?php
/** Returns a shared PDO connection. Every query in the app uses prepared statements. */
function db(): PDO
{
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }

    $config = require __DIR__ . '/config.php';
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    try {
        if ($config['db_driver'] === 'mysql') {
            $m = $config['mysql'];
            $dsn = "mysql:host={$m['host']};port={$m['port']};dbname={$m['database']};charset=utf8mb4";
            $pdo = new PDO($dsn, $m['username'], $m['password'], $options);
        } else {
            $path = $config['sqlite_path'];
            $isNew = !file_exists($path);
            if (!is_dir(dirname($path))) {
                mkdir(dirname($path), 0775, true);
            }
            $pdo = new PDO('sqlite:' . $path, null, null, $options);
            $pdo->exec('PRAGMA foreign_keys = ON');
            if ($isNew) {
                $pdo->exec(file_get_contents(__DIR__ . '/../database/schema.sqlite.sql'));
                require_once __DIR__ . '/../database/seed.php';
                seed_demo_data($pdo);
            }
        }
    } catch (PDOException $e) {
        http_response_code(500);
        error_log('ShareBite DB error: ' . $e->getMessage());
        exit('<h1>Database connection failed</h1><p>Check the settings in <code>includes/config.php</code>.</p>');
    }

    return $pdo;
}
