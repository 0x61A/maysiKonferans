<?php

/**
 * Veritabanı yapılandırması.
 *
 * Varsayılan sürücü "sqlite" olup ek kurulum gerektirmez.
 * XAMPP / Laragon veya sunucuda .env içine DB_CONNECTION=mysql yazılması yeterlidir.
 */

declare(strict_types=1);

return [
    'default' => env('DB_CONNECTION', 'sqlite'),

    'connections' => [
        'sqlite' => [
            'driver' => 'sqlite',
            'database' => env('DB_SQLITE_PATH', 'storage/database.sqlite'),
        ],
        'mysql' => [
            'driver' => 'mysql',
            'host' => env('DB_HOST', '127.0.0.1'),
            'port' => env_int('DB_PORT', 3306),
            'database' => env('DB_DATABASE', 'maysi_konferans'),
            'username' => env('DB_USERNAME', 'root'),
            'password' => (string) env('DB_PASSWORD', ''),
            'charset' => 'utf8mb4',
        ],
    ],
];
