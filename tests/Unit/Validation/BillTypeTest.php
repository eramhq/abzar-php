<?php

declare(strict_types=1);

namespace Eram\Abzar\Tests\Unit\Validation;

use Eram\Abzar\Validation\BillType;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class BillTypeTest extends TestCase
{
    /** @return iterable<string, array{int, BillType}> */
    public static function typeDigits(): iterable
    {
        yield '0 -> other'    => [0, BillType::OTHER];
        yield '1 -> water'    => [1, BillType::WATER];
        yield '2 -> electric' => [2, BillType::ELECTRIC];
        yield '3 -> gas'      => [3, BillType::GAS];
        yield '4 -> phone'    => [4, BillType::PHONE];
        yield '5 -> mobile'   => [5, BillType::MOBILE];
        yield '6 -> tax'      => [6, BillType::TAX];
        yield '7 -> other'    => [7, BillType::OTHER];
        yield '8 -> services' => [8, BillType::SERVICES];
        yield '9 -> passport' => [9, BillType::PASSPORT];
        yield '-1 -> other'   => [-1, BillType::OTHER];
        yield '10 -> other'   => [10, BillType::OTHER];
    }

    #[DataProvider('typeDigits')]
    public function test_from_type_digit_maps_all_digits(int $digit, BillType $expected): void
    {
        self::assertSame($expected, BillType::fromTypeDigit($digit));
    }
}
