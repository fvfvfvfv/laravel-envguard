<?php

declare(strict_types=1);

namespace Fvfvfvfv\EnvGuard\Facades;

use Fvfvfvfv\EnvGuard\Diff\DiffResult;
use Fvfvfvfv\EnvGuard\EnvGuardManager;
use Fvfvfvfv\EnvGuard\Schema\EnvSchema;
use Fvfvfvfv\EnvGuard\Validation\ValidationResult;
use Illuminate\Support\Facades\Facade;

/**
 * @method static EnvSchema loadSchema(?string $path = null)
 * @method static array<string, string> currentEnvValues()
 * @method static string currentEnvironment()
 * @method static ValidationResult validate(?string $environment = null)
 * @method static array<string, string> remoteEnvValues(string $environmentName)
 * @method static DiffResult diff(string $leftEnv, string $rightEnv)
 *
 * @see EnvGuardManager
 */
class EnvGuard extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return EnvGuardManager::class;
    }
}
