<?php

declare(strict_types=1);

namespace Fvfvfvfv\EnvGuard\Commands;

use Fvfvfvfv\EnvGuard\Audit\AuditResult;
use Fvfvfvfv\EnvGuard\Audit\EnvAuditor;
use Illuminate\Console\Command;

class AuditCommand extends Command
{
    protected $signature = 'env:audit
        {--fix-env-calls : Show suggested config() replacements for each env() call found}';

    protected $description = 'Audit the project for env() misuse, leaked secrets, and git-tracked .env files';

    public function handle(EnvAuditor $auditor): int
    {
        $this->line('');
        $this->line(' <fg=blue;options=bold>EnvGuard Audit</>');
        $this->line('');

        $result = $auditor->audit(base_path());

        $this->renderEnvCalls($result);
        $this->renderGitTracked($result);
        $this->renderHardcodedSecrets($result);
        $this->renderSensitiveInLogs($result);

        if (! $result->hasFindings()) {
            $this->components->success('No issues found.');

            return self::SUCCESS;
        }

        $total = count($result->envCallsOutsideConfig)
            + count($result->gitTrackedEnvFiles)
            + count($result->hardcodedSecrets)
            + count($result->sensitiveInLogs);

        $this->line(" <fg=red;options=bold>Found {$total} issue(s) across 4 checks.</>");
        $this->line('');

        return self::FAILURE;
    }

    protected function renderEnvCalls(AuditResult $result): void
    {
        $findings = $result->envCallsOutsideConfig;

        $this->line(' <fg=yellow;options=bold>[1/4] env() calls outside config files</>');

        if (empty($findings)) {
            $this->line(' <fg=green>✓ None found.</>');
            $this->line('');

            return;
        }

        $this->line(' <fg=red>⚠ These break when config:cache is active.</>');
        $this->line('');

        foreach ($findings as $finding) {
            $this->line("  <fg=red>{$finding['file']}</fg=red>:<fg=yellow>{$finding['line']}</fg=yellow>");
            $this->line("    {$finding['call']}");
        }

        $this->line('');

        if ($this->option('fix-env-calls')) {
            $this->line('  <fg=cyan>Suggestion: Move these calls to config files and use config() instead.</>');
            $this->line('');
        }
    }

    protected function renderGitTracked(AuditResult $result): void
    {
        $tracked = $result->gitTrackedEnvFiles;

        $this->line(' <fg=yellow;options=bold>[2/4] .env files tracked in git</>');

        if (empty($tracked)) {
            $this->line(' <fg=green>✓ No .env files tracked in git.</>');
            $this->line('');

            return;
        }

        foreach ($tracked as $file) {
            $this->line("  <fg=red>✗ {$file} is tracked by git — remove it and add to .gitignore</>");
        }

        $this->line('');
    }

    protected function renderHardcodedSecrets(AuditResult $result): void
    {
        $findings = $result->hardcodedSecrets;

        $this->line(' <fg=yellow;options=bold>[3/4] Potential hardcoded secrets in config files</>');

        if (empty($findings)) {
            $this->line(' <fg=green>✓ None detected.</>');
            $this->line('');

            return;
        }

        foreach ($findings as $finding) {
            $this->line("  <fg=red>{$finding['file']}</fg=red>:<fg=yellow>{$finding['line']}</fg=yellow>");
            $this->line("    {$finding['snippet']}");
        }

        $this->line('');
    }

    protected function renderSensitiveInLogs(AuditResult $result): void
    {
        $findings = $result->sensitiveInLogs;

        $this->line(' <fg=yellow;options=bold>[4/4] Sensitive patterns in log files</>');

        if (empty($findings)) {
            $this->line(' <fg=green>✓ No sensitive patterns found in recent logs.</>');
            $this->line('');

            return;
        }

        foreach ($findings as $finding) {
            $this->line("  <fg=red>✗ Line {$finding['line']}: matched pattern \"{$finding['pattern']}\"</>");
        }

        $this->line('');
    }
}
