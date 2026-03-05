<?php

declare(strict_types=1);

namespace Fvfvfvfv\EnvGuard\Audit;

class AuditResult
{
    public function __construct(
        /** @var array<int, array{file: string, line: int, call: string}> */
        public readonly array $envCallsOutsideConfig = [],
        /** @var string[] */
        public readonly array $gitTrackedEnvFiles = [],
        /** @var array<int, array{file: string, line: int, snippet: string}> */
        public readonly array $hardcodedSecrets = [],
        /** @var array<int, array{line: int, pattern: string}> */
        public readonly array $sensitiveInLogs = [],
    ) {}

    public function hasFindings(): bool
    {
        return ! empty($this->envCallsOutsideConfig)
            || ! empty($this->gitTrackedEnvFiles)
            || ! empty($this->hardcodedSecrets)
            || ! empty($this->sensitiveInLogs);
    }
}
