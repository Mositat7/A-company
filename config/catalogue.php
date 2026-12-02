<?php

declare(strict_types=1);

return [
    /*
    |--------------------------------------------------------------------------
    | Admin password
    |--------------------------------------------------------------------------
    |
    | The administration panel uses one shared password, stored as a PHP
    | password hash. Keep the original hash so existing installations keep
    | working after the Laravel migration.
    |
    */
    'admin_password_hash' => env(
        'ADMIN_PASSWORD_HASH',
        '$argon2id$v=19$m=65536,t=4,p=1$VFVCNVJ1LldhNTZSUnhrZQ$qy81cuw4+fp9w5P5PYN7DBhxaPp4CQwXnveKYTlS9bs'
    ),

    /*
    |--------------------------------------------------------------------------
    | Public catalogue URL
    |--------------------------------------------------------------------------
    |
    | The canonical public base URL used when building SMS links. When it is
    | empty, SMS sending stays disabled and the admin panel uses generated
    | application routes instead.
    |
    */
    'public_url' => env('CATALOGUE_PUBLIC_URL'),

    'feed_cache_seconds' => 60,

    /*
    |--------------------------------------------------------------------------
    | Cache lifetimes
    |--------------------------------------------------------------------------
    |
    | The catalogue tables and the SEO settings are read on every page view.
    | They are cached for these many seconds and flushed automatically after
    | every change made in the admin panel.
    |
    */
    'state_cache_seconds' => 300,

    'settings_cache_seconds' => 300,

    'home_cache_seconds' => 60,

    'kavenegar' => [
        'key' => env('KAVENEGAR_API_KEY'),
        'sender' => env('KAVENEGAR_SENDER'),
    ],
];
