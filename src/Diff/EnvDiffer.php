<?php

declare(strict_types=1);

namespace Fvfvfvfv\EnvGuard\Diff;

use Fvfvfvfv\EnvGuard\Schema\EnvSchema;

class EnvDiffer
{
    public function __construct(protected EnvSchema $schema) {}

    public function diff(
        array $leftValues,
        string $leftName,
        array $rightValues,
        string $rightName,
    ): DiffResult {
        $allKeys = array_unique(array_merge(
            array_keys($leftValues),
            array_keys($rightValues),
            $this->schema->keys(),
        ));
        sort($allKeys);

        $entries = [];

        foreach ($allKeys as $key) {
            $inLeft = array_key_exists($key, $leftValues);
            $inRight = array_key_exists($key, $rightValues);
            $sensitive = $this->isSensitive($key);

            $status = match (true) {
                $inLeft && $inRight => $leftValues[$key] === $rightValues[$key] ? 'same' : 'different',
                $inLeft => 'left_only',
                default => 'right_only',
            };

            $entries[] = new DiffEntry(
                key: $key,
                leftValue: $inLeft ? $leftValues[$key] : null,
                rightValue: $inRight ? $rightValues[$key] : null,
                sensitive: $sensitive,
                status: $status,
            );
        }

        return new DiffResult($leftName, $rightName, $entries);
    }

    protected function isSensitive(string $key): bool
    {
        $var = $this->schema->get($key);

        if ($var !== null && $var->isSensitive()) {
            return true;
        }

        $patterns = config('envguard.global_sensitive_patterns', []);

        foreach ($patterns as $pattern) {
            if (fnmatch($pattern, $key)) {
                return true;
            }
        }

        return false;
    }
}
