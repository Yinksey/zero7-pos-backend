<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

enum Station: string
{
    use HasOptions;

    case Kitchen = 'kitchen';
    case Bar = 'bar';

    public function label(): string
    {
        return match ($this) {
            self::Kitchen => 'Kitchen',
            self::Bar => 'Bar',
        };
    }
}
