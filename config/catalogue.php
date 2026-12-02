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

    /*
    |--------------------------------------------------------------------------
    | Excel imports
    |--------------------------------------------------------------------------
    |
    | Product spreadsheets are parsed into a brand → category → size → product
    | hierarchy. Category aliases merge spelling variants produced by the
    | supplier files, and the row limit protects the panel from huge uploads.
    |
    */
    'import' => [
        'max_rows' => 5000,
        'max_file_kilobytes' => 10240,

        /*
        | The longest matching prefix becomes the root category. Everything
        | after it (color, skin type, concentration, ...) stays in the product
        | name, so variants do not create a category of their own. Unknown
        | families fall back to the first word of the product name.
        */
        'category_prefixes' => [
            'رنگ ابرو' => 'رنگ ابرو',
            'رنگ مو' => 'رنگ مو',
            'رنگ' => 'رنگ مو',
            'پودر دکلره' => 'پودر دکلره',
            'پودردکلره' => 'پودر دکلره',
            'پودر' => 'پودر',
            'ماسک موی' => 'ماسک مو',
            'ماسک مو' => 'ماسک مو',
            'ماسک صورت' => 'ماسک صورت',
            'ماسک' => 'ماسک',
            'نرم کننده' => 'نرم کننده',
            'موس مو' => 'موس مو',
            'موس' => 'موس',
            'چسب مو' => 'چسب مو',
            'چسب' => 'چسب',
            'ژل شستشو' => 'ژل شستشو',
            'ژل کرم' => 'ژل کرم',
            'ژل ضد آفتاب' => 'ژل ضد آفتاب',
            'ژل' => 'ژل',
            'ضد تعریق' => 'ضد تعریق',
            'ضد آفتاب' => 'ضد آفتاب',
            'ضد چین و چروک' => 'ضد چین و چروک',
            'ضد شوره' => 'ضد شوره',
            'ضد ریزش' => 'ضد ریزش',
            'ضد جوش' => 'ضد جوش',
            'ضد لک' => 'ضد لک',
            'کرم پودر' => 'کرم پودر',
            'کرم ضد آفتاب' => 'کرم ضد آفتاب',
            'کرم دور چشم' => 'کرم دور چشم',
            'کرم اصلاح' => 'کرم اصلاح',
            'کرم' => 'کرم',
            'شامپو' => 'شامپو',
            'اکسیدان' => 'اکسیدان',
            'واریاسیون' => 'واریاسیون',
            'فوم' => 'فوم',
            'تونر' => 'تونر',
            'میسلار' => 'میسلار',
            'تستر' => 'تستر',
            'لوسیون' => 'لوسیون',
            'سرم' => 'سرم',
            'روغن' => 'روغن',
            'اسپری' => 'اسپری',
            'شیر پاک کن' => 'شیر پاک کن',
            'پاک کننده' => 'پاک کننده',
            'خط چشم' => 'خط چشم',
            'خط لب' => 'خط لب',
            'برق لب' => 'برق لب',
            'رژ لب' => 'رژ لب',
            'رژ گونه' => 'رژ گونه',
            'سایه چشم' => 'سایه چشم',
            'ادوپرفیوم' => 'ادو پرفیوم',
            'ادو پرفیوم' => 'ادو پرفیوم',
        ],

        'category_aliases' => [
            'رنگ' => 'رنگ مو',
            'وارسیون' => 'واریاسیون',
            'پودردکلره' => 'پودر دکلره',
            'ماسک موی' => 'ماسک مو',
            'شامپوضدزردی' => 'شامپو',
        ],
    ],

    'kavenegar' => [
        'key' => env('KAVENEGAR_API_KEY'),
        'sender' => env('KAVENEGAR_SENDER'),
    ],
];
