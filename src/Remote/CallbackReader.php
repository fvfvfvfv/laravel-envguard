<?php

declare(strict_types=1);

namespace Fvfvfvfv\EnvGuard\Remote;

use Fvfvfvfv\EnvGuard\Remote\Contracts\EnvironmentReader;

class CallbackReader implements EnvironmentReader
{
    /**
     * @param  array{callback: callable, name?: string}  $config
     * @return array<string, string>
     */
    public function read(array $config): array
    {
        return ($config['callback'])();
    }

    /**
     * @param  array{callback: callable, name?: string}  $config
     */
    public function name(array $config): string
    {
        return $config['name'] ?? 'callback';
    }
}
