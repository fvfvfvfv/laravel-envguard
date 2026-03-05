<?php

declare(strict_types=1);

beforeEach(function (): void {
    config(['envguard.schema_path' => $this->fixturesPath('sample-schema.php')]);
    $this->outputFile = app()->basePath('.env.example');

    if (file_exists($this->outputFile)) {
        unlink($this->outputFile);
    }
});

afterEach(function (): void {
    if (file_exists($this->outputFile)) {
        unlink($this->outputFile);
    }
});

it('generates .env.example file', function (): void {
    $this->artisan('env:example', [
        '--output' => '.env.example',
        '--force' => true,
    ])
        ->assertExitCode(0);

    expect(file_exists($this->outputFile))->toBeTrue()
        ->and(file_get_contents($this->outputFile))->toContain('APP_NAME=')
        ->and(file_get_contents($this->outputFile))->toContain('DB_CONNECTION=');
});

it('includes descriptions in generated file', function (): void {
    $this->artisan('env:example', [
        '--output' => '.env.example',
        '--force' => true,
    ])
        ->assertExitCode(0);

    $contents = file_get_contents($this->outputFile);

    expect($contents)->toContain('# Application name')
        ->and($contents)->toContain('[SENSITIVE]');
});
