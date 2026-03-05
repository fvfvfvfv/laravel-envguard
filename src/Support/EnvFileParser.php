<?php

declare(strict_types=1);

namespace Fvfvfvfv\EnvGuard\Support;

class EnvFileParser
{
    /**
     * Parse the contents of a .env file into an associative array.
     *
     * Handles:
     * - KEY=value
     * - KEY="double quoted value"
     * - KEY='single quoted value'
     * - # comments and blank lines
     * - export KEY=value prefix
     * - ${VARIABLE} interpolation
     * - Inline comments on unquoted values
     *
     * Note: Multiline values are not supported in V1.
     *
     * @return array<string, string>
     */
    public static function parse(string $contents): array
    {
        $result = [];
        $lines = explode("\n", $contents);

        foreach ($lines as $line) {
            $line = trim($line);

            if ($line === '' || str_starts_with($line, '#')) {
                continue;
            }

            if (str_starts_with($line, 'export ')) {
                $line = substr($line, 7);
            }

            $eqPos = strpos($line, '=');
            if ($eqPos === false) {
                continue;
            }

            $key = trim(substr($line, 0, $eqPos));
            $value = trim(substr($line, $eqPos + 1));

            if ($key === '') {
                continue;
            }

            $isDoubleQuoted = str_starts_with($value, '"') && str_ends_with($value, '"') && strlen($value) >= 2;
            $isSingleQuoted = str_starts_with($value, "'") && str_ends_with($value, "'") && strlen($value) >= 2;

            if ($isDoubleQuoted || $isSingleQuoted) {
                $value = substr($value, 1, -1);
            } else {
                // Strip inline comments for unquoted values
                $commentPos = strpos($value, ' #');
                if ($commentPos !== false) {
                    $value = trim(substr($value, 0, $commentPos));
                }
            }

            $result[$key] = $value;
        }

        // Handle ${VARIABLE} interpolation within the parsed values
        foreach ($result as $key => $value) {
            $result[$key] = preg_replace_callback(
                '/\$\{(\w+)\}/',
                static function (array $matches) use ($result): string {
                    return $result[$matches[1]] ?? '';
                },
                $value,
            );
        }

        return $result;
    }
}
