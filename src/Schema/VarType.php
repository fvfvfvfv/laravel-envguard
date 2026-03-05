<?php

declare(strict_types=1);

namespace Fvfvfvfv\EnvGuard\Schema;

enum VarType: string
{
    case String = 'string';
    case Integer = 'integer';
    case Float = 'float';
    case Boolean = 'boolean';
    case Enum = 'enum';
    case Url = 'url';
    case Email = 'email';
}
