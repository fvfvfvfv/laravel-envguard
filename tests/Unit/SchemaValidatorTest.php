<?php

declare(strict_types=1);

use Fvfvfvfv\EnvGuard\Schema\EnvSchema;
use Fvfvfvfv\EnvGuard\Validation\SchemaValidator;


beforeEach(function (): void {
    $this->schema = EnvSchema::load($this->fixturesPath('sample-schema.php'));
    $this->validator = new SchemaValidator();
});

it('passes valid env against schema', function (): void {
    $values = [
        'APP_NAME' => 'My App',
        'APP_ENV' => 'local',
        'APP_DEBUG' => 'false',
        'APP_KEY' => 'base64:somekey1234567890123456789012345678901234567890==',
        'APP_URL' => 'http://localhost',
        'DB_CONNECTION' => 'sqlite',
    ];

    $result = $this->validator->validate($this->schema, $values, 'local');

    expect($result->passes())->toBeTrue()
        ->and($result->errors)->toBeEmpty();
});

it('reports missing required variables', function (): void {
    $values = [
        'APP_ENV' => 'local',
        // APP_NAME, APP_DEBUG, APP_KEY, APP_URL, DB_CONNECTION are missing
    ];

    $result = $this->validator->validate($this->schema, $values, 'local');

    expect($result->passes())->toBeFalse()
        ->and($result->errors)->not->toBeEmpty();

    $errorText = implode(' ', $result->errors);
    expect($errorText)->toContain('APP_NAME')
        ->and($errorText)->toContain('APP_KEY');
});

it('reports type violations', function (): void {
    $values = [
        'APP_NAME' => 'My App',
        'APP_ENV' => 'local',
        'APP_DEBUG' => 'maybe',           // invalid boolean
        'APP_KEY' => 'somekey',
        'APP_URL' => 'not-a-url',         // invalid URL
        'DB_CONNECTION' => 'sqlite',
        'DB_PORT' => 'not_a_number',      // invalid integer
    ];

    $result = $this->validator->validate($this->schema, $values, 'local');

    expect($result->passes())->toBeFalse();

    $errorText = implode(' ', $result->errors);
    expect($errorText)->toContain('APP_DEBUG')
        ->and($errorText)->toContain('APP_URL')
        ->and($errorText)->toContain('DB_PORT');
});

it('reports validation rule failures', function (): void {
    $values = [
        'APP_NAME' => 'My App',
        'APP_ENV' => 'production',
        'APP_DEBUG' => 'false',
        'APP_KEY' => 'somekey',
        'APP_URL' => 'https://example.com',
        'DB_CONNECTION' => 'mysql',
        'STRIPE_SECRET' => 'pk_live_wrong_prefix',  // does not start with sk_
    ];

    $result = $this->validator->validate($this->schema, $values, 'production');

    expect($result->passes())->toBeFalse();

    $errorText = implode(' ', $result->errors);
    expect($errorText)->toContain('STRIPE_SECRET');
});

it('collects warnings separately from errors', function (): void {
    $values = [
        'APP_NAME' => 'My App',
        'APP_ENV' => 'production',
        'APP_DEBUG' => 'true',            // triggers warnIf in production
        'APP_KEY' => 'somekey',
        'APP_URL' => 'https://example.com',
        'DB_CONNECTION' => 'mysql',
        'STRIPE_SECRET' => 'sk_live_abc123',
    ];

    $result = $this->validator->validate($this->schema, $values, 'production');

    expect($result->passes())->toBeTrue()
        ->and($result->hasWarnings())->toBeTrue()
        ->and($result->warnings[0])->toContain('APP_DEBUG');
});

it('detects undocumented variables', function (): void {
    $values = [
        'APP_NAME' => 'My App',
        'APP_ENV' => 'local',
        'APP_DEBUG' => 'false',
        'APP_KEY' => 'somekey',
        'APP_URL' => 'http://localhost',
        'DB_CONNECTION' => 'sqlite',
        'SOME_UNDOCUMENTED_VAR' => 'value',
        'ANOTHER_UNKNOWN_VAR' => 'value',
    ];

    $result = $this->validator->validate($this->schema, $values, 'local');

    expect($result->hasUndocumented())->toBeTrue()
        ->and($result->undocumented)->toContain('SOME_UNDOCUMENTED_VAR')
        ->and($result->undocumented)->toContain('ANOTHER_UNKNOWN_VAR');
});

it('respects environment-specific requirements', function (): void {
    $localValues = [
        'APP_NAME' => 'My App',
        'APP_ENV' => 'local',
        'APP_DEBUG' => 'true',
        'APP_KEY' => 'somekey',
        'APP_URL' => 'http://localhost',
        'DB_CONNECTION' => 'sqlite',
        // STRIPE_SECRET not required in local
    ];

    $localResult = $this->validator->validate($this->schema, $localValues, 'local');
    expect($localResult->passes())->toBeTrue();

    $productionValues = array_merge($localValues, [
        'APP_ENV' => 'production',
        'APP_DEBUG' => 'false',
        'APP_URL' => 'https://example.com',
        // STRIPE_SECRET still missing, required in production
    ]);

    $productionResult = $this->validator->validate($this->schema, $productionValues, 'production');
    expect($productionResult->passes())->toBeFalse();

    $errorText = implode(' ', $productionResult->errors);
    expect($errorText)->toContain('STRIPE_SECRET');
});

it('reports deprecated variable warnings', function (): void {
    $values = [
        'APP_NAME' => 'My App',
        'APP_ENV' => 'local',
        'APP_DEBUG' => 'false',
        'APP_KEY' => 'somekey',
        'APP_URL' => 'http://localhost',
        'DB_CONNECTION' => 'sqlite',
        'DEPRECATED_API_KEY' => 'some_old_key',
    ];

    $result = $this->validator->validate($this->schema, $values, 'local');

    expect($result->hasWarnings())->toBeTrue();

    $warningText = implode(' ', $result->warnings);
    expect($warningText)->toContain('DEPRECATED_API_KEY');
});
