<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class BusinessDay extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'business_date' => 'date:Y-m-d',
            'opened_at' => 'datetime',
            'closed_at' => 'datetime',
        ];
    }

    /**
     * The trading date (Y-m-d, local time) a moment belongs to.
     * Uses calendar arithmetic on the local clock, so DST changes can't shift the day.
     */
    public static function dateFor(?CarbonInterface $at = null): string
    {
        $local = ($at ? Carbon::instance($at) : Carbon::now())
            ->setTimezone(config('pos.timezone'));

        if ($local->hour < (int) config('pos.business_day_cutoff_hour')) {
            $local = $local->copy()->subDay();
        }

        return $local->toDateString();
    }

    /** The business day for "now", created on first use. */
    public static function current(?User $openedBy = null): static
    {
        return static::firstOrCreate(
            ['business_date' => static::dateFor()],
            [
                'opened_at' => now(),
                'opened_by' => $openedBy?->id ?? auth()->id(),
            ],
        );
    }

    public function isClosed(): bool
    {
        return $this->closed_at !== null;
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function refunds(): HasMany
    {
        return $this->hasMany(Refund::class);
    }

    public function cashSessions(): HasMany
    {
        return $this->hasMany(CashSession::class);
    }

    public function opener(): BelongsTo
    {
        return $this->belongsTo(User::class, 'opened_by');
    }

    public function closer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'closed_by');
    }
}
