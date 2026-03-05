<?php

declare(strict_types=1);

namespace Fvfvfvfv\EnvGuard\Schema;

/**
 * Sentinel singleton used to distinguish "no default set" from null as a default value.
 */
final class NoDefault
{
    private static ?self $instance = null;

    private function __construct() {}

    public static function instance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self;
        }

        return self::$instance;
    }
}
