<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

enum CateringStatus: string
{
    use HasOptions;

    case Enquiry = 'enquiry';
    case QuoteSent = 'quote_sent';
    case Confirmed = 'confirmed';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Enquiry => 'Enquiry',
            self::QuoteSent => 'Quote sent',
            self::Confirmed => 'Confirmed',
            self::Completed => 'Completed',
            self::Cancelled => 'Cancelled',
        };
    }
}
