<?php

use Illuminate\Support\Str;

return [
    'name' => env('HORIZON_NAME', 'akimai'),
    'domain' => env('HORIZON_DOMAIN'),
    'path' => env('HORIZON_PATH', 'horizon'),
    'use' => 'default',
    'prefix' => env('HORIZON_PREFIX', Str::slug(env('APP_NAME', 'laravel'), '_').'_horizon:'),
    'middleware' => ['web'],

    'waits' => ['redis:default' => 60, 'redis:ocr' => 300],

    'trim' => ['recent' => 60, 'pending' => 60, 'completed' => 60, 'recent_failed' => 10080, 'failed' => 10080, 'monitored' => 10080],
    'silenced' => [],
    'silenced_tags' => [],
    'metrics' => ['trim_snapshots' => ['job' => 24, 'queue' => 24]],
    'fast_termination' => false,
    'memory_limit' => 128,

    'defaults' => [
        // Лёгкие задачи: уведомления, аудит, отчёты
        'light' => [
            'connection' => 'redis',
            'queue' => ['default', 'notifications'],
            'balance' => 'auto',
            'autoScalingStrategy' => 'time',
            'maxProcesses' => 6,
            'minProcesses' => 1,
            'maxTime' => 0,
            'maxJobs' => 500,
            'memory' => 128,
            'tries' => 3,
            'timeout' => 60,
            'nice' => 0,
        ],
        // Тяжёлые задачи: OCR и индексация. Число процессов ограничивает нагрузку на ML-сервис.
        'heavy' => [
            'connection' => 'redis',
            'queue' => ['ocr', 'index'],
            'balance' => 'auto',
            'autoScalingStrategy' => 'size',
            'maxProcesses' => (int) env('QUEUE_OCR_PROCESSES', 3),
            'minProcesses' => 1,
            'maxTime' => 0,
            'maxJobs' => 100,
            'memory' => 256,
            'tries' => 3,
            'timeout' => 320,
            'nice' => 5,
        ],
    ],

    'environments' => [
        'production' => ['light' => ['maxProcesses' => 10], 'heavy' => ['maxProcesses' => (int) env('QUEUE_OCR_PROCESSES', 8)]],
        'local' => ['light' => ['maxProcesses' => 3], 'heavy' => ['maxProcesses' => 2]],
    ],
];
