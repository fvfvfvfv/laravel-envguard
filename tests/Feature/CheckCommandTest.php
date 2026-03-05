<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Artisan;

beforeEach(function (): void {
    config(['envguard.schema_path' => $this->fixturesPath('sample-schema.php')]);
});

it('outputs json with --json flag on failure', function (): void {
    config(['envguard.environments' => [
        'staging' => [
            'driver' => 'file',
            'path' => $this->fixturesPath('staging.env'),
        ],
    ]]);

    Artisan::call('env:check', ['environment' => 'staging', '--json' => true]);
    $output = Artisan::output();
    $data = json_decode($output, true);

    expect($data)->toBeArray()
        ->and($data)->toHaveKey('environment')
        ->and($data)->toHaveKey('status')
        ->and($data['environment'])->toBe('staging');
});

it('exits 1 when environment is not configured', function (): void {
    config(['envguard.environments' => []]);

    $this->artisan('env:check', ['environment' => 'nonexistent'])
        ->assertExitCode(1);
});

it('outputs json error when environment not found', function (): void {
    config(['envguard.environments' => []]);

    Artisan::call('env:check', ['environment' => 'nonexistent', '--json' => true]);
    $output = Artisan::output();
    $data = json_decode($output, true);

    expect($data)->toBeArray()
        ->and($data)->toHaveKey('status')
        ->and($data['status'])->toBe('error');
});
