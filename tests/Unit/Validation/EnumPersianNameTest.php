<?php

declare(strict_types=1);

namespace Eram\Abzar\Tests\Unit\Validation;

use Eram\Abzar\Validation\BillType;
use Eram\Abzar\Validation\PhoneNumberType;
use Eram\Abzar\Validation\PlateType;
use PHPUnit\Framework\TestCase;

final class EnumPersianNameTest extends TestCase
{
    public function test_bill_type_persian_names(): void
    {
        self::assertSame('آب', BillType::WATER->persianName());
        self::assertSame('برق', BillType::ELECTRIC->persianName());
        self::assertSame('گاز', BillType::GAS->persianName());
        self::assertSame('تلفن ثابت', BillType::PHONE->persianName());
        self::assertSame('تلفن همراه', BillType::MOBILE->persianName());
        self::assertSame('مالیات', BillType::TAX->persianName());
        self::assertSame('عوارض شهرداری', BillType::SERVICES->persianName());
        self::assertSame('گذرنامه', BillType::PASSPORT->persianName());
        self::assertSame('سایر', BillType::OTHER->persianName());

        foreach (BillType::cases() as $case) {
            self::assertNotSame('', $case->persianName());
        }
    }

    public function test_plate_type_persian_names_and_removed_deprecated_cases(): void
    {
        self::assertSame('شخصی', PlateType::PRIVATE->persianName());
        self::assertSame('تاکسی', PlateType::TAXI->persianName());
        self::assertSame('عمومی', PlateType::PUBLIC->persianName());
        self::assertSame('پلیس', PlateType::POLICE->persianName());
        self::assertSame('دولتی', PlateType::GOVERNMENT->persianName());
        self::assertSame('کشاورزی', PlateType::AGRICULTURAL->persianName());
        self::assertSame('معلولین', PlateType::DISABLED->persianName());
        self::assertSame('نظامی', PlateType::MILITARY->persianName());
        self::assertSame('دیپلماتیک', PlateType::DIPLOMATIC->persianName());
        self::assertSame('گذر موقت', PlateType::TEMPORARY->persianName());
        self::assertSame('سایر', PlateType::OTHER->persianName());

        $names = array_map(static fn (PlateType $c): string => $c->name, PlateType::cases());
        self::assertNotContains('GOVERNMENT_CIV', $names);
        self::assertNotContains('RENTAL', $names);
    }

    public function test_phone_number_type_persian_names(): void
    {
        self::assertSame('موبایل', PhoneNumberType::MOBILE->persianName());
        self::assertSame('تلفن ثابت', PhoneNumberType::LANDLINE->persianName());
    }
}
