<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;

class Customer extends Model
{
    use SoftDeletes;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'marketing_opt_in' => 'boolean',
            'marketing_opt_in_at' => 'datetime',
            'marketing_opted_out_at' => 'datetime',
            'anonymised_at' => 'datetime',
        ];
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function cateringEvents(): HasMany
    {
        return $this->hasMany(CateringEvent::class);
    }

    public function isAnonymised(): bool
    {
        return $this->anonymised_at !== null;
    }

    /**
     * Privacy erasure: strips personal data from the profile AND the name snapshots on their
     * orders and events, while keeping the financial records themselves intact.
     */
    public function anonymise(): void
    {
        DB::transaction(function () {
            $this->orders()->update(['customer_name' => null]);
            $this->cateringEvents()->update(['customer_name' => null]);

            $this->forceFill([
                'name' => 'Anonymised guest',
                'email' => null,
                'phone' => null,
                'notes' => null,
                'marketing_opt_in' => false,
                'marketing_opted_out_at' => now(),
                'marketing_consent_source' => null,
                'marketing_consent_evidence' => null,
                'anonymised_at' => now(),
            ])->save();
        });
    }
}
