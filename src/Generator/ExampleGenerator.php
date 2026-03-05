<?php

declare(strict_types=1);

namespace Fvfvfvfv\EnvGuard\Generator;

use Fvfvfvfv\EnvGuard\Schema\EnvSchema;
use Fvfvfvfv\EnvGuard\Schema\EnvVar;
use Fvfvfvfv\EnvGuard\Schema\NoDefault;
use Fvfvfvfv\EnvGuard\Schema\VarType;

class ExampleGenerator
{
    public function generate(EnvSchema $schema): string
    {
        $grouped = $this->groupByPrefix($schema->all());
        $lines = [];

        foreach ($grouped as $prefix => $vars) {
            $lines[] = '##';
            $lines[] = '## '.$this->formatGroupName($prefix);
            $lines[] = '##';
            $lines[] = '';

            foreach ($vars as $key => $var) {
                $lines[] = $this->formatVar($key, $var);
                $lines[] = '';
            }
        }

        return implode("\n", $lines);
    }

    /**
     * @param  array<string, EnvVar>  $vars
     * @return array<string, array<string, EnvVar>>
     */
    protected function groupByPrefix(array $vars): array
    {
        $groups = [];
        $ungrouped = [];

        foreach ($vars as $key => $var) {
            $prefix = $this->extractPrefix($key);

            if ($prefix !== null) {
                $groups[$prefix][$key] = $var;
            } else {
                $ungrouped[$key] = $var;
            }
        }

        ksort($groups);

        if (! empty($ungrouped)) {
            $groups['Other'] = $ungrouped;
        }

        return $groups;
    }

    protected function extractPrefix(string $key): ?string
    {
        $parts = explode('_', $key, 2);

        if (count($parts) >= 2 && strlen($parts[0]) >= 2) {
            return $parts[0];
        }

        return null;
    }

    protected function formatGroupName(string $prefix): string
    {
        return match ($prefix) {
            'APP' => 'Application',
            'DB' => 'Database',
            'MAIL' => 'Mail',
            'REDIS' => 'Redis',
            'QUEUE' => 'Queue',
            'SESSION' => 'Session',
            'CACHE' => 'Cache',
            'AWS' => 'Amazon Web Services',
            'VITE' => 'Vite',
            'LOG' => 'Logging',
            'BROADCAST' => 'Broadcasting',
            'FILESYSTEM' => 'Filesystem',
            'MEMCACHED' => 'Memcached',
            default => $prefix,
        };
    }

    protected function formatVar(string $key, EnvVar $var): string
    {
        $lines = [];

        $comment = $this->buildComment($key, $var);
        $lines[] = $comment;

        $value = $this->resolveExampleValue($var);
        $lines[] = "{$key}={$value}";

        return implode("\n", $lines);
    }

    protected function buildComment(string $key, EnvVar $var): string
    {
        $parts = [];

        if ($var->getDescription() !== null) {
            $parts[] = $var->getDescription();
        }

        $tags = [];

        if ($var->isGloballyRequired() || $var->getRequiredIn() !== null) {
            $tags[] = '[REQUIRED]';
        }

        if ($var->isSensitive()) {
            $tags[] = '[SENSITIVE]';
        }

        if ($var->isDeprecated()) {
            $tags[] = '[DEPRECATED: '.$var->getDeprecatedMessage().']';
        }

        if ($var->getType() === VarType::Enum && $var->getEnumValues() !== null) {
            $tags[] = '['.implode(' | ', $var->getEnumValues()).']';
        }

        if (! empty($tags)) {
            $parts[] = implode(' ', $tags);
        }

        $comment = implode(' ', $parts);

        return '# '.($comment !== '' ? $comment : $key);
    }

    protected function resolveExampleValue(EnvVar $var): string
    {
        if ($var->getExample() !== null) {
            return $var->getExample();
        }

        if ($var->hasDefault() && ! ($var->getDefault() instanceof NoDefault)) {
            $default = $var->getDefault();

            if ($default === null) {
                return '';
            }

            return (string) ($default === true ? 'true' : ($default === false ? 'false' : $default));
        }

        return '';
    }
}
