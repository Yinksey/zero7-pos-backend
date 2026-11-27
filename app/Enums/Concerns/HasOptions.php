<?php

namespace App\Enums\Concerns;

/**
 * Helpers for backed enums that define a label() method.
 */
trait HasOptions
{
    /** @return array<int, string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    /** @return array<string, string> value => label, handy for selects / API responses */
    public static function options(): array
    {
        $options = [];

        foreach (self::cases() as $case) {
            $options[$case->value] = $case->label();
        }

        return $options;
    }
}
