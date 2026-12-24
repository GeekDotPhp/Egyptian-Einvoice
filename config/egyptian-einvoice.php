<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| إعدادات الفاتورة الإلكترونية المصرية
|--------------------------------------------------------------------------
|
| كل حاجة بتتقرأ من .env. مفيش أي سر مكتوب هنا، فالملف يترفع على git عادي.
|
| سيب identity_url و api_url فاضيين إلا لو بتعمل testing محلي، المكتبة بتاخد
| الروابط الرسمية من البيئة (preprod / production).
|
*/

return [

    'environment' => env('ETA_ENVIRONMENT', 'preprod'),

    // من بوابة التسجيل: profile.eta.gov.eg
    'client_id' => env('ETA_CLIENT_ID'),
    'client_secret' => env('ETA_CLIENT_SECRET'),

    'scope' => env('ETA_SCOPE', 'InvoicingAPI'),

    'identity_url' => env('ETA_IDENTITY_URL'),
    'api_url' => env('ETA_API_URL'),

    // بالثواني
    'timeout' => (int) env('ETA_TIMEOUT', 30),
    'connect_timeout' => (int) env('ETA_CONNECT_TIMEOUT', 10),

    /*
     * إعادة المحاولة: التأخير بيبدأ من delay_ms ويتضرب في multiplier مع كل
     * محاولة. الـ statuses دي هي الحالات اللي فعلاً بتستاهل نحاول تاني؛
     * 400 و 422 مش هيبقوا أحسن في المحاولة التانية.
     */
    'retry' => [
        'times' => (int) env('ETA_RETRY_TIMES', 3),
        'delay_ms' => (int) env('ETA_RETRY_DELAY_MS', 200),
        'multiplier' => (float) env('ETA_RETRY_MULTIPLIER', 2.0),
        'statuses' => [429, 500, 502, 503, 504],
    ],

    // التوكن في الكاش، وبنعرضه للتجديد قبل ما يخلص بـ safety_margin ثانية
    'cache' => [
        'store' => env('ETA_CACHE_STORE'),
        'prefix' => env('ETA_CACHE_PREFIX', 'egyptian-einvoice'),
        'safety_margin' => (int) env('ETA_TOKEN_SAFETY_MARGIN', 60),
    ],

    // اللوج بيتشال منه الأسرار لوحده، شوف Support\Redactor
    'logging' => [
        'enabled' => (bool) env('ETA_LOG_ENABLED', false),
        'channel' => env('ETA_LOG_CHANNEL'),
        'level' => env('ETA_LOG_LEVEL', 'info'),
        // الردود الطويلة بتتقص عشان اللوج ميتقلش
        'max_body_length' => (int) env('ETA_LOG_MAX_BODY', 2000),
    ],

    // الافتراضي بيرمي استثناء مفهوم لو حاولت توقّع. شوف README قسم التوقيع.
    'signer' => env('ETA_SIGNER', QemaIt\EgyptianEInvoice\Signing\NullSigner::class),

    // راوت PUT /ping اللي المصلحة بتنده عليه وقت التسجيل، مقفول افتراضيًا
    'routes' => [
        'ping' => [
            'enabled' => (bool) env('ETA_PING_ROUTE_ENABLED', false),
            'path' => env('ETA_PING_ROUTE_PATH', 'eta/ping'),
            'middleware' => [],
        ],
    ],

];
