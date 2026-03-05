<?php

declare(strict_types=1);

namespace Fvfvfvfv\EnvGuard\Diff;

class DiffResult
{
    public function __construct(
        public readonly string $leftName,
        public readonly string $rightName,
        /** @var DiffEntry[] */
        public readonly array $entries,
    ) {}

    /** @return DiffEntry[] */
    public function identical(): array
    {
        return array_values(array_filter(
            $this->entries,
            fn (DiffEntry $e) => $e->status === 'same',
        ));
    }

    /** @return DiffEntry[] */
    public function different(): array
    {
        return array_values(array_filter(
            $this->entries,
            fn (DiffEntry $e) => $e->status === 'different',
        ));
    }

    /** @return DiffEntry[] */
    public function leftOnly(): array
    {
        return array_values(array_filter(
            $this->entries,
            fn (DiffEntry $e) => $e->status === 'left_only',
        ));
    }

    /** @return DiffEntry[] */
    public function rightOnly(): array
    {
        return array_values(array_filter(
            $this->entries,
            fn (DiffEntry $e) => $e->status === 'right_only',
        ));
    }

    public function hasChanges(): bool
    {
        return ! empty($this->different()) || ! empty($this->leftOnly()) || ! empty($this->rightOnly());
    }

    /** @return DiffEntry[] */
    public function missingInRight(): array
    {
        return $this->leftOnly();
    }

    /** @return DiffEntry[] */
    public function missingInLeft(): array
    {
        return $this->rightOnly();
    }
}
