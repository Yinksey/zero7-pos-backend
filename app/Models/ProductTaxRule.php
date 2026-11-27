<?php

namespace App\Models;

use App\Enums\SupplyContext;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductTaxRule extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'supply_context' => SupplyContext::class,
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function taxRate(): BelongsTo
    {
        return $this->belongsTo(TaxRate::class);
    }
}
