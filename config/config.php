<?php
// Configuration lives here; override with environment variables in production.
return [
    'db' => [
        'host'    => getenv('DB_HOST') ?: '127.0.0.1',
        'name'    => getenv('DB_NAME') ?: 'bookstore',
        'user'    => getenv('DB_USER') ?: 'root',
        'pass'    => getenv('DB_PASS') !== false ? getenv('DB_PASS') : '',
        'charset' => 'utf8mb4',
    ],
    'app' => [
        // Never enable in production: it shows details instead of a generic message.
        'debug'    => getenv('APP_DEBUG') === '1',
        'log_file' => __DIR__ . '/../storage/app.log',
    ],
];
