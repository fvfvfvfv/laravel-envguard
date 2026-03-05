<?php

declare(strict_types=1);

it('shows pass when no issues found', function (): void {
    $baseDir = sys_get_temp_dir() . '/envguard_audit_' . uniqid();
    mkdir($baseDir);
    mkdir($baseDir . '/app');
    mkdir($baseDir . '/config');

    // Only env() calls in config are allowed
    file_put_contents($baseDir . '/config/app.php', '<?php return ["name" => env("APP_NAME", "Laravel")];');

    $this->app->instance('path.base', $baseDir);

    $this->artisan('env:audit')
        ->expectsOutputToContain('No issues found')
        ->assertExitCode(0);

    unlink($baseDir . '/config/app.php');
    rmdir($baseDir . '/config');
    rmdir($baseDir . '/app');
    rmdir($baseDir);
});
