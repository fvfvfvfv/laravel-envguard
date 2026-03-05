<?php

declare(strict_types=1);

namespace Fvfvfvfv\EnvGuard\Schema;

use Closure;
use Fvfvfvfv\EnvGuard\Validation\ValidationResult;
use Illuminate\Support\Facades\Validator;

class EnvVar
{
    protected VarType $type = VarType::String;

    protected ?array $enumValues = null;

    protected bool $required = false;

    protected ?array $requiredIn = null;

    protected bool $sensitive = false;

    protected ?string $description = null;

    protected ?string $example = null;

    protected mixed $default;

    protected ?array $environmentDefaults = null;

    protected ?string $validationRule = null;

    protected ?Closure $warnIf = null;

    protected ?string $warnMessage = null;

    protected ?int $min = null;

    protected ?int $max = null;

    protected ?string $deprecatedMessage = null;

    public function __construct()
    {
        $this->default = NoDefault::instance();
    }

    // -------------------------------------------------------------------------
    // Static factory methods
    // -------------------------------------------------------------------------

    public static function string(): static
    {
        $var = new static;
        $var->type = VarType::String;

        return $var;
    }

    public static function integer(): static
    {
        $var = new static;
        $var->type = VarType::Integer;

        return $var;
    }

    public static function float(): static
    {
        $var = new static;
        $var->type = VarType::Float;

        return $var;
    }

    public static function boolean(): static
    {
        $var = new static;
        $var->type = VarType::Boolean;

        return $var;
    }

    public static function enum(array $values): static
    {
        $var = new static;
        $var->type = VarType::Enum;
        $var->enumValues = $values;

        return $var;
    }

    public static function url(): static
    {
        $var = new static;
        $var->type = VarType::Url;

        return $var;
    }

    public static function email(): static
    {
        $var = new static;
        $var->type = VarType::Email;

        return $var;
    }

    // -------------------------------------------------------------------------
    // Fluent builder methods
    // -------------------------------------------------------------------------

    public function required(): static
    {
        $this->required = true;
        $this->requiredIn = null;

        return $this;
    }

    public function requiredIn(array $environments): static
    {
        $this->requiredIn = $environments;
        $this->required = false;

        return $this;
    }

    public function optional(): static
    {
        $this->required = false;
        $this->requiredIn = null;

        return $this;
    }

    public function sensitive(): static
    {
        $this->sensitive = true;

        return $this;
    }

    public function description(string $desc): static
    {
        $this->description = $desc;

        return $this;
    }

    public function example(string $example): static
    {
        $this->example = $example;

        return $this;
    }

    public function default(mixed $value): static
    {
        $this->default = $value;

        return $this;
    }

    public function defaultIn(string $env, mixed $value): static
    {
        $this->environmentDefaults ??= [];
        $this->environmentDefaults[$env] = $value;

        return $this;
    }

    public function validatedBy(string $rule): static
    {
        $this->validationRule = $rule;

        return $this;
    }

    public function warnIf(Closure $fn, string $message): static
    {
        $this->warnIf = $fn;
        $this->warnMessage = $message;

        return $this;
    }

    public function min(int $min): static
    {
        $this->min = $min;

        return $this;
    }

    public function max(int $max): static
    {
        $this->max = $max;

        return $this;
    }

    public function deprecated(string $message): static
    {
        $this->deprecatedMessage = $message;

        return $this;
    }

    // -------------------------------------------------------------------------
    // Query methods
    // -------------------------------------------------------------------------

    public function isRequiredIn(string $env): bool
    {
        if ($this->required) {
            return true;
        }

        if ($this->requiredIn !== null) {
            return in_array($env, $this->requiredIn, strict: true);
        }

        return false;
    }

    public function getDefaultFor(string $env): mixed
    {
        if ($this->environmentDefaults !== null && array_key_exists($env, $this->environmentDefaults)) {
            return $this->environmentDefaults[$env];
        }

        return $this->default;
    }

    public function hasDefault(): bool
    {
        return ! ($this->default instanceof NoDefault);
    }

    public function isSensitive(): bool
    {
        return $this->sensitive;
    }

    public function isDeprecated(): bool
    {
        return $this->deprecatedMessage !== null;
    }

    public function getType(): VarType
    {
        return $this->type;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function getExample(): ?string
    {
        return $this->example;
    }

    public function getDefault(): mixed
    {
        return $this->default;
    }

    public function getEnumValues(): ?array
    {
        return $this->enumValues;
    }

    public function getDeprecatedMessage(): ?string
    {
        return $this->deprecatedMessage;
    }

    public function isGloballyRequired(): bool
    {
        return $this->required;
    }

    public function getRequiredIn(): ?array
    {
        return $this->requiredIn;
    }

    // -------------------------------------------------------------------------
    // Validation
    // -------------------------------------------------------------------------

    public function validate(string $key, mixed $value, string $currentEnv): ValidationResult
    {
        $errors = [];
        $warnings = [];

        // Type validation
        $typeError = $this->validateType($key, $value);
        if ($typeError !== null) {
            $errors[] = $typeError;

            return new ValidationResult(errors: $errors, warnings: $warnings);
        }

        // Enum membership
        if ($this->type === VarType::Enum && $this->enumValues !== null) {
            if (! in_array($value, $this->enumValues, strict: true)) {
                $allowed = implode(', ', $this->enumValues);
                $errors[] = "{$key}: Value \"{$value}\" is not one of the allowed values: {$allowed}";
            }
        }

        // Numeric bounds
        if (in_array($this->type, [VarType::Integer, VarType::Float], strict: true)) {
            $numeric = (float) $value;

            if ($this->min !== null && $numeric < $this->min) {
                $errors[] = "{$key}: Value {$numeric} is less than minimum {$this->min}";
            }

            if ($this->max !== null && $numeric > $this->max) {
                $errors[] = "{$key}: Value {$numeric} is greater than maximum {$this->max}";
            }
        }

        // Custom validation rule
        if ($this->validationRule !== null && empty($errors)) {
            $validator = Validator::make(
                data: [$key => $value],
                rules: [$key => $this->validationRule],
            );

            if ($validator->fails()) {
                foreach ($validator->errors()->get($key) as $message) {
                    $errors[] = "{$key}: {$message}";
                }
            }
        }

        // warnIf closure
        if ($this->warnIf !== null) {
            $fn = $this->warnIf;
            if ($fn($value, $currentEnv) === true) {
                $warnings[] = "{$key} — {$this->warnMessage}";
            }
        }

        return new ValidationResult(errors: $errors, warnings: $warnings);
    }

    protected function validateType(string $key, mixed $value): ?string
    {
        return match ($this->type) {
            VarType::Integer => is_numeric($value) && floor((float) $value) == (float) $value
                ? null
                : "{$key}: Expected integer, got \"{$value}\"",
            VarType::Float => is_numeric($value)
                ? null
                : "{$key}: Expected float, got \"{$value}\"",
            VarType::Boolean => in_array(strtolower((string) $value), ['true', 'false', '1', '0', 'yes', 'no'], strict: true)
                ? null
                : "{$key}: Expected boolean (true/false/1/0/yes/no), got \"{$value}\"",
            VarType::Url => filter_var($value, FILTER_VALIDATE_URL) !== false
                ? null
                : "{$key}: Expected a valid URL, got \"{$value}\"",
            VarType::Email => filter_var($value, FILTER_VALIDATE_EMAIL) !== false
                ? null
                : "{$key}: Expected a valid email address, got \"{$value}\"",
            VarType::String, VarType::Enum => null,
        };
    }
}
