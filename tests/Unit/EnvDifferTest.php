<?php

declare(strict_types=1);

use Fvfvfvfv\EnvGuard\Diff\EnvDiffer;
use Fvfvfvfv\EnvGuard\Schema\EnvSchema;

beforeEach(function (): void {
    $this->schema = EnvSchema::load($this->fixturesPath('sample-schema.php'));
    $this->differ = new EnvDiffer($this->schema);
});

it('reports identical environments', function (): void {
    $values = ['APP_NAME' => 'My App', 'APP_ENV' => 'local'];

    $result = $this->differ->diff($values, 'left', $values, 'right');

    // Identical entries are those where both sides have the same value
    $sameKeys = array_map(fn ($e) => $e->key, $result->identical());
    expect($sameKeys)->toContain('APP_NAME')
        ->and($sameKeys)->toContain('APP_ENV')
        ->and($result->different())->toBeEmpty();
});

it('detects different values', function (): void {
    $left = ['APP_NAME' => 'My App', 'APP_ENV' => 'local'];
    $right = ['APP_NAME' => 'Different Name', 'APP_ENV' => 'production'];

    $result = $this->differ->diff($left, 'left', $right, 'right');

    expect($result->hasChanges())->toBeTrue()
        ->and($result->different())->not->toBeEmpty();

    $diffKeys = array_map(fn ($e) => $e->key, $result->different());
    expect($diffKeys)->toContain('APP_NAME')
        ->and($diffKeys)->toContain('APP_ENV');
});

it('detects variables missing on left', function (): void {
    $left = ['APP_NAME' => 'My App'];
    $right = ['APP_NAME' => 'My App', 'APP_ENV' => 'production'];

    $result = $this->differ->diff($left, 'left', $right, 'right');

    expect($result->rightOnly())->not->toBeEmpty();

    $rightOnlyKeys = array_map(fn ($e) => $e->key, $result->rightOnly());
    expect($rightOnlyKeys)->toContain('APP_ENV');
});

it('detects variables missing on right', function (): void {
    $left = ['APP_NAME' => 'My App', 'APP_ENV' => 'local'];
    $right = ['APP_NAME' => 'My App'];

    $result = $this->differ->diff($left, 'left', $right, 'right');

    expect($result->leftOnly())->not->toBeEmpty();

    $leftOnlyKeys = array_map(fn ($e) => $e->key, $result->leftOnly());
    expect($leftOnlyKeys)->toContain('APP_ENV');
});

it('masks sensitive values', function (): void {
    $left = ['DB_PASSWORD' => 'super_secret_password'];
    $right = ['DB_PASSWORD' => 'another_secret'];

    $result = $this->differ->diff($left, 'left', $right, 'right');

    $differentEntries = $result->different();
    $entry = collect($differentEntries)->firstWhere('key', 'DB_PASSWORD');

    expect($entry)->not->toBeNull()
        ->and($entry->sensitive)->toBeTrue()
        ->and($entry->maskedLeft(4))->not->toBe('super_secret_password')
        ->and($entry->maskedLeft(4))->toBe('supe' . str_repeat('*', strlen('super_secret_password') - 4));
});

it('reveals values when accessed directly', function (): void {
    $left = ['DB_PASSWORD' => 'super_secret'];
    $right = ['DB_PASSWORD' => 'super_secret'];

    $result = $this->differ->diff($left, 'left', $right, 'right');

    $identicalEntries = $result->identical();
    $entry = collect($identicalEntries)->firstWhere('key', 'DB_PASSWORD');

    expect($entry)->not->toBeNull()
        ->and($entry->leftValue)->toBe('super_secret')
        ->and($entry->rightValue)->toBe('super_secret');
});
