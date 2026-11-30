<?php

namespace App\Enums;

enum SupportType: string
{
    case FINANCIAL = 'financial';
    case GOODS = 'goods';
    case SERVICE = 'service';

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
