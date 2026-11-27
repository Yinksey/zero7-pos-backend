<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

enum StockMovementType: string
{
    use HasOptions;

    case Opening = 'opening';
    case Delivery = 'delivery';
    case Waste = 'waste';
    case StaffMeal = 'staff_meal';
    case StocktakeAdjustment = 'stocktake_adjustment';
    case SaleDeduction = 'sale_deduction';
    case Reversal = 'reversal';

    public function label(): string
    {
        return match ($this) {
            self::Opening => 'Opening balance',
            self::Delivery => 'Delivery',
            self::Waste => 'Waste',
            self::StaffMeal => 'Staff meal',
            self::StocktakeAdjustment => 'Stocktake adjustment',
            self::SaleDeduction => 'Sale deduction',
            self::Reversal => 'Reversal',
        };
    }

    /** Movements that may only ever reduce stock (the prototype enforced this for waste and staff meals). */
    public function mustReduceStock(): bool
    {
        return in_array($this, [self::Waste, self::StaffMeal, self::SaleDeduction], true);
    }
}
