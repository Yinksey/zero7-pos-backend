<?php

namespace App\Models;

use App\Enums\OrderItemStatus;
use App\Enums\Station;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OrderItem extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'station' => Station::class,
            'status' => OrderItemStatus::class,
            'base_price' => 'integer',
            'modifiers_total' => 'integer',
            'unit_price' => 'integer',
            'quantity' => 'integer',
            'tax_rate_bps' => 'integer',
            'line_amount' => 'integer',
            'discount_amount' => 'integer',
            'gross_amount' => 'integer',
            'vat_amount' => 'integer',
            'net_amount' => 'integer',
            'sent_at' => 'datetime',
            'voided_at' => 'datetime',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', OrderItemStatus::Active->value);
    }

    public function isVoided(): bool
    {
        return $this->status === OrderItemStatus::Voided;
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(KitchenTicket::class, 'kitchen_ticket_id');
    }

    public function taxRate(): BelongsTo
    {
        return $this->belongsTo(TaxRate::class);
    }

    public function modifiers(): HasMany
    {
        return $this->hasMany(OrderItemModifier::class);
    }

    public function voider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'voided_by');
    }
}
