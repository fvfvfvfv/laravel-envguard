<?php

declare(strict_types=1);

namespace Fvfvfvfv\EnvGuard\Remote;

use Fvfvfvfv\EnvGuard\Exceptions\RemoteReadException;
use Fvfvfvfv\EnvGuard\Exceptions\RemoteWriteException;
use Fvfvfvfv\EnvGuard\Remote\Contracts\EnvironmentReader;
use Fvfvfvfv\EnvGuard\Remote\Contracts\EnvironmentWriter;
use Illuminate\Support\Facades\Http;

class CloudReader implements EnvironmentReader, EnvironmentWriter
{
    protected string $baseUrl = 'https://cloud.laravel.com/api';

    /**
     * @param  array{environment_id: string, token: string}  $config
     * @return array<string, string>
     */
    public function read(array $config): array
    {
        $response = Http::withToken($config['token'])
            ->acceptJson()
            ->get("{$this->baseUrl}/environments/{$config['environment_id']}");

        if (! $response->successful()) {
            throw new RemoteReadException(
                "Laravel Cloud API returned {$response->status()}: {$response->body()}",
            );
        }

        /** @var array<int, array{key: string, value: string}> $variables */
        $variables = $response->json('data.attributes.environment_variables', []);

        return collect($variables)
            ->pluck('value', 'key')
            ->all();
    }

    /**
     * @param  array{environment_id: string, token: string}  $config
     * @param  array<string, string>  $variables
     */
    public function write(array $config, array $variables): void
    {
        $payload = collect($variables)
            ->map(fn (string $value, string $key) => ['key' => $key, 'value' => $value])
            ->values()
            ->all();

        $response = Http::withToken($config['token'])
            ->acceptJson()
            ->post(
                "{$this->baseUrl}/environments/{$config['environment_id']}/variables",
                [
                    'method' => 'set',
                    'variables' => $payload,
                ],
            );

        if (! $response->successful()) {
            throw new RemoteWriteException(
                "Laravel Cloud API write failed with {$response->status()}: {$response->body()}",
            );
        }
    }

    /**
     * @param  array{environment_id: string, token: string}  $config
     */
    public function name(array $config): string
    {
        return 'cloud:'.$config['environment_id'];
    }
}
