<?php

declare(strict_types=1);

namespace Fvfvfvfv\EnvGuard\Commands;

use Fvfvfvfv\EnvGuard\Diff\DiffEntry;
use Fvfvfvfv\EnvGuard\EnvGuardManager;
use Illuminate\Console\Command;

class DiffCommand extends Command
{
    protected $signature = 'env:diff
        {left : Left environment name (or "local"/"current" for the local .env)}
        {right : Right environment name (or "local"/"current" for the local .env)}
        {--reveal : Show full values for sensitive variables}
        {--only-changes : Hide rows where values are identical}
        {--json : Output as JSON}';

    protected $description = 'Diff two environments against each other';

    public function handle(EnvGuardManager $manager): int
    {
        $left = $this->argument('left');
        $right = $this->argument('right');
        $reveal = (bool) $this->option('reveal');
        $onlyChanges = (bool) $this->option('only-changes');
        $json = (bool) $this->option('json');

        if ($reveal) {
            $this->line('<fg=yellow>⚠ Revealing sensitive values. Do not share this output.</>');
            $this->line('');
        }

        try {
            $result = $manager->diff($left, $right);
        } catch (\Throwable $e) {
            $this->components->error($e->getMessage());

            return self::FAILURE;
        }

        $revealChars = config('envguard.mask_reveal_chars', 4);
        $entries = $onlyChanges
            ? array_filter($result->entries, fn (DiffEntry $e) => $e->status !== 'same')
            : $result->entries;

        if ($json) {
            $this->outputJson($result->leftName, $result->rightName, array_values($entries), $reveal, $revealChars);

            return $result->hasChanges() ? self::FAILURE : self::SUCCESS;
        }

        $this->outputTable($result->leftName, $result->rightName, array_values($entries), $reveal, $revealChars);

        return $result->hasChanges() ? self::FAILURE : self::SUCCESS;
    }

    /**
     * @param  DiffEntry[]  $entries
     */
    protected function outputTable(
        string $leftName,
        string $rightName,
        array $entries,
        bool $reveal,
        int $revealChars,
    ): void {
        $rows = [];

        foreach ($entries as $entry) {
            $leftVal = $reveal ? ($entry->leftValue ?? '(missing)') : $entry->maskedLeft($revealChars);
            $rightVal = $reveal ? ($entry->rightValue ?? '(missing)') : $entry->maskedRight($revealChars);

            $color = match ($entry->status) {
                'same' => 'white',
                'different' => 'yellow',
                'left_only', 'right_only' => 'red',
                default => 'white',
            };

            $rows[] = [
                "<fg={$color}>{$entry->key}</>",
                "<fg={$color}>{$leftVal}</>",
                "<fg={$color}>{$rightVal}</>",
                "<fg={$color}>{$entry->status}</>",
            ];
        }

        $this->table(
            headers: ['Variable', $leftName, $rightName, 'Status'],
            rows: $rows,
        );
    }

    /**
     * @param  DiffEntry[]  $entries
     */
    protected function outputJson(
        string $leftName,
        string $rightName,
        array $entries,
        bool $reveal,
        int $revealChars,
    ): void {
        $output = [
            'left' => $leftName,
            'right' => $rightName,
            'entries' => array_map(function (DiffEntry $entry) use ($reveal, $revealChars): array {
                return [
                    'key' => $entry->key,
                    'left' => $reveal ? $entry->leftValue : $entry->maskedLeft($revealChars),
                    'right' => $reveal ? $entry->rightValue : $entry->maskedRight($revealChars),
                    'sensitive' => $entry->sensitive,
                    'status' => $entry->status,
                ];
            }, $entries),
        ];

        $this->line((string) json_encode($output, JSON_PRETTY_PRINT));
    }
}
