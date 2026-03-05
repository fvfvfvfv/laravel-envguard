<?php

declare(strict_types=1);

namespace Fvfvfvfv\EnvGuard\Remote\Contracts;

interface EnvironmentReader
{
    /**
     * Read environment variables from a remote source.
     *
     * @param  array<string, mixed>  $config
     * @return array<string, string>
     */
    public function read(array $config): array;

    /**
     * Human-readable name for the source (used in diff output).
     *
     * @param  array<string, mixed>  $config
     */
    public function name(array $config): string;
}
