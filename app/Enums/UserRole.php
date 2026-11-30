<?php

namespace App\Enums;

enum UserRole: string
{
    case BENEFICIARY = 'beneficiary';
    case DONOR = 'donor';
    case ORGANIZATION = 'organization';
    case ADMIN = 'admin';

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
