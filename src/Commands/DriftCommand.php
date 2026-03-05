<?php

declare(strict_types=1);

namespace Fvfvfvfv\EnvGuard\Commands;

use Fvfvfvfv\EnvGuard\EnvGuardManager;
use Illuminate\Console\Command;

class DriftCommand extends Command
{
    protected $signature = 'env:drift
        {environment : The configured environment name to check for drift}';

    protected $description = 'Detect schema coverage drift: undocumented or missing variables in a remote environment';

    public function handle(EnvGuardManager $manager): int
    {
        $environmentName = $this->argument('environment');

        $this->line('');
        $this->line(" <fg=blue;options=bold>EnvGuard Drift Detection</> — environment: <fg=yellow>{$environmentName}</>");
        $this->line('');

        try {
            $remoteValues = $manager->remoteEnvValues($environmentName);
            $schema = $manager->loadSchema();
        } catch (\Throwable $e) {
            $this->components->error($e->getMessage());

            return self::FAILURE;
        }

        $schemaKeys = $schema->keys();
        $remoteKeys = array_keys($remoteValues);

        $undocumented = array_values(array_diff($remoteKeys, $schemaKeys));
        $missingRequired = array_values(array_filter(
            $schema->requiredKeys($environmentName),
            fn (string $key) => ! in_array($key, $remoteKeys, strict: true),
        ));

        $hasDrift = ! empty($undocumented) || ! empty($missingRequired);

        if (! empty($undocumented)) {
            $this->line(' <fg=cyan;options=bold>Undocumented in schema ('.count($undocumented).')</>');
            $this->line(' <fg=cyan>These variables exist in the remote environment but have no schema definition.</>');
            $this->line('');

            foreach ($undocumented as $key) {
                $this->line("  <fg=cyan>?</> {$key}");
            }

            $this->line('');
        }

        if (! empty($missingRequired)) {
            $this->line(' <fg=red;options=bold>Missing required variables ('.count($missingRequired).')</>');
            $this->line(' <fg=red>These variables are required in the schema but missing from the remote environment.</>');
            $this->line('');

            foreach ($missingRequired as $key) {
                $this->line("  <fg=red>✗</> {$key}");
            }

            $this->line('');
        }

        if (! $hasDrift) {
            $this->components->success("No drift detected for environment: {$environmentName}");
        }

        return $hasDrift ? self::FAILURE : self::SUCCESS;
    }
}
