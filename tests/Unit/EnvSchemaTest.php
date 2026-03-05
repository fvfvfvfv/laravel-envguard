<?php

declare(strict_types=1);

use Fvfvfvfv\EnvGuard\Exceptions\InvalidSchemaException;
use Fvfvfvfv\EnvGuard\Exceptions\SchemaNotFoundException;
use Fvfvfvfv\EnvGuard\Schema\EnvSchema;
use Fvfvfvfv\EnvGuard\Schema\EnvVar;


it('loads a schema file', function (): void {
    $schema = EnvSchema::load($this->fixturesPath('sample-schema.php'));

    expect($schema->has('APP_NAME'))->toBeTrue()
        ->and($schema->has('DB_CONNECTION'))->toBeTrue()
        ->and($schema->get('APP_NAME'))->toBeInstanceOf(EnvVar::class)
        ->and($schema->keys())->toContain('APP_NAME', 'APP_ENV', 'DB_CONNECTION');
});

it('throws on missing schema file', function (): void {
    EnvSchema::load('/nonexistent/path/.env.schema.php');
})->throws(SchemaNotFoundException::class);

it('throws on invalid schema entries', function (): void {
    $tempFile = tempnam(sys_get_temp_dir(), 'schema_test_');
    file_put_contents($tempFile, '<?php return ["INVALID_KEY" => "not an EnvVar"];');

    try {
        EnvSchema::load($tempFile);
    } finally {
        unlink($tempFile);
    }
})->throws(InvalidSchemaException::class);

it('returns required keys for an environment', function (): void {
    $schema = EnvSchema::load($this->fixturesPath('sample-schema.php'));

    $requiredInProduction = $schema->requiredKeys('production');

    expect($requiredInProduction)->toContain('APP_NAME', 'APP_ENV', 'APP_DEBUG', 'APP_KEY', 'APP_URL', 'DB_CONNECTION')
        ->and($requiredInProduction)->toContain('STRIPE_SECRET');

    $requiredInLocal = $schema->requiredKeys('local');
    expect($requiredInLocal)->not->toContain('STRIPE_SECRET');
});

it('returns sensitive keys', function (): void {
    $schema = EnvSchema::load($this->fixturesPath('sample-schema.php'));

    $sensitiveKeys = $schema->sensitiveKeys();

    expect($sensitiveKeys)->toContain('APP_KEY')
        ->and($sensitiveKeys)->toContain('DB_PASSWORD')
        ->and($sensitiveKeys)->toContain('STRIPE_SECRET');
});

it('returns deprecated keys', function (): void {
    $schema = EnvSchema::load($this->fixturesPath('sample-schema.php'));

    expect($schema->deprecatedKeys())->toContain('DEPRECATED_API_KEY');
});
