<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

enum OrderItemStatus: string
{
    use HasOptions;

    case Active = 'active';
    case Voided = 'voided';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Active',
            self::Voided => 'Voided',
        };
    }
}
