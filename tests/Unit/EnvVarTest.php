<?php

declare(strict_types=1);

use Fvfvfvfv\EnvGuard\Schema\EnvVar;
use Fvfvfvfv\EnvGuard\Schema\NoDefault;


it('creates a string var with defaults', function (): void {
    $var = EnvVar::string();

    expect($var->getType()->value)->toBe('string')
        ->and($var->isGloballyRequired())->toBeFalse()
        ->and($var->isSensitive())->toBeFalse()
        ->and($var->isDeprecated())->toBeFalse()
        ->and($var->hasDefault())->toBeFalse()
        ->and($var->getDefault())->toBeInstanceOf(NoDefault::class);
});

it('creates an enum var and validates membership', function (): void {
    $var = EnvVar::enum(['local', 'staging', 'production']);
    $result = $var->validate('APP_ENV', 'local', 'local');

    expect($result->passes())->toBeTrue();

    $result = $var->validate('APP_ENV', 'development', 'local');

    expect($result->passes())->toBeFalse()
        ->and($result->errors[0])->toContain('not one of the allowed values');
});

it('validates boolean type correctly', function (string $value, bool $expected): void {
    $var = EnvVar::boolean();
    $result = $var->validate('APP_DEBUG', $value, 'local');

    expect($result->passes())->toBe($expected);
})->with([
    ['true', true],
    ['false', true],
    ['1', true],
    ['0', true],
    ['yes', true],
    ['no', true],
    ['TRUE', true],
    ['FALSE', true],
    ['maybe', false],
    ['enabled', false],
]);

it('validates integer type', function (): void {
    $var = EnvVar::integer();

    expect($var->validate('DB_PORT', '42', 'local')->passes())->toBeTrue()
        ->and($var->validate('DB_PORT', '3306', 'local')->passes())->toBeTrue()
        ->and($var->validate('DB_PORT', 'not_int', 'local')->passes())->toBeFalse()
        ->and($var->validate('DB_PORT', '3.14', 'local')->passes())->toBeFalse();
});

it('validates float type', function (): void {
    $var = EnvVar::float();

    expect($var->validate('RATE', '3.14', 'local')->passes())->toBeTrue()
        ->and($var->validate('RATE', '42', 'local')->passes())->toBeTrue()
        ->and($var->validate('RATE', 'not_float', 'local')->passes())->toBeFalse();
});

it('validates url type', function (): void {
    $var = EnvVar::url();

    expect($var->validate('APP_URL', 'https://example.com', 'local')->passes())->toBeTrue()
        ->and($var->validate('APP_URL', 'http://localhost', 'local')->passes())->toBeTrue()
        ->and($var->validate('APP_URL', 'not a url', 'local')->passes())->toBeFalse()
        ->and($var->validate('APP_URL', 'example.com', 'local')->passes())->toBeFalse();
});

it('validates email type', function (): void {
    $var = EnvVar::email();

    expect($var->validate('MAIL_FROM', 'hello@example.com', 'local')->passes())->toBeTrue()
        ->and($var->validate('MAIL_FROM', 'not an email', 'local')->passes())->toBeFalse();
});

it('applies validation rules', function (): void {
    $var = EnvVar::string()->validatedBy('starts_with:sk_');

    expect($var->validate('STRIPE_KEY', 'sk_live_abc123', 'local')->passes())->toBeTrue()
        ->and($var->validate('STRIPE_KEY', 'pk_live_abc123', 'local')->passes())->toBeFalse();
});

it('checks required in specific environments', function (): void {
    $var = EnvVar::string()->requiredIn(['production', 'staging']);

    expect($var->isRequiredIn('production'))->toBeTrue()
        ->and($var->isRequiredIn('staging'))->toBeTrue()
        ->and($var->isRequiredIn('local'))->toBeFalse()
        ->and($var->isGloballyRequired())->toBeFalse();
});

it('evaluates warnIf closures', function (): void {
    $var = EnvVar::boolean()
        ->warnIf(
            fn ($v, $env) => $env === 'production' && in_array(strtolower((string) $v), ['true', '1', 'yes']),
            'Debug should be disabled in production',
        );

    $result = $var->validate('APP_DEBUG', 'true', 'production');
    expect($result->passes())->toBeTrue()
        ->and($result->hasWarnings())->toBeTrue()
        ->and($result->warnings[0])->toContain('Debug should be disabled');

    $result = $var->validate('APP_DEBUG', 'true', 'local');
    expect($result->hasWarnings())->toBeFalse();
});

it('marks deprecated variables', function (): void {
    $var = EnvVar::string()->deprecated('Use NEW_VAR instead');

    expect($var->isDeprecated())->toBeTrue()
        ->and($var->getDeprecatedMessage())->toBe('Use NEW_VAR instead');
});

it('respects min/max for numeric types', function (): void {
    $var = EnvVar::integer()->min(1)->max(65535);

    expect($var->validate('PORT', '80', 'local')->passes())->toBeTrue()
        ->and($var->validate('PORT', '0', 'local')->passes())->toBeFalse()
        ->and($var->validate('PORT', '65536', 'local')->passes())->toBeFalse();
});

it('returns the correct default for a specific environment', function (): void {
    $var = EnvVar::boolean()
        ->default(true)
        ->defaultIn('production', false);

    expect($var->getDefaultFor('local'))->toBeTrue()
        ->and($var->getDefaultFor('production'))->toBeFalse();
});
