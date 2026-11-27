<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

enum TicketType: string
{
    use HasOptions;

    case New = 'new';
    case Amendment = 'amendment';
    case Cancellation = 'cancellation';
    case Reprint = 'reprint';

    public function label(): string
    {
        return match ($this) {
            self::New => 'New',
            self::Amendment => 'Amendment',
            self::Cancellation => 'Cancellation',
            self::Reprint => 'Reprint',
        };
    }
}
