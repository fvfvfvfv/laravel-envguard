<?php

declare(strict_types=1);

namespace Fvfvfvfv\EnvGuard\Tests;

use Fvfvfvfv\EnvGuard\EnvGuardServiceProvider;
use Orchestra\Testbench\TestCase as OrchestraTestCase;

abstract class TestCase extends OrchestraTestCase
{
    protected function getPackageProviders($app): array
    {
        return [
            EnvGuardServiceProvider::class,
        ];
    }

    protected function getEnvironmentSetUp($app): void
    {
        $app['config']->set('envguard.schema_path', '.env.schema.php');
        $app['config']->set('envguard.global_sensitive_patterns', [
            '*PASSWORD*',
            '*SECRET*',
            '*KEY*',
            '*TOKEN*',
            '*_DSN',
        ]);
        $app['config']->set('envguard.mask_reveal_chars', 4);
        $app['config']->set('envguard.framework_internal_prefixes', [
            'IGNITION_',
            'DEBUGBAR_',
        ]);
    }

    protected function fixturesPath(string $file = ''): string
    {
        return __DIR__ . '/Fixtures' . ($file !== '' ? '/' . $file : '');
    }
}
