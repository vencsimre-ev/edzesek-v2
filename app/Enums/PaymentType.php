<?php

namespace App\Enums;

enum PaymentType: string
{
    case Single = 'single';
    case Pass = 'pass';
    case Carryover = 'carryover';

    public function label(): string
    {
        return match ($this) {
            self::Single => 'Egyszeri befizetés',
            self::Pass => 'Tízalkalmas bérlet',
            self::Carryover => 'Korábbról hozott alkalmak',
        };
    }
}
