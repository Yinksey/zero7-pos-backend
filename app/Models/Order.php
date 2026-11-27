<?php

namespace App\Models;

use App\Enums\Channel;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    use HasUuids;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'channel' => Channel::class,
            'status' => OrderStatus::class,
            'guests' => 'integer',
            'discount_bps' => 'integer',
            'service_charge_bps' => 'integer',
            'subtotal_amount' => 'integer',
            'discount_amount' => 'integer',
            'service_charge_amount' => 'integer',
            'service_charge_vat_amount' => 'integer',
            'total_gross' => 'integer',
            'total_vat' => 'integer',
            'total_net' => 'integer',
            'version' => 'integer',
            'closed_at' => 'datetime',
            'voided_at' => 'datetime',
        ];
    }

    /** The uuid column is not the primary key; HasUuids fills it only when the client didn't send one. */
    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    /* ------------------------------------------------------------------ */
    /* Scopes                                                              */
    /* ------------------------------------------------------------------ */

    public function scopeOpen(Builder $query): Builder
    {
        return $query->where('status', OrderStatus::Open->value);
    }

    /** Adds paid_total and refunded_total (succeeded only) so lists avoid N+1 queries. */
    public function scopeWithPaymentTotals(Builder $query): Builder
    {
        return $query
            ->withSum(['payments as paid_total' => fn ($q) => $q->where('status', PaymentStatus::Succeeded->value)], 'amount')
            ->withSum(['refunds as refunded_total' => fn ($q) => $q->where('status', PaymentStatus::Succeeded->value)], 'amount');
    }

    /* ------------------------------------------------------------------ */
    /* Money helpers (pence)                                               */
    /* ------------------------------------------------------------------ */

    public function paidAmount(): int
    {
        if (array_key_exists('paid_total', $this->attributes)) {
            return (int) $this->attributes['paid_total'];
        }

        return (int) $this->payments()->succeeded()->sum('amount');
    }

    public function refundedAmount(): int
    {
        if (array_key_exists('refunded_total', $this->attributes)) {
            return (int) $this->attributes['refunded_total'];
        }

        return (int) $this->refunds()->succeeded()->sum('amount');
    }

    public function refundableAmount(): int
    {
        return max(0, $this->paidAmount() - $this->refundedAmount());
    }

    public function balanceDue(): int
    {
        return max(0, $this->total_gross - $this->paidAmount());
    }

    public function isOpen(): bool
    {
        return $this->status === OrderStatus::Open;
    }

    /* ------------------------------------------------------------------ */
    /* Numbering and concurrency                                           */
    /* ------------------------------------------------------------------ */

    /**
     * Next human order number. MUST be called inside DB::transaction() so the lock is held until
     * the order row is inserted. The unique index is the final safety net: retry on a duplicate.
     */
    public static function nextNumber(): int
    {
        $current = (int) static::query()->lockForUpdate()->max('order_number');

        return max((int) config('pos.order_number_start'), $current) + 1;
    }

    /**
     * Optimistic-locking update. Succeeds only if nobody changed the order since $expectedVersion.
     * Pass raw scalar values (not enums/Carbon). Returns false when the order is stale; the caller
     * should reload and ask the user to review. Refreshes the model on success.
     */
    public function updateIfVersion(int $expectedVersion, array $attributes): bool
    {
        $affected = static::query()
            ->whereKey($this->getKey())
            ->where('version', $expectedVersion)
            ->update([...$attributes, 'version' => $expectedVersion + 1, 'updated_at' => now()]);

        if ($affected === 0) {
            return false;
        }

        $this->refresh();

        return true;
    }

    /* ------------------------------------------------------------------ */
    /* Relations                                                           */
    /* ------------------------------------------------------------------ */

    public function businessDay(): BelongsTo
    {
        return $this->belongsTo(BusinessDay::class);
    }

    public function diningTable(): BelongsTo
    {
        return $this->belongsTo(DiningTable::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function voider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'voided_by');
    }

    public function discountApprover(): BelongsTo
    {
        return $this->belongsTo(User::class, 'discount_approved_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function activeItems(): HasMany
    {
        return $this->hasMany(OrderItem::class)->where('status', 'active');
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(KitchenTicket::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function refunds(): HasMany
    {
        return $this->hasMany(Refund::class);
    }

    public function tips(): HasMany
    {
        return $this->hasMany(Tip::class);
    }

    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }
}
