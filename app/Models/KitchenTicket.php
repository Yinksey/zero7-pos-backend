<?php

namespace App\Models;

use App\Enums\Station;
use App\Enums\TicketStatus;
use App\Enums\TicketType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KitchenTicket extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'station' => Station::class,
            'type' => TicketType::class,
            'status' => TicketStatus::class,
            'revision' => 'integer',
            'print_attempts' => 'integer',
            'sent_at' => 'datetime',
            'started_at' => 'datetime',
            'ready_at' => 'datetime',
            'completed_at' => 'datetime',
            'allergy_acknowledged_at' => 'datetime',
            'printed_at' => 'datetime',
        ];
    }

    /** Tickets still on the board (not completed or cancelled). */
    public function scopeActive(Builder $query): Builder
    {
        return $query->whereNotIn('status', [TicketStatus::Completed->value, TicketStatus::Cancelled->value]);
    }

    public function scopeForStation(Builder $query, Station $station): Builder
    {
        return $query->where('station', $station->value);
    }

    public function needsAllergyAcknowledgement(): bool
    {
        return filled($this->order->allergy_note) && $this->allergy_acknowledged_at === null;
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function completedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'completed_by');
    }

    public function allergyAcknowledgedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'allergy_acknowledged_by');
    }
}
