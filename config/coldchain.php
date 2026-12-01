<?php

return [
    'rate_limits' => [
        'readings_per_tenant' => (int) env('RATE_LIMIT_READINGS', 600),
        'invalid_sensor_key_per_ip' => (int) env('RATE_LIMIT_INVALID_KEY', 10),
        'login_per_email_ip' => (int) env('RATE_LIMIT_LOGIN', 5),
        'dashboard_per_user' => (int) env('RATE_LIMIT_DASHBOARD', 60),
    ],

    'readings' => [
        'max_future_minutes' => (int) env('READINGS_MAX_FUTURE_MINUTES', 5),
        'max_attempts_per_munit_by_key' => (int) env('MAX_ATTEMPTS_BY_KEY', 500),
        'max_attempts_per_munit_by_ip' => (int) env('MAX_ATTEMPTS_BY_IP', 1000),
    ],

    'webhooks' => [
        'timeout' => 5,
        'connect_timeout' => 3,
        'retry_delays' => array_map(
            'intval',
            explode(',', (string) env('WEBHOOK_RETRY_DELAYS', '30,120,600,1800,7200'))
        ),

        'max_concurrency_per_endpoint' => (int) env('WEBHOOK_ENDPOINT_CONCURRENCY', 2),
        'allow_private_urls' => (bool) env('WEBHOOK_ALLOW_PRIVATE_URLS', false),
    ],

];
