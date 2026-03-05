<?php

declare(strict_types=1);

namespace Fvfvfvfv\EnvGuard\Validation;

use Fvfvfvfv\EnvGuard\Schema\EnvSchema;

class SchemaValidator
{
    /**
     * Prefixes for framework-internal variables that don't need schema documentation.
     *
     * @var string[]
     */
    protected array $frameworkInternalPrefixes = [
        'IGNITION_',
        'DEBUGBAR_',
        'TELESCOPE_',
        'PULSE_',
        'OCTANE_',
        'HORIZON_',
    ];

    public function validate(EnvSchema $schema, array $envValues, string $environment): ValidationResult
    {
        $errors = [];
        $warnings = [];

        foreach ($schema->all() as $key => $envVar) {
            $exists = array_key_exists($key, $envValues);
            $value = $envValues[$key] ?? null;

            if (! $exists && $envVar->isRequiredIn($environment)) {
                $requiredIn = $envVar->getRequiredIn();
                $scope = $requiredIn !== null
                    ? 'required in: '.implode(', ', $requiredIn)
                    : 'required';
                $errors[] = "Missing required variable: {$key} ({$scope})";

                continue;
            }

            if (! $exists) {
                continue;
            }

            if ($envVar->isDeprecated()) {
                $warnings[] = "Deprecated: {$key} — {$envVar->getDeprecatedMessage()}";
            }

            $varResult = $envVar->validate($key, $value, $environment);
            $errors = array_merge($errors, $varResult->errors);
            $warnings = array_merge($warnings, $varResult->warnings);
        }

        $undocumented = array_diff(array_keys($envValues), $schema->keys());
        $undocumented = array_values(array_filter(
            $undocumented,
            fn (string $key) => ! $this->isFrameworkInternal($key),
        ));

        return new ValidationResult(
            errors: $errors,
            warnings: $warnings,
            undocumented: $undocumented,
        );
    }

    protected function isFrameworkInternal(string $key): bool
    {
        $internalPrefixes = config('envguard.framework_internal_prefixes', $this->frameworkInternalPrefixes);

        foreach ($internalPrefixes as $prefix) {
            if (str_starts_with($key, $prefix)) {
                return true;
            }
        }

        return false;
    }
}
