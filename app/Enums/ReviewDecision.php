<?php

namespace App\Enums;

enum ReviewDecision: string
{
    case APPROVE = 'approve';
    case REJECT = 'reject';
    case NEED_INFO = 'need_info';

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
