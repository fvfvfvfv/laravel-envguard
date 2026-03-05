<?php

declare(strict_types=1);

use Fvfvfvfv\EnvGuard\Generator\ExampleGenerator;
use Fvfvfvfv\EnvGuard\Schema\EnvSchema;


beforeEach(function (): void {
    $this->schema = EnvSchema::load($this->fixturesPath('sample-schema.php'));
    $this->generator = new ExampleGenerator();
    $this->output = $this->generator->generate($this->schema);
});

it('generates .env.example from schema', function (): void {
    expect($this->output)->toBeString()
        ->and($this->output)->not->toBeEmpty()
        ->and($this->output)->toContain('APP_NAME=')
        ->and($this->output)->toContain('DB_CONNECTION=');
});

it('includes descriptions as comments', function (): void {
    expect($this->output)->toContain('# Application name')
        ->and($this->output)->toContain('# Encryption key');
});

it('marks sensitive variables', function (): void {
    expect($this->output)->toContain('[SENSITIVE]');

    $lines = explode("\n", $this->output);
    $appKeyLine = null;
    $prevLine = '';

    foreach ($lines as $line) {
        if (str_starts_with($line, 'APP_KEY=')) {
            $appKeyLine = $prevLine;
            break;
        }
        $prevLine = $line;
    }

    expect($appKeyLine)->toContain('[SENSITIVE]');
});

it('groups variables by prefix', function (): void {
    expect($this->output)->toContain('## Application')
        ->and($this->output)->toContain('## Database');

    $appPos = strpos($this->output, '## Application');
    $dbPos = strpos($this->output, '## Database');

    expect($appPos)->toBeLessThan($dbPos);
});

it('uses example value when provided', function (): void {
    expect($this->output)->toContain('APP_NAME=My App');
});
