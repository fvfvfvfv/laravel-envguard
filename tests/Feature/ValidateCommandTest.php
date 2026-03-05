<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Artisan;

beforeEach(function (): void {
    config(['envguard.schema_path' => $this->fixturesPath('sample-schema.php')]);
    $this->testEnvPath = app()->basePath('.env');
    $this->originalEnv = file_exists($this->testEnvPath) ? file_get_contents($this->testEnvPath) : null;
});

afterEach(function (): void {
    if ($this->originalEnv !== null) {
        file_put_contents($this->testEnvPath, $this->originalEnv);
    } elseif (file_exists($this->testEnvPath)) {
        unlink($this->testEnvPath);
    }
});

it('exits 0 on valid env', function (): void {
    copy($this->fixturesPath('valid.env'), $this->testEnvPath);

    $this->artisan('env:validate', ['--env' => 'local'])
        ->assertExitCode(0);
});

it('exits 1 on validation errors', function (): void {
    copy($this->fixturesPath('invalid.env'), $this->testEnvPath);

    $this->artisan('env:validate', ['--env' => 'local'])
        ->assertExitCode(1);
});

it('exits 1 on warnings in strict mode', function (): void {
    $envContent = implode("\n", [
        'APP_NAME=My App',
        'APP_ENV=production',
        'APP_DEBUG=true',
        'APP_KEY=base64:somekey1234567890123456789012345678901234567890==',
        'APP_URL=https://example.com',
        'DB_CONNECTION=mysql',
        'STRIPE_SECRET=sk_live_abc123',
    ]);
    file_put_contents($this->testEnvPath, $envContent);

    $this->artisan('env:validate', ['--env' => 'production', '--strict' => true])
        ->assertExitCode(1);
});

it('exits 0 on warnings in non-strict mode', function (): void {
    $envContent = implode("\n", [
        'APP_NAME=My App',
        'APP_ENV=production',
        'APP_DEBUG=true',
        'APP_KEY=base64:somekey1234567890123456789012345678901234567890==',
        'APP_URL=https://example.com',
        'DB_CONNECTION=mysql',
        'STRIPE_SECRET=sk_live_abc123',
    ]);
    file_put_contents($this->testEnvPath, $envContent);

    $this->artisan('env:validate', ['--env' => 'production'])
        ->assertExitCode(0);
});
