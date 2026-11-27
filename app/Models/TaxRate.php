<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TaxRate extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'rate_bps' => 'integer',
            'is_active' => 'boolean',
            'approved_at' => 'datetime',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /** 2000 bps => 20.0 */
    public function percent(): float
    {
        return $this->rate_bps / 100;
    }

    public function productRules(): HasMany
    {
        return $this->hasMany(ProductTaxRule::class);
    }
}
