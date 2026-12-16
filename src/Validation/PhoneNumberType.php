<?php

declare(strict_types=1);

namespace Eram\Abzar\Validation;

enum PhoneNumberType: string
{
    case MOBILE   = 'mobile';
    case LANDLINE = 'landline';

    public function persianName(): string
    {
        return match ($this) {
            self::MOBILE   => 'موبایل',
            self::LANDLINE => 'تلفن ثابت',
        };
    }
}
