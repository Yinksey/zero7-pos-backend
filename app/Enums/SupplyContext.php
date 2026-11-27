<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * The context a product is supplied in. Drives which tax rate applies (product_tax_rules).
 */
enum SupplyContext: string
{
    use HasOptions;

    case DineIn = 'dine_in';
    case Takeaway = 'takeaway';
    case Catering = 'catering';

    public function label(): string
    {
        return match ($this) {
            self::DineIn => 'Eat-in',
            self::Takeaway => 'Takeaway',
            self::Catering => 'Catering',
        };
    }
}
