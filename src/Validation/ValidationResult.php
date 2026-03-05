<?php

declare(strict_types=1);

namespace Fvfvfvfv\EnvGuard\Validation;

class ValidationResult
{
    public function __construct(
        public readonly array $errors = [],
        public readonly array $warnings = [],
        public readonly array $undocumented = [],
    ) {}

    public function passes(): bool
    {
        return empty($this->errors);
    }

    public function hasWarnings(): bool
    {
        return ! empty($this->warnings);
    }

    public function hasUndocumented(): bool
    {
        return ! empty($this->undocumented);
    }
}
