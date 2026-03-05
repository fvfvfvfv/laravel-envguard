<?php

declare(strict_types=1);

namespace Fvfvfvfv\EnvGuard;

use Fvfvfvfv\EnvGuard\Audit\EnvAuditor;
use Fvfvfvfv\EnvGuard\Commands\AuditCommand;
use Fvfvfvfv\EnvGuard\Commands\CheckCommand;
use Fvfvfvfv\EnvGuard\Commands\DiffCommand;
use Fvfvfvfv\EnvGuard\Commands\DriftCommand;
use Fvfvfvfv\EnvGuard\Commands\GenerateExampleCommand;
use Fvfvfvfv\EnvGuard\Commands\InitCommand;
use Fvfvfvfv\EnvGuard\Commands\ValidateCommand;
use Illuminate\Support\ServiceProvider;

class EnvGuardServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/envguard.php', 'envguard');

        $this->app->singleton(EnvGuardManager::class);
        $this->app->singleton(EnvAuditor::class);
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../config/envguard.php' => config_path('envguard.php'),
            ], 'envguard-config');

            $this->publishes([
                __DIR__.'/../stubs/env.schema.php.stub' => base_path('stubs/env.schema.php.stub'),
            ], 'envguard-stubs');

            $this->commands([
                InitCommand::class,
                ValidateCommand::class,
                DiffCommand::class,
                CheckCommand::class,
                GenerateExampleCommand::class,
                AuditCommand::class,
                DriftCommand::class,
            ]);
        }
    }
}
