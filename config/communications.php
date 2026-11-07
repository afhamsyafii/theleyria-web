<?php

return [
    'live_delivery' => env('COMMUNICATION_LIVE_DELIVERY', false),
    'mailer' => env('COMMUNICATION_MAILER', env('MAIL_MAILER', 'log')),
    'queue_connection' => env('COMMUNICATION_QUEUE_CONNECTION', 'database'),
    'queue' => 'communications',
    'max_attempts' => 3, 'backoff' => [60, 300, 1800], 'timeout' => 30, 'stale_after' => 300,
    'retention_days' => (int) env('COMMUNICATION_RETENTION_DAYS', 90),
    'ttl_hours' => 24, 'allow_test_transport' => env('COMMUNICATION_TEST_TRANSPORT', false),
];
