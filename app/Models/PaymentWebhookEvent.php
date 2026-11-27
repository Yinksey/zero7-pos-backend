<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class PaymentWebhookEvent extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'processed_at' => 'datetime',
        ];
    }

    public function scopeUnprocessed(Builder $query): Builder
    {
        return $query->whereNull('processed_at');
    }

    /**
     * Records an incoming provider callback exactly once. Returns null if this event id was already
     * received (a duplicate callback), so the caller can acknowledge it and do nothing.
     */
    public static function recordOnce(string $provider, string $eventId, ?string $type, array $payload): ?static
    {
        $event = static::firstOrCreate(
            ['provider' => $provider, 'event_id' => $eventId],
            ['event_type' => $type, 'payload' => $payload],
        );

        return $event->wasRecentlyCreated ? $event : null;
    }
}
