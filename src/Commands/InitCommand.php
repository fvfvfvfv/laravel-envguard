<?php

declare(strict_types=1);

namespace Fvfvfvfv\EnvGuard\Commands;

use Fvfvfvfv\EnvGuard\Support\EnvFileParser;
use Illuminate\Console\Command;

class InitCommand extends Command
{
    protected $signature = 'env:init';

    protected $description = 'Scaffold a .env.schema.php file from your .env.example or the default stub';

    public function handle(): int
    {
        $schemaPath = base_path(config('envguard.schema_path', '.env.schema.php'));

        if (file_exists($schemaPath)) {
            $this->components->error('Schema file already exists at: '.$schemaPath);
            $this->line('  Delete it first if you want to re-scaffold.');

            return self::FAILURE;
        }

        $examplePath = base_path('.env.example');

        if (file_exists($examplePath)) {
            $this->generateFromExample($examplePath, $schemaPath);
        } else {
            $this->generateFromStub($schemaPath);
        }

        $this->components->success('Schema created at '.basename($schemaPath).' — review and customize it.');

        return self::SUCCESS;
    }

    protected function generateFromExample(string $examplePath, string $schemaPath): void
    {
        $this->components->info('Parsing .env.example to generate schema...');

        $contents = file_get_contents($examplePath);
        $commentMap = $this->extractInlineComments($contents);
        $vars = EnvFileParser::parse($contents);

        $lines = [];
        $lines[] = '<?php';
        $lines[] = '';
        $lines[] = 'declare(strict_types=1);';
        $lines[] = '';
        $lines[] = 'use Fvfvfvfv\\EnvGuard\\Schema\\EnvVar;';
        $lines[] = '';
        $lines[] = '/**';
        $lines[] = ' * Environment schema generated from .env.example.';
        $lines[] = ' * Review and customize each variable.';
        $lines[] = ' */';
        $lines[] = 'return [';

        foreach ($vars as $key => $value) {
            $description = $commentMap[$key] ?? null;
            $descStr = $description !== null ? '->description('.var_export($description, true).')' : '';
            $exampleStr = $value !== '' ? '->example('.var_export($value, true).')' : '';

            $lines[] = "    // {$key}";
            $lines[] = "    '{$key}' => EnvVar::string(){$descStr}{$exampleStr},";
            $lines[] = '';
        }

        $lines[] = '];';

        file_put_contents($schemaPath, implode("\n", $lines));
    }

    protected function generateFromStub(string $schemaPath): void
    {
        $this->components->info('No .env.example found. Generating from default Laravel stub...');

        $stubPath = __DIR__.'/../../stubs/env.schema.php.stub';

        if (! file_exists($stubPath)) {
            $this->components->error('Stub file not found. Please re-publish the package assets.');

            return;
        }

        copy($stubPath, $schemaPath);
    }

    /**
     * Extract inline comment from .env.example lines.
     * Looks for "# Comment" on the line immediately before a KEY=value line.
     *
     * @return array<string, string>
     */
    protected function extractInlineComments(string $contents): array
    {
        $commentMap = [];
        $lines = explode("\n", $contents);
        $lastComment = null;

        foreach ($lines as $line) {
            $line = trim($line);

            if (str_starts_with($line, '#')) {
                $lastComment = ltrim(substr($line, 1));
            } elseif ($line !== '') {
                $eqPos = strpos($line, '=');
                if ($eqPos !== false) {
                    $key = trim(substr($line, 0, $eqPos));
                    if ($lastComment !== null && $lastComment !== '') {
                        $commentMap[$key] = $lastComment;
                    }
                }
                $lastComment = null;
            } else {
                $lastComment = null;
            }
        }

        return $commentMap;
    }
}
