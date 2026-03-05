<?php

declare(strict_types=1);

namespace Fvfvfvfv\EnvGuard;

use Fvfvfvfv\EnvGuard\Diff\DiffResult;
use Fvfvfvfv\EnvGuard\Diff\EnvDiffer;
use Fvfvfvfv\EnvGuard\Remote\CallbackReader;
use Fvfvfvfv\EnvGuard\Remote\CloudReader;
use Fvfvfvfv\EnvGuard\Remote\Contracts\EnvironmentReader;
use Fvfvfvfv\EnvGuard\Remote\ForgeReader;
use Fvfvfvfv\EnvGuard\Remote\LocalFileReader;
use Fvfvfvfv\EnvGuard\Remote\SshReader;
use Fvfvfvfv\EnvGuard\Schema\EnvSchema;
use Fvfvfvfv\EnvGuard\Support\EnvFileParser;
use Fvfvfvfv\EnvGuard\Validation\SchemaValidator;
use Fvfvfvfv\EnvGuard\Validation\ValidationResult;

class EnvGuardManager
{
    public function loadSchema(?string $path = null): EnvSchema
    {
        return EnvSchema::load($path);
    }

    /**
     * Parse the .env file from disk directly — not from the running environment.
     *
     * @return array<string, string>
     */
    public function currentEnvValues(): array
    {
        $envPath = base_path('.env');

        if (! file_exists($envPath)) {
            return [];
        }

        $contents = file_get_contents($envPath);

        if ($contents === false) {
            return [];
        }

        return EnvFileParser::parse($contents);
    }

    public function currentEnvironment(): string
    {
        $values = $this->currentEnvValues();

        return $values['APP_ENV'] ?? app()->environment();
    }

    public function validate(?string $environment = null): ValidationResult
    {
        $schema = $this->loadSchema();
        $values = $this->currentEnvValues();
        $env = $environment ?? $this->currentEnvironment();

        return (new SchemaValidator)->validate($schema, $values, $env);
    }

    /**
     * @return array<string, string>
     */
    public function remoteEnvValues(string $environmentName): array
    {
        $config = config("envguard.environments.{$environmentName}");

        if (! $config) {
            throw new \InvalidArgumentException(
                "Environment '{$environmentName}' not configured in envguard.php",
            );
        }

        $reader = $this->resolveReader($config['driver']);

        return $reader->read($config);
    }

    public function diff(string $leftEnv, string $rightEnv): DiffResult
    {
        $schema = $this->loadSchema();
        $leftValues = $this->resolveEnvValues($leftEnv);
        $rightValues = $this->resolveEnvValues($rightEnv);

        return (new EnvDiffer($schema))->diff($leftValues, $leftEnv, $rightValues, $rightEnv);
    }

    /**
     * @return array<string, string>
     */
    protected function resolveEnvValues(string $envName): array
    {
        if (in_array($envName, ['local', 'current'], strict: true)) {
            return $this->currentEnvValues();
        }

        return $this->remoteEnvValues($envName);
    }

    protected function resolveReader(string $driver): EnvironmentReader
    {
        return match ($driver) {
            'file' => new LocalFileReader,
            'ssh' => new SshReader,
            'forge' => new ForgeReader,
            'cloud' => new CloudReader,
            'callback' => new CallbackReader,
            default => throw new \InvalidArgumentException("Unknown environment driver: {$driver}"),
        };
    }
}
