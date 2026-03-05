<?php

declare(strict_types=1);

beforeEach(function (): void {
    $this->schemaPath = app()->basePath('.env.schema.php');
    $this->examplePath = app()->basePath('.env.example');

    if (file_exists($this->schemaPath)) {
        unlink($this->schemaPath);
    }
    if (file_exists($this->examplePath)) {
        unlink($this->examplePath);
    }

    config(['envguard.schema_path' => '.env.schema.php']);
});

afterEach(function (): void {
    if (file_exists($this->schemaPath)) {
        unlink($this->schemaPath);
    }
    if (file_exists($this->examplePath)) {
        unlink($this->examplePath);
    }
});

it('creates schema file from stub when no .env.example exists', function (): void {
    $this->artisan('env:init')
        ->assertExitCode(0);

    expect(file_exists($this->schemaPath))->toBeTrue();

    $contents = file_get_contents($this->schemaPath);
    expect($contents)->toContain('APP_NAME')
        ->and($contents)->toContain('EnvVar::');
});

it('parses existing .env.example into schema', function (): void {
    $exampleContent = implode("\n", [
        '# Application name',
        'APP_NAME=My Application',
        '',
        '# App environment',
        'APP_ENV=local',
        'APP_DEBUG=false',
        'APP_KEY=',
    ]);

    file_put_contents($this->examplePath, $exampleContent);

    $this->artisan('env:init')
        ->assertExitCode(0);

    expect(file_exists($this->schemaPath))->toBeTrue();

    $contents = file_get_contents($this->schemaPath);
    expect($contents)->toContain("'APP_NAME'")
        ->and($contents)->toContain("'APP_ENV'")
        ->and($contents)->toContain('Application name');
});

it('aborts if schema already exists', function (): void {
    file_put_contents($this->schemaPath, '<?php return [];');

    $this->artisan('env:init')
        ->assertExitCode(1);
});
