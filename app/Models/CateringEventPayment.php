<?php

namespace App\Models;

use App\Enums\CateringPaymentType;
use App\Enums\PaymentMethod;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CateringEventPayment extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'type' => CateringPaymentType::class,
            'method' => PaymentMethod::class,
            'amount' => 'integer',
            'received_at' => 'datetime',
        ];
    }

    public function cateringEvent(): BelongsTo
    {
        return $this->belongsTo(CateringEvent::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function businessDay(): BelongsTo
    {
        return $this->belongsTo(BusinessDay::class);
    }
}
