<?php

declare(strict_types=1);

namespace Fvfvfvfv\EnvGuard\Commands;

use Fvfvfvfv\EnvGuard\EnvGuardManager;
use Fvfvfvfv\EnvGuard\Validation\SchemaValidator;
use Illuminate\Console\Command;

class CheckCommand extends Command
{
    protected $signature = 'env:check
        {environment : The configured environment name to check}
        {--strict : Treat warnings as errors}
        {--json : Output as JSON}';

    protected $description = 'CI/CD deployment gate: validate a remote environment against the schema';

    public function handle(EnvGuardManager $manager): int
    {
        $environmentName = $this->argument('environment');
        $strict = (bool) $this->option('strict');
        $json = (bool) $this->option('json');

        try {
            $remoteValues = $manager->remoteEnvValues($environmentName);
            $schema = $manager->loadSchema();
            $result = (new SchemaValidator)->validate($schema, $remoteValues, $environmentName);
        } catch (\Throwable $e) {
            if ($json) {
                $this->line((string) json_encode(['status' => 'error', 'message' => $e->getMessage()]));
            } else {
                $this->components->error($e->getMessage());
            }

            return self::FAILURE;
        }

        $passed = $result->passes() && (! $strict || ! $result->hasWarnings());

        if ($json) {
            $this->line((string) json_encode([
                'environment' => $environmentName,
                'status' => $passed ? 'pass' : 'fail',
                'errors' => $result->errors,
                'warnings' => $result->warnings,
                'undocumented' => $result->undocumented,
            ], JSON_PRETTY_PRINT));

            return $passed ? self::SUCCESS : self::FAILURE;
        }

        $errorCount = count($result->errors);
        $warningCount = count($result->warnings);

        if ($passed) {
            $this->components->success("env:check {$environmentName} — PASS ({$errorCount} errors, {$warningCount} warnings)");
        } else {
            $this->components->error("env:check {$environmentName} — FAIL ({$errorCount} errors, {$warningCount} warnings)");

            foreach ($result->errors as $error) {
                $this->line("  <fg=red>✗</> {$error}");
            }

            if ($strict) {
                foreach ($result->warnings as $warning) {
                    $this->line("  <fg=yellow>⚠</> {$warning}");
                }
            }
        }

        return $passed ? self::SUCCESS : self::FAILURE;
    }
}
