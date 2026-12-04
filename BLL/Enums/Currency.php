<?php

namespace BLL\Enums;

enum Currency: string
{
    case YER = 'YER';
    case SAR = 'SAR';
    case USD = 'USD';

    public function symbol(): string
    {
        return match ($this) {
            self::YER => 'ر.ي',
            self::SAR => 'ر.س',
            self::USD => '$',
        };
    }
}
