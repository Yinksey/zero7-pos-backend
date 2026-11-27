<?php

namespace App\Models;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CashSession extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'opening_float' => 'integer',
            'expected_amount' => 'integer',
            'counted_amount' => 'integer',
            'variance' => 'integer',
            'opened_at' => 'datetime',
            'closed_at' => 'datetime',
        ];
    }

    public function isOpen(): bool
    {
        return $this->closed_at === null;
    }

    /**
     * What should be in the drawer right now (pence):
     * opening float + cash sales (net of change) - cash refunds + manual cash movements.
     */
    public function expectedAmount(): int
    {
        $cashIn = (int) $this->payments()
            ->where('method', PaymentMethod::Cash->value)
            ->where('status', PaymentStatus::Succeeded->value)
            ->sum('amount');

        $cashOut = (int) $this->refunds()
            ->where('method', PaymentMethod::Cash->value)
            ->where('status', PaymentStatus::Succeeded->value)
            ->sum('amount');

        $movements = (int) $this->movements()->sum('amount');

        return $this->opening_float + $cashIn - $cashOut + $movements;
    }

    public function businessDay(): BelongsTo
    {
        return $this->belongsTo(BusinessDay::class);
    }

    public function opener(): BelongsTo
    {
        return $this->belongsTo(User::class, 'opened_by');
    }

    public function closer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'closed_by');
    }

    public function movements(): HasMany
    {
        return $this->hasMany(CashMovement::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function refunds(): HasMany
    {
        return $this->hasMany(Refund::class);
    }
}
