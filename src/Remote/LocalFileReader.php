<?php

declare(strict_types=1);

namespace Fvfvfvfv\EnvGuard\Remote;

use Fvfvfvfv\EnvGuard\Exceptions\RemoteReadException;
use Fvfvfvfv\EnvGuard\Exceptions\RemoteWriteException;
use Fvfvfvfv\EnvGuard\Remote\Contracts\EnvironmentReader;
use Fvfvfvfv\EnvGuard\Remote\Contracts\EnvironmentWriter;
use Fvfvfvfv\EnvGuard\Support\EnvFileParser;

class LocalFileReader implements EnvironmentReader, EnvironmentWriter
{
    /**
     * @param  array{path: string}  $config
     * @return array<string, string>
     */
    public function read(array $config): array
    {
        $path = $this->resolvePath($config['path']);

        if (! file_exists($path)) {
            throw new RemoteReadException("Local env file not found at: {$path}");
        }

        $contents = file_get_contents($path);

        if ($contents === false) {
            throw new RemoteReadException("Could not read local env file at: {$path}");
        }

        return EnvFileParser::parse($contents);
    }

    /**
     * @param  array{path: string}  $config
     * @param  array<string, string>  $variables
     */
    public function write(array $config, array $variables): void
    {
        $path = $this->resolvePath($config['path']);

        $lines = [];
        foreach ($variables as $key => $value) {
            if (str_contains($value, ' ') || str_contains($value, '"') || str_contains($value, "'")) {
                $value = '"'.addslashes($value).'"';
            }
            $lines[] = "{$key}={$value}";
        }

        $appended = implode("\n", $lines)."\n";

        if (file_put_contents($path, $appended, FILE_APPEND) === false) {
            throw new RemoteWriteException("Could not write to local env file at: {$path}");
        }
    }

    /**
     * @param  array{path: string}  $config
     */
    public function name(array $config): string
    {
        return 'file:'.$config['path'];
    }

    protected function resolvePath(string $path): string
    {
        if (str_starts_with($path, '/')) {
            return $path;
        }

        return base_path($path);
    }
}
