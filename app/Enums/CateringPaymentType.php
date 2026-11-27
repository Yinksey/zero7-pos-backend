<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

enum CateringPaymentType: string
{
    use HasOptions;

    case Deposit = 'deposit';
    case Balance = 'balance';
    case Refund = 'refund';

    public function label(): string
    {
        return match ($this) {
            self::Deposit => 'Deposit',
            self::Balance => 'Final balance',
            self::Refund => 'Refund',
        };
    }
}
