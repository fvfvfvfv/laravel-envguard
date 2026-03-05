<?php

declare(strict_types=1);

namespace Fvfvfvfv\EnvGuard\Audit;

use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;

class EnvAuditor
{
    /**
     * Directories to scan for env() calls outside config.
     *
     * @var string[]
     */
    protected array $scanDirs = ['app', 'routes', 'database', 'resources'];

    /**
     * Regex patterns that suggest hardcoded secrets in config files.
     *
     * @var string[]
     */
    protected array $secretPatterns = [
        '/[\'"][A-Za-z0-9+\/]{32,}[\'"]/',          // Long alphanumeric strings (API keys)
        '/[\'"][A-Fa-f0-9]{40,}[\'"]/',              // Hex strings (SHA hashes, tokens)
        '/[\'"]sk_(?:live|test)_[A-Za-z0-9]{20,}[\'"]/', // Stripe keys
        '/[\'"]AKIA[A-Z0-9]{16}[\'"]/',              // AWS access keys
    ];

    public function audit(string $basePath, int $logLinesToScan = 500): AuditResult
    {
        return new AuditResult(
            envCallsOutsideConfig: $this->findEnvCallsOutsideConfig($basePath),
            gitTrackedEnvFiles: $this->findGitTrackedEnvFiles($basePath),
            hardcodedSecrets: $this->findHardcodedSecrets($basePath),
            sensitiveInLogs: $this->findSensitiveInLogs($basePath, $logLinesToScan),
        );
    }

    /**
     * @return array<int, array{file: string, line: int, call: string}>
     */
    public function findEnvCallsOutsideConfig(string $basePath): array
    {
        $findings = [];

        foreach ($this->scanDirs as $dir) {
            $dirPath = $basePath.DIRECTORY_SEPARATOR.$dir;

            if (! is_dir($dirPath)) {
                continue;
            }

            $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dirPath));

            /** @var SplFileInfo $file */
            foreach ($iterator as $file) {
                if ($file->getExtension() !== 'php') {
                    continue;
                }

                $contents = file_get_contents($file->getPathname());
                if ($contents === false) {
                    continue;
                }

                $lines = explode("\n", $contents);

                foreach ($lines as $lineNumber => $line) {
                    if (preg_match('/\benv\s*\(/', $line)) {
                        $findings[] = [
                            'file' => str_replace($basePath.DIRECTORY_SEPARATOR, '', $file->getPathname()),
                            'line' => $lineNumber + 1,
                            'call' => trim($line),
                        ];
                    }
                }
            }
        }

        return $findings;
    }

    /**
     * @return string[]
     */
    public function findGitTrackedEnvFiles(string $basePath): array
    {
        $tracked = [];
        $envFiles = ['.env', '.env.local', '.env.production', '.env.staging'];

        foreach ($envFiles as $envFile) {
            $output = [];
            $exitCode = 0;

            exec(
                'cd '.escapeshellarg($basePath).' && git ls-files '.escapeshellarg($envFile).' 2>/dev/null',
                $output,
                $exitCode,
            );

            if (! empty($output)) {
                $tracked[] = $envFile;
            }
        }

        return $tracked;
    }

    /**
     * @return array<int, array{file: string, line: int, snippet: string}>
     */
    public function findHardcodedSecrets(string $basePath): array
    {
        $findings = [];
        $configPath = $basePath.DIRECTORY_SEPARATOR.'config';

        if (! is_dir($configPath)) {
            return [];
        }

        $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($configPath));

        /** @var SplFileInfo $file */
        foreach ($iterator as $file) {
            if ($file->getExtension() !== 'php') {
                continue;
            }

            $contents = file_get_contents($file->getPathname());
            if ($contents === false) {
                continue;
            }

            $lines = explode("\n", $contents);

            foreach ($lines as $lineNumber => $line) {
                // Skip lines that use env() — those are fine
                if (preg_match('/\benv\s*\(/', $line)) {
                    continue;
                }

                foreach ($this->secretPatterns as $pattern) {
                    if (preg_match($pattern, $line)) {
                        $findings[] = [
                            'file' => str_replace($basePath.DIRECTORY_SEPARATOR, '', $file->getPathname()),
                            'line' => $lineNumber + 1,
                            'snippet' => trim($line),
                        ];
                        break;
                    }
                }
            }
        }

        return $findings;
    }

    /**
     * @return array<int, array{line: int, pattern: string}>
     */
    public function findSensitiveInLogs(string $basePath, int $linesToScan = 500): array
    {
        $logPath = $basePath.'/storage/logs/laravel.log';

        if (! file_exists($logPath)) {
            return [];
        }

        $findings = [];
        $sensitivePatterns = config('envguard.global_sensitive_patterns', [
            '*PASSWORD*',
            '*SECRET*',
            '*KEY*',
            '*TOKEN*',
            '*_DSN',
        ]);

        $contents = file_get_contents($logPath);
        if ($contents === false) {
            return [];
        }

        $lines = array_slice(explode("\n", $contents), -$linesToScan);

        foreach ($lines as $lineNumber => $line) {
            foreach ($sensitivePatterns as $pattern) {
                // Convert glob pattern to regex for matching within line content
                $regexPattern = str_replace(['*', '?'], ['[A-Z0-9_]*', '[A-Z0-9_]'], $pattern);
                if (preg_match('/'.$regexPattern.'/i', $line)) {
                    $findings[] = [
                        'line' => $lineNumber + 1,
                        'pattern' => $pattern,
                    ];
                    break;
                }
            }
        }

        return $findings;
    }
}
