<?php

declare(strict_types=1);

use Fvfvfvfv\EnvGuard\Schema\EnvVar;

return [
    'APP_NAME' => EnvVar::string()
        ->required()
        ->description('Application name')
        ->example('My App')
        ->default('Laravel'),

    'APP_ENV' => EnvVar::enum(['local', 'testing', 'staging', 'production'])
        ->required()
        ->description('Application environment')
        ->default('local'),

    'APP_DEBUG' => EnvVar::boolean()
        ->required()
        ->description('Debug mode')
        ->warnIf(
            fn ($v, $env) => in_array($env, ['production', 'staging']) && in_array(strtolower((string) $v), ['true', '1', 'yes']),
            'Debug mode should be disabled in production',
        )
        ->default(false),

    'APP_KEY' => EnvVar::string()
        ->required()
        ->sensitive()
        ->description('Encryption key'),

    'APP_URL' => EnvVar::url()
        ->required()
        ->description('Application URL')
        ->default('http://localhost'),

    'DB_CONNECTION' => EnvVar::enum(['sqlite', 'mysql', 'pgsql'])
        ->required()
        ->description('Database driver'),

    'DB_HOST' => EnvVar::string()
        ->optional()
        ->description('Database host')
        ->default('127.0.0.1'),

    'DB_PORT' => EnvVar::integer()
        ->optional()
        ->description('Database port')
        ->min(1)
        ->max(65535)
        ->default(3306),

    'DB_DATABASE' => EnvVar::string()
        ->optional()
        ->description('Database name'),

    'DB_PASSWORD' => EnvVar::string()
        ->optional()
        ->sensitive()
        ->description('Database password'),

    'MAIL_MAILER' => EnvVar::string()
        ->optional()
        ->description('Mail driver')
        ->default('log'),

    'MAIL_FROM_ADDRESS' => EnvVar::email()
        ->optional()
        ->description('From email address'),

    'REDIS_HOST' => EnvVar::string()
        ->optional()
        ->description('Redis host')
        ->default('127.0.0.1'),

    'REDIS_PORT' => EnvVar::integer()
        ->optional()
        ->description('Redis port')
        ->min(1)
        ->max(65535)
        ->default(6379),

    'STRIPE_SECRET' => EnvVar::string()
        ->requiredIn(['production', 'staging'])
        ->sensitive()
        ->validatedBy('starts_with:sk_')
        ->description('Stripe secret key'),

    'DEPRECATED_API_KEY' => EnvVar::string()
        ->optional()
        ->deprecated('Use STRIPE_SECRET instead'),
];
