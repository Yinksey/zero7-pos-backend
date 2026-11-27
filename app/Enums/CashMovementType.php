<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

enum CashMovementType: string
{
    use HasOptions;

    case PayIn = 'pay_in';
    case PayOut = 'pay_out';
    case Drop = 'drop';
    case Adjustment = 'adjustment';

    public function label(): string
    {
        return match ($this) {
            self::PayIn => 'Cash in',
            self::PayOut => 'Cash out',
            self::Drop => 'Safe drop',
            self::Adjustment => 'Adjustment',
        };
    }
}
