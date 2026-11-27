<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

enum Channel: string
{
    use HasOptions;

    case DineIn = 'dine_in';
    case Collection = 'collection';
    case Delivery = 'delivery';
    case Telephone = 'telephone';

    public function label(): string
    {
        return match ($this) {
            self::DineIn => 'Dine-in',
            self::Collection => 'Collection',
            self::Delivery => 'Delivery',
            self::Telephone => 'Telephone',
        };
    }

    public function requiresTable(): bool
    {
        return $this === self::DineIn;
    }

    /** Which tax column applies to orders on this channel. */
    public function supplyContext(): SupplyContext
    {
        return $this === self::DineIn ? SupplyContext::DineIn : SupplyContext::Takeaway;
    }
}
