<?php

declare(strict_types=1);

namespace Fvfvfvfv\EnvGuard\Remote;

use Fvfvfvfv\EnvGuard\Exceptions\RemoteReadException;
use Fvfvfvfv\EnvGuard\Exceptions\RemoteWriteException;
use Fvfvfvfv\EnvGuard\Remote\Contracts\EnvironmentReader;
use Fvfvfvfv\EnvGuard\Remote\Contracts\EnvironmentWriter;
use Fvfvfvfv\EnvGuard\Support\EnvFileParser;

class ForgeReader implements EnvironmentReader, EnvironmentWriter
{
    /**
     * @param  array{server_id: int|string, site_id: int|string, token: string}  $config
     * @return array<string, string>
     */
    public function read(array $config): array
    {
        $forge = $this->makeForgeClient($config['token']);

        try {
            $envFileContents = $forge->siteEnvironmentFile($config['server_id'], $config['site_id']);
        } catch (\Throwable $e) {
            throw new RemoteReadException("Forge API error: {$e->getMessage()}", previous: $e);
        }

        return EnvFileParser::parse($envFileContents);
    }

    /**
     * @param  array{server_id: int|string, site_id: int|string, token: string}  $config
     * @param  array<string, string>  $variables
     */
    public function write(array $config, array $variables): void
    {
        $forge = $this->makeForgeClient($config['token']);

        try {
            $current = $forge->siteEnvironmentFile($config['server_id'], $config['site_id']);
            $existing = EnvFileParser::parse($current);

            $merged = array_merge($existing, $variables);

            $lines = [];
            foreach ($merged as $key => $value) {
                if (str_contains($value, ' ') || str_contains($value, '"') || str_contains($value, "'")) {
                    $value = '"'.addslashes($value).'"';
                }
                $lines[] = "{$key}={$value}";
            }

            $forge->updateSiteEnvironmentFile($config['server_id'], $config['site_id'], implode("\n", $lines));
        } catch (\Throwable $e) {
            throw new RemoteWriteException("Forge API write error: {$e->getMessage()}", previous: $e);
        }
    }

    /**
     * @param  array{server_id: int|string, site_id: int|string, token: string}  $config
     */
    public function name(array $config): string
    {
        return "forge:server={$config['server_id']},site={$config['site_id']}";
    }

    protected function makeForgeClient(string $token): \Laravel\Forge\Forge
    {
        if (! class_exists(\Laravel\Forge\Forge::class)) {
            throw new \RuntimeException(
                'The laravel/forge-sdk package is required to use the Forge adapter. '.
                'Install it with: composer require laravel/forge-sdk',
            );
        }

        return new \Laravel\Forge\Forge($token);
    }
}
