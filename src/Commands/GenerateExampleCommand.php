<?php

declare(strict_types=1);

namespace Fvfvfvfv\EnvGuard\Commands;

use Fvfvfvfv\EnvGuard\EnvGuardManager;
use Fvfvfvfv\EnvGuard\Generator\ExampleGenerator;
use Illuminate\Console\Command;

class GenerateExampleCommand extends Command
{
    protected $signature = 'env:example
        {--output=.env.example : Output file path (relative to project root)}
        {--force : Overwrite existing file without prompting}';

    protected $description = 'Generate a .env.example file from the schema';

    public function handle(EnvGuardManager $manager): int
    {
        $outputPath = base_path($this->option('output'));
        $force = (bool) $this->option('force');

        if (file_exists($outputPath) && ! $force) {
            if (! $this->confirm("File {$outputPath} already exists. Overwrite?")) {
                $this->components->warn('Aborted.');

                return self::FAILURE;
            }
        }

        try {
            $schema = $manager->loadSchema();
        } catch (\Throwable $e) {
            $this->components->error($e->getMessage());

            return self::FAILURE;
        }

        $generator = new ExampleGenerator;
        $contents = $generator->generate($schema);

        file_put_contents($outputPath, $contents);

        $this->components->success('Generated '.basename($outputPath).' from schema.');

        return self::SUCCESS;
    }
}
