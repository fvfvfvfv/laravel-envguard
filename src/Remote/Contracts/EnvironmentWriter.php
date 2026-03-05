<?php

declare(strict_types=1);

namespace Fvfvfvfv\EnvGuard\Remote\Contracts;

interface EnvironmentWriter
{
    /**
     * Push variables to the remote environment.
     *
     * @param  array<string, mixed>  $config
     * @param  array<string, string>  $variables
     */
    public function write(array $config, array $variables): void;
}
