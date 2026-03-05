<?php

declare(strict_types=1);

namespace Fvfvfvfv\EnvGuard\Remote;

use Fvfvfvfv\EnvGuard\Exceptions\RemoteReadException;
use Fvfvfvfv\EnvGuard\Remote\Contracts\EnvironmentReader;
use Fvfvfvfv\EnvGuard\Support\EnvFileParser;

class SshReader implements EnvironmentReader
{
    /**
     * @param  array{host: string, user: string, path: string, key?: string, port?: int}  $config
     * @return array<string, string>
     */
    public function read(array $config): array
    {
        $host = $config['host'];
        $user = $config['user'];
        $path = $config['path'];
        $port = $config['port'] ?? 22;
        $key = $config['key'] ?? null;

        // Try phpseclib first if available
        if (class_exists('\phpseclib3\Net\SSH2')) {
            return $this->readWithPhpseclib($host, $user, $path, $port, $key);
        }

        // Fall back to system ssh command
        return $this->readWithSystemSsh($host, $user, $path, $port, $key);
    }

    /**
     * @param  array{host: string, user: string, path: string, key?: string, port?: int}  $config
     */
    public function name(array $config): string
    {
        return "ssh:{$config['user']}@{$config['host']}:{$config['path']}";
    }

    /**
     * @return array<string, string>
     */
    protected function readWithPhpseclib(
        string $host,
        string $user,
        string $path,
        int $port,
        ?string $key,
    ): array {
        $ssh = new \phpseclib3\Net\SSH2($host, $port);

        if ($key !== null) {
            $keyPath = str_starts_with($key, '~') ? str_replace('~', (string) getenv('HOME'), $key) : $key;
            $privateKey = \phpseclib3\Crypt\PublicKeyLoader::load(file_get_contents($keyPath));
            if (! $ssh->login($user, $privateKey)) {
                throw new RemoteReadException("SSH authentication failed for {$user}@{$host}");
            }
        } else {
            if (! $ssh->login($user)) {
                throw new RemoteReadException("SSH login failed for {$user}@{$host}. Ensure ssh-agent is running.");
            }
        }

        $output = $ssh->exec("cat {$path}");

        if ($ssh->getExitStatus() !== 0) {
            throw new RemoteReadException("Could not read {$path} on {$host}: {$output}");
        }

        return EnvFileParser::parse($output);
    }

    /**
     * @return array<string, string>
     */
    protected function readWithSystemSsh(
        string $host,
        string $user,
        string $path,
        int $port,
        ?string $key,
    ): array {
        $keyOption = $key !== null ? '-i '.escapeshellarg($key).' ' : '';
        $command = "ssh -o StrictHostKeyChecking=no -p {$port} {$keyOption}{$user}@{$host} ".escapeshellarg("cat {$path}").' 2>&1';

        exec($command, $outputLines, $exitCode);

        if ($exitCode !== 0) {
            throw new RemoteReadException(
                "SSH command failed (exit code {$exitCode}). Output: ".implode("\n", $outputLines).
                "\n\nTip: Install phpseclib/phpseclib for better SSH support: composer require phpseclib/phpseclib",
            );
        }

        return EnvFileParser::parse(implode("\n", $outputLines));
    }
}
