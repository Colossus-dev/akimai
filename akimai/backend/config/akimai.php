<?php

return [
    'ml' => [
        'url' => env('ML_SERVICE_URL', 'http://ml:8000'),
        'token' => env('ML_INTERNAL_TOKEN', ''),
        'timeout' => (int) env('ML_TIMEOUT', 20),
        'ocr_timeout' => (int) env('ML_OCR_TIMEOUT', 180),
    ],

    'token_ttl_minutes' => (int) env('SANCTUM_TOKEN_TTL_MINUTES', 480),
    'idle_timeout_minutes' => (int) env('IDLE_TIMEOUT_MINUTES', 30),
    'login' => ['max_attempts' => 5, 'lock_minutes' => 15],

    'clamav' => [
        'enabled' => (bool) env('CLAMAV_ENABLED', false),
        'host' => env('CLAMAV_HOST', 'clamav'),
        'port' => (int) env('CLAMAV_PORT', 3310),
    ],

    'uploads' => [
        'max_kb' => 25600,
        'mimes' => ['pdf', 'docx', 'xlsx', 'png', 'jpg', 'jpeg', 'tif', 'tiff', 'webp'],
    ],

    // Максимум символов OCR-текста, сохраняемых в БД (защита tsvector от переполнения)
    'ocr_text_limit' => 400000,

    'demo_documents' => (int) env('SEED_DEMO_DOCS', 600),
    'demo_password' => env('DEMO_PASSWORD', 'Akimai#2026'),
];
