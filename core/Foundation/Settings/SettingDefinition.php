<?php

declare(strict_types=1);

/**
 * NOX Core
 * Purpose: Describes one setting that a module declares.
 */

namespace Nox\Core\Foundation\Settings;

use InvalidArgumentException;

final class SettingDefinition
{
    public const TYPES = ['string', 'integer', 'boolean', 'choice'];

    /**
     * To declare a setting
     *
     * @param list<string> $choices Allowed values of a "choice" setting
     */
    public function __construct(
        public readonly string $code,
        public readonly string $label,
        public readonly string $type,
        public readonly bool|int|string $default,
        public readonly string $permission,
        public readonly ?int $minimum = null,
        public readonly ?int $maximum = null,
        public readonly array $choices = [],
    ) {
        // To refuse an unknown type early
        if (! in_array($type, self::TYPES, true))
        {
            throw new InvalidArgumentException("Setting {$code} has an unknown type.");
        }

        // To refuse a default that breaks the setting's own rules
        if ($this->FindProblem($default) !== null)
        {
            throw new InvalidArgumentException("Setting {$code} has an invalid default value.");
        }
    }

    /**
     * To explain why a value is not allowed, or return null when it is
     */
    public function FindProblem(mixed $value): ?string
    {
        $isRightType = match ($this->type)
        {
            'integer' => is_int($value),
            'boolean' => is_bool($value),
            default   => is_string($value),
        };

        // To check the type before any other rule
        if (! $isRightType)
        {
            return "{$this->label} has the wrong type.";
        }

        // To check the allowed values
        if ($this->type === 'choice' && ! in_array($value, $this->choices, true))
        {
            return "{$this->label} is not one of the allowed values.";
        }

        $size = is_string($value) ? mb_strlen($value) : (int) $value;

        // To check the lower limit
        if ($this->type !== 'boolean' && $this->minimum !== null && $size < $this->minimum)
        {
            return "{$this->label} is below the minimum of {$this->minimum}.";
        }

        // To check the upper limit
        if ($this->type !== 'boolean' && $this->maximum !== null && $size > $this->maximum)
        {
            return "{$this->label} is above the maximum of {$this->maximum}.";
        }

        return null;
    }
}
