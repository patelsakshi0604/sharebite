<?php
/**
 * ShareBite configuration.
 *
 * By default the app uses SQLite (a single file in /data), so it runs with zero setup:
 *     php -S localhost:8000
 *
 * To use MySQL (e.g. XAMPP / MAMP), set DB_DRIVER to 'mysql' and fill in the MySQL settings,
 * then import database/schema.mysql.sql. You can also set these as environment variables.
 */
return [
    'app_name'  => 'ShareBite',
    'timezone'  => getenv('APP_TIMEZONE') ?: (ini_get('date.timezone') ?: 'UTC'),
    'db_driver' => getenv('DB_DRIVER') ?: 'sqlite',            // 'sqlite' or 'mysql'
    'sqlite_path' => __DIR__ . '/../data/sharebite.sqlite',
    'mysql' => [
        'host'     => getenv('DB_HOST') ?: '127.0.0.1',
        'port'     => getenv('DB_PORT') ?: '3306',
        'database' => getenv('DB_NAME') ?: 'sharebite',
        'username' => getenv('DB_USER') ?: 'root',
        'password' => getenv('DB_PASS') ?: '',
    ],
];
