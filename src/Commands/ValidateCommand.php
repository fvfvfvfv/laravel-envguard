<?php

declare(strict_types=1);

namespace Fvfvfvfv\EnvGuard\Commands;

use Fvfvfvfv\EnvGuard\EnvGuardManager;
use Fvfvfvfv\EnvGuard\Validation\ValidationResult;
use Illuminate\Console\Command;

class ValidateCommand extends Command
{
    protected $signature = 'env:validate
        {--env= : Override the environment context to validate against}
        {--strict : Treat warnings as errors}';

    protected $description = 'Validate the current .env file against the schema';

    public function handle(EnvGuardManager $manager): int
    {
        $environment = $this->option('env') ?? $manager->currentEnvironment();
        $strict = (bool) $this->option('strict');

        $this->line('');
        $this->line(" <fg=blue;options=bold>EnvGuard Validation</> — environment: <fg=yellow>{$environment}</>");
        $this->line('');

        try {
            $result = $manager->validate($environment);
        } catch (\Throwable $e) {
            $this->components->error($e->getMessage());

            return self::FAILURE;
        }

        $this->renderErrors($result);
        $this->renderWarnings($result, $strict);
        $this->renderUndocumented($result);
        $this->renderSummary($result, $strict);

        $failed = ! $result->passes() || ($strict && $result->hasWarnings());

        return $failed ? self::FAILURE : self::SUCCESS;
    }

    protected function renderErrors(ValidationResult $result): void
    {
        if (empty($result->errors)) {
            return;
        }

        $this->line(' <fg=red;options=bold>ERRORS ('.count($result->errors).')</>');

        foreach ($result->errors as $error) {
            $this->line(" <fg=red>✗</> {$error}");
        }

        $this->line('');
    }

    protected function renderWarnings(ValidationResult $result, bool $strict): void
    {
        if (empty($result->warnings)) {
            return;
        }

        $label = $strict ? 'WARNINGS (treated as errors in strict mode)' : 'WARNINGS';
        $this->line(' <fg=yellow;options=bold>'.$label.' ('.count($result->warnings).')</>');

        foreach ($result->warnings as $warning) {
            $this->line(" <fg=yellow>⚠</> {$warning}");
        }

        $this->line('');
    }

    protected function renderUndocumented(ValidationResult $result): void
    {
        if (empty($result->undocumented)) {
            return;
        }

        $this->line(' <fg=cyan;options=bold>UNDOCUMENTED ('.count($result->undocumented).')</>');

        foreach ($result->undocumented as $key) {
            $this->line(" <fg=cyan>?</> {$key} — not defined in schema");
        }

        $this->line('');
    }

    protected function renderSummary(ValidationResult $result, bool $strict): void
    {
        $failed = ! $result->passes() || ($strict && $result->hasWarnings());

        $errorCount = count($result->errors);
        $warningCount = count($result->warnings);
        $undocCount = count($result->undocumented);

        $status = $failed ? '<fg=red;options=bold>FAIL</>' : '<fg=green;options=bold>PASS</>';
        $details = implode(', ', array_filter([
            $errorCount > 0 ? "{$errorCount} error".($errorCount !== 1 ? 's' : '') : null,
            $warningCount > 0 ? "{$warningCount} warning".($warningCount !== 1 ? 's' : '') : null,
            $undocCount > 0 ? "{$undocCount} undocumented" : null,
        ]));

        $this->line(" Result: {$status}".($details !== '' ? " ({$details})" : ''));
        $this->line('');
    }
}
