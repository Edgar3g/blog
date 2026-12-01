<?php

declare(strict_types=1);

use App\Core\Config;

return [
    'name' => 'Nosso Blog',
    'env' => Config::env('APP_ENV', 'production'),
    'debug' => Config::envBool('APP_DEBUG', false),
    'default_locale' => Config::env('APP_LOCALE', 'en'),
    'supported_locales' => ['en', 'pt-AO', 'fr'],
    'timezone' => 'UTC',
    'paths' => [
        'root' => dirname(__DIR__),
        'src' => dirname(__DIR__) . '/src',
        'templates' => dirname(__DIR__) . '/templates',
        'lang' => dirname(__DIR__) . '/resources/lang',
        'migrations' => dirname(__DIR__) . '/database/migrations',
        'seeds' => dirname(__DIR__) . '/database/seeds',
        'uploads' => dirname(__DIR__) . '/public/uploads',
    ],
    'session' => [
        'name' => 'nosso_blog_session',
        'lifetime' => 7200,
        'samesite' => 'Lax',
    ],
];
