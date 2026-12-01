<?php

declare(strict_types=1);

use App\Core\Config;

return [
    'driver' => 'pgsql',
    'host' => Config::env('DB_HOST', 'db'),
    'port' => Config::envInt('DB_PORT', 5432),
    'database' => Config::env('DB_DATABASE', 'nosso_blog'),
    'username' => Config::env('DB_USERNAME', 'nosso_blog'),
    'password' => Config::env('DB_PASSWORD', 'nosso_blog_secret'),
    'charset' => 'utf8',
];
