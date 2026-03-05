<?php

declare(strict_types=1);

namespace Fvfvfvfv\EnvGuard\Schema;

use Fvfvfvfv\EnvGuard\Exceptions\InvalidSchemaException;
use Fvfvfvfv\EnvGuard\Exceptions\SchemaNotFoundException;

class EnvSchema
{
    /** @var array<string, EnvVar> */
    protected array $variables = [];

    public static function load(?string $path = null): static
    {
        if ($path === null) {
            $configPath = config('envguard.schema_path', '.env.schema.php');
            $path = str_starts_with((string) $configPath, '/') ? $configPath : base_path($configPath);
        }

        if (! file_exists($path)) {
            throw new SchemaNotFoundException("Schema file not found at: {$path}");
        }

        $definitions = require $path;

        if (! is_array($definitions)) {
            throw new InvalidSchemaException('Schema file must return an associative array of EnvVar instances.');
        }

        $schema = new static;

        foreach ($definitions as $key => $envVar) {
            if (! $envVar instanceof EnvVar) {
                throw new InvalidSchemaException("Value for '{$key}' must be an EnvVar instance.");
            }

            $schema->variables[(string) $key] = $envVar;
        }

        return $schema;
    }

    /** @return array<string, EnvVar> */
    public function all(): array
    {
        return $this->variables;
    }

    public function get(string $key): ?EnvVar
    {
        return $this->variables[$key] ?? null;
    }

    public function has(string $key): bool
    {
        return isset($this->variables[$key]);
    }

    /** @return string[] */
    public function keys(): array
    {
        return array_keys($this->variables);
    }

    /**
     * Returns keys that are required in the given environment.
     *
     * @return string[]
     */
    public function requiredKeys(string $environment = 'production'): array
    {
        return array_keys(array_filter(
            $this->variables,
            fn (EnvVar $var) => $var->isRequiredIn($environment),
        ));
    }

    /**
     * Returns keys marked sensitive or matching global sensitive patterns.
     *
     * @return string[]
     */
    public function sensitiveKeys(): array
    {
        $patterns = config('envguard.global_sensitive_patterns', []);

        return array_keys(array_filter(
            $this->variables,
            function (EnvVar $var, string $key) use ($patterns): bool {
                if ($var->isSensitive()) {
                    return true;
                }

                foreach ($patterns as $pattern) {
                    if (fnmatch($pattern, $key)) {
                        return true;
                    }
                }

                return false;
            },
            ARRAY_FILTER_USE_BOTH,
        ));
    }

    /** @return string[] */
    public function deprecatedKeys(): array
    {
        return array_keys(array_filter(
            $this->variables,
            fn (EnvVar $var) => $var->isDeprecated(),
        ));
    }
}
