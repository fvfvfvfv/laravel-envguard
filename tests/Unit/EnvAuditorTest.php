<?php

declare(strict_types=1);

use Fvfvfvfv\EnvGuard\Audit\EnvAuditor;


function deleteDir(string $dir): void
{
    if (! is_dir($dir)) {
        return;
    }

    $files = array_diff(scandir($dir), ['.', '..']);

    foreach ($files as $file) {
        $path = $dir . DIRECTORY_SEPARATOR . $file;
        is_dir($path) ? deleteDir($path) : unlink($path);
    }

    rmdir($dir);
}

beforeEach(function (): void {
    $this->auditor = new EnvAuditor();
    $this->tempDir = sys_get_temp_dir() . '/envguard_test_' . uniqid();
    mkdir($this->tempDir);
    mkdir($this->tempDir . '/app');
    mkdir($this->tempDir . '/config');
    mkdir($this->tempDir . '/routes');
});

afterEach(function (): void {
    deleteDir($this->tempDir);
});

it('detects env() calls outside config files', function (): void {
    file_put_contents($this->tempDir . '/app/SomeService.php', '<?php
class SomeService {
    public function connect() {
        $host = env("DB_HOST");
        $port = env("DB_PORT", 3306);
    }
}');

    $findings = $this->auditor->findEnvCallsOutsideConfig($this->tempDir);

    expect($findings)->toHaveCount(2)
        ->and($findings[0]['file'])->toContain('SomeService.php')
        ->and($findings[0]['line'])->toBe(4);
});

it('ignores env() calls inside config files', function (): void {
    file_put_contents($this->tempDir . '/config/database.php', '<?php
return [
    "host" => env("DB_HOST", "127.0.0.1"),
    "port" => env("DB_PORT", 3306),
];');

    $findings = $this->auditor->findEnvCallsOutsideConfig($this->tempDir);

    expect($findings)->toBeEmpty();
});

it('detects no env() calls when none present', function (): void {
    file_put_contents($this->tempDir . '/app/CleanService.php', '<?php
class CleanService {
    public function connect() {
        $host = config("database.host");
    }
}');

    $findings = $this->auditor->findEnvCallsOutsideConfig($this->tempDir);

    expect($findings)->toBeEmpty();
});
