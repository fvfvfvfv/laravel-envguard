<?php

declare(strict_types=1);

namespace Fvfvfvfv\EnvGuard\Diff;

class DiffEntry
{
    public function __construct(
        public readonly string $key,
        public readonly ?string $leftValue,
        public readonly ?string $rightValue,
        public readonly bool $sensitive,
        public readonly string $status,
    ) {}

    public function maskedLeft(int $revealChars = 4): string
    {
        if ($this->leftValue === null) {
            return '(missing)';
        }

        if (! $this->sensitive) {
            return $this->leftValue;
        }

        return $this->mask($this->leftValue, $revealChars);
    }

    public function maskedRight(int $revealChars = 4): string
    {
        if ($this->rightValue === null) {
            return '(missing)';
        }

        if (! $this->sensitive) {
            return $this->rightValue;
        }

        return $this->mask($this->rightValue, $revealChars);
    }

    protected function mask(string $value, int $revealChars): string
    {
        if ($value === '') {
            return '';
        }

        $visible = substr($value, 0, $revealChars);
        $masked = str_repeat('*', max(0, strlen($value) - $revealChars));

        return $visible.$masked;
    }
}
