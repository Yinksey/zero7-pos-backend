<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Used by both payments and refunds.
 * Only Succeeded counts. Unknown (timeouts) must be reconciled with the provider; never assume success.
 */
enum PaymentStatus: string
{
    use HasOptions;

    case Pending = 'pending';
    case Succeeded = 'succeeded';
    case Failed = 'failed';
    case Unknown = 'unknown';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pending',
            self::Succeeded => 'Succeeded',
            self::Failed => 'Failed',
            self::Unknown => 'Needs reconciliation',
        };
    }

    public function countsTowardsBalance(): bool
    {
        return $this === self::Succeeded;
    }

    public function needsReconciliation(): bool
    {
        return in_array($this, [self::Pending, self::Unknown], true);
    }
}
