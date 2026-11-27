<?php

namespace App\Models;

use App\Enums\CateringPaymentType;
use App\Enums\CateringStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class CateringEvent extends Model
{
    use SoftDeletes;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'status' => CateringStatus::class,
            'event_date' => 'date:Y-m-d',
            'guests' => 'integer',
            'price_per_head' => 'integer',
            'planned_deposit' => 'integer',
        ];
    }

    /** Quote estimate in pence. */
    public function estimatedTotal(): int
    {
        return $this->guests * $this->price_per_head;
    }

    /** Net money actually received (deposits + balance - refunds), in pence. Planned deposit is NOT included. */
    public function receivedTotal(): int
    {
        $in = (int) $this->payments()
            ->whereIn('type', [CateringPaymentType::Deposit->value, CateringPaymentType::Balance->value])
            ->sum('amount');

        $out = (int) $this->payments()
            ->where('type', CateringPaymentType::Refund->value)
            ->sum('amount');

        return $in - $out;
    }

    public function outstandingBalance(): int
    {
        return max(0, $this->estimatedTotal() - $this->receivedTotal());
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function finalOrder(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'final_order_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(CateringEventPayment::class);
    }
}
