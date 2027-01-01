<?php

declare(strict_types=1);

return [
    'name' => $_ENV['APP_NAME'] ?? 'LaunchGrow',
    'env' => $_ENV['APP_ENV'] ?? 'production',
    'debug' => filter_var($_ENV['APP_DEBUG'] ?? false, FILTER_VALIDATE_BOOLEAN),
    'url' => $_ENV['APP_URL'] ?? 'http://localhost:8080',
    'base_path' => $_ENV['APP_BASE_PATH'] ?? '',
    'frontend_origin' => $_ENV['FRONTEND_ORIGIN'] ?? 'http://localhost:5173',
    'session' => [
        'name' => $_ENV['SESSION_NAME'] ?? 'launchgrow_session',
        'lifetime' => (int) ($_ENV['SESSION_LIFETIME'] ?? 7200),
        'secure' => filter_var(
            $_ENV['SESSION_SECURE'] ?? (($_ENV['APP_ENV'] ?? 'production') === 'production'),
            FILTER_VALIDATE_BOOLEAN
        ),
        'samesite' => $_ENV['SESSION_SAMESITE'] ?? 'Lax',
        'domain' => $_ENV['SESSION_DOMAIN'] ?? '',
    ],
    'auth' => [
        'max_login_attempts' => (int) ($_ENV['AUTH_MAX_LOGIN_ATTEMPTS'] ?? 5),
        'lockout_minutes' => (int) ($_ENV['AUTH_LOCKOUT_MINUTES'] ?? 15),
    ],
    'razorpay' => [
        'key_id' => $_ENV['RAZORPAY_KEY_ID'] ?? '',
        'key_secret' => $_ENV['RAZORPAY_KEY_SECRET'] ?? '',
        'webhook_secret' => $_ENV['RAZORPAY_WEBHOOK_SECRET'] ?? '',
        'currency' => $_ENV['RAZORPAY_CURRENCY'] ?? 'INR',
    ],
    'log_path' => dirname(__DIR__) . '/storage/logs/app.log',
];
