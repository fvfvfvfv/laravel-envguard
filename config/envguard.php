<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Schema File Path
    |--------------------------------------------------------------------------
    |
    | Path to the schema definition file, relative to base_path().
    | This file is the source of truth for all environment variables.
    | It should be committed to version control.
    |
    */

    'schema_path' => '.env.schema.php',

    /*
    |--------------------------------------------------------------------------
    | Global Sensitive Patterns
    |--------------------------------------------------------------------------
    |
    | Variable names matching these glob patterns are always treated as
    | sensitive, even if not explicitly marked with ->sensitive() in the schema.
    | Sensitive values are masked in diff output unless --reveal is passed.
    |
    */

    'global_sensitive_patterns' => [
        '*PASSWORD*',
        '*SECRET*',
        '*KEY*',
        '*TOKEN*',
        '*_DSN',
    ],

    /*
    |--------------------------------------------------------------------------
    | Mask Reveal Characters
    |--------------------------------------------------------------------------
    |
    | The number of characters to reveal at the start of a sensitive value
    | when masking in diff output (e.g. "sk_te***" with 5 reveal chars).
    |
    */

    'mask_reveal_chars' => 4,

    /*
    |--------------------------------------------------------------------------
    | Framework Internal Prefixes
    |--------------------------------------------------------------------------
    |
    | Variables with these prefixes are considered framework-internal and
    | will not be flagged as "undocumented" during validation.
    |
    */

    'framework_internal_prefixes' => [
        'IGNITION_',
        'DEBUGBAR_',
        'TELESCOPE_',
        'PULSE_',
        'OCTANE_',
        'HORIZON_',
    ],

    /*
    |--------------------------------------------------------------------------
    | Remote Environments
    |--------------------------------------------------------------------------
    |
    | Configure named environments for use with env:diff, env:check, and
    | env:drift commands. Each entry maps a name to a driver configuration.
    |
    | Supported drivers: file, ssh, forge, cloud, callback
    |
    */

    'environments' => [

        // 'staging' => [
        //     'driver' => 'ssh',
        //     'host' => 'staging.example.com',
        //     'user' => 'deploy',
        //     'path' => '/var/www/app/.env',
        //     'key' => '~/.ssh/id_rsa',        // optional, defaults to agent
        //     'port' => 22,                    // optional, defaults to 22
        // ],

        // 'production' => [
        //     'driver' => 'forge',
        //     'server_id' => env('FORGE_SERVER_ID'),
        //     'site_id' => env('FORGE_SITE_ID'),
        //     'token' => env('FORGE_API_TOKEN'),
        // ],

        // 'cloud-production' => [
        //     'driver' => 'cloud',
        //     'environment_id' => env('LARAVEL_CLOUD_ENV_ID'),
        //     'token' => env('LARAVEL_CLOUD_API_TOKEN'),
        // ],

        // 'local-staging' => [
        //     'driver' => 'file',
        //     'path' => '.env.staging',          // relative to base_path()
        // ],

    ],

];
