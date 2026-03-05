<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Artisan;

beforeEach(function (): void {
    config(['envguard.schema_path' => $this->fixturesPath('sample-schema.php')]);
    config(['envguard.environments' => [
        'staging' => [
            'driver' => 'file',
            'path' => $this->fixturesPath('staging.env'),
        ],
        'production' => [
            'driver' => 'file',
            'path' => $this->fixturesPath('production.env'),
        ],
    ]]);
});

it('diffs two local file environments', function (): void {
    $this->artisan('env:diff staging production')
        ->assertExitCode(1); // has changes
});

it('shows masked values by default', function (): void {
    $this->artisan('env:diff staging production')
        ->doesntExpectOutputToContain('staging_secret_password')
        ->doesntExpectOutputToContain('prod_secret_password_different');
});

it('outputs json with --json flag', function (): void {
    Artisan::call('env:diff', ['left' => 'staging', 'right' => 'production', '--json' => true]);
    $output = Artisan::output();
    $data = json_decode($output, true);

    expect($data)->toBeArray()
        ->and($data)->toHaveKey('left')
        ->and($data)->toHaveKey('right')
        ->and($data)->toHaveKey('entries')
        ->and($data['left'])->toBe('staging')
        ->and($data['right'])->toBe('production');
});
