<?php

namespace App\Models;

use App\Enums\Station;
use App\Enums\SupplyContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    use SoftDeletes;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'price' => 'integer',
            'station' => Station::class,
            'is_available' => 'boolean',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /** On the menu at all. */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /** On the menu and not marked sold out. */
    public function scopeAvailable(Builder $query): Builder
    {
        return $query->where('is_active', true)->where('is_available', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('name');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function taxRules(): HasMany
    {
        return $this->hasMany(ProductTaxRule::class);
    }

    public function modifierGroups(): BelongsToMany
    {
        return $this->belongsToMany(ModifierGroup::class, 'modifier_group_product')
            ->withPivot('sort_order')
            ->orderByPivot('sort_order');
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /** Product station, falling back to its category's default. */
    public function resolvedStation(): Station
    {
        return $this->station ?? $this->category->station;
    }

    /** The tax rate for a supply context (null if the matrix has no rule yet). */
    public function taxRateFor(SupplyContext $context): ?TaxRate
    {
        $this->loadMissing('taxRules.taxRate');

        return $this->taxRules
            ->first(fn (ProductTaxRule $rule) => $rule->supply_context === $context)
            ?->taxRate;
    }
}
