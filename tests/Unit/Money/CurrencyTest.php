<?php

declare(strict_types=1);

namespace Eram\Abzar\Tests\Unit\Money;

use Eram\Abzar\Exception\FormatException;
use Eram\Abzar\Exception\MoneyException;
use Eram\Abzar\Money\Amount;
use Eram\Abzar\Money\Currency;
use Eram\Abzar\Money\Unit;
use Eram\Abzar\Validation\ErrorCode;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class CurrencyTest extends TestCase
{
    public function test_format_default_toman_persian_digits(): void
    {
        self::assertSame('۱،۲۳۴ تومان', Currency::format(1234));
    }

    public function test_format_rial_ascii_digits(): void
    {
        self::assertSame(
            '12,340 ریال',
            Currency::format(12340, Unit::RIAL, persianDigits: false, separator: ','),
        );
    }

    public function test_format_without_unit(): void
    {
        self::assertSame('۱،۰۰۰', Currency::format(1000, withUnit: false));
    }

    public function test_format_zero(): void
    {
        self::assertSame('۰ تومان', Currency::format(0));
    }

    public function test_format_negative(): void
    {
        self::assertSame('-۱،۲۳۴ تومان', Currency::format(-1234));
    }

    public function test_format_custom_separator(): void
    {
        self::assertSame('1,000 تومان', Currency::format(1000, persianDigits: false, separator: ','));
    }

    public function test_convert_toman_to_rial(): void
    {
        self::assertSame(12340, Currency::convert(1234, Unit::TOMAN, Unit::RIAL));
    }

    public function test_convert_rial_to_toman_integer(): void
    {
        self::assertSame(1234, Currency::convert(12340, Unit::RIAL, Unit::TOMAN));
    }

    public function test_convert_rial_to_toman_non_multiple_yields_float(): void
    {
        self::assertSame(123.5, Currency::convert(1235, Unit::RIAL, Unit::TOMAN));
    }

    public function test_convert_same_unit_identity(): void
    {
        self::assertSame(42, Currency::convert(42, Unit::TOMAN, Unit::TOMAN));
    }

    public function test_format_accepts_amount(): void
    {
        $amount = \Eram\Abzar\Money\Amount::fromToman(1234);
        self::assertSame('۱،۲۳۴ تومان', Currency::format($amount));
        self::assertSame('۱۲،۳۴۰ ریال', Currency::format($amount, Unit::RIAL));
    }

    public function test_format_amount_keeps_sub_toman_rials(): void
    {
        // 12,345 rials is 1,234.5 toman — never silently truncated.
        $amount = \Eram\Abzar\Money\Amount::fromRials(12345);
        self::assertSame('1,234.5 تومان', Currency::format($amount, persianDigits: false, separator: ','));
    }

    public function test_convert_toman_float_to_rial(): void
    {
        self::assertSame(15.0, Currency::convert(1.5, Unit::TOMAN, Unit::RIAL));
    }

    /**
     * @return iterable<string, array{int, int|float}>
     */
    public static function rialToToman(): iterable
    {
        yield 'multiple of 10 stays int' => [30, 3];
        yield 'zero stays int'           => [0, 0];
        yield 'multiple of 9 only'       => [18, 1.8];
        yield 'multiple of 11 only'      => [22, 2.2];
    }

    #[DataProvider('rialToToman')]
    public function test_convert_rial_to_toman_keeps_type(int $rials, int|float $expected): void
    {
        self::assertSame($expected, Currency::convert($rials, Unit::RIAL, Unit::TOMAN));
    }

    /** @return iterable<string, array{string, Unit, int}> */
    public static function parseCases(): iterable
    {
        yield 'persian toman'              => ['۱،۲۳۴ تومان', Unit::TOMAN, 12_340];
        yield 'persian toman remainder'    => ['۱،۲۳۴.۵ تومان', Unit::TOMAN, 12_345];
        yield 'arabic decimal separator'   => ['۱،۲۳۴٫۵ تومان', Unit::TOMAN, 12_345];
        yield 'colloquial toman'           => ['۵۰,۰۰۰ تومن', Unit::TOMAN, 500_000];
        yield 'persian rial overrides def' => ['۱۲،۳۴۰ ریال', Unit::TOMAN, 12_340];
        yield 'arabic yeh rial'            => ['۵۰۰ ريال', Unit::TOMAN, 500];
        yield 'english toman'              => ['120,000 Toman', Unit::RIAL, 1_200_000];
        yield 'english irr leading'        => ['IRR 250 000', Unit::TOMAN, 250_000];
        yield 'bare digits default toman'  => ['۱۲۰،۰۰۰', Unit::TOMAN, 1_200_000];
        yield 'bare digits default rial'   => ['۱۲۰،۰۰۰', Unit::RIAL, 120_000];
        yield 'leading plus'               => ['+500 تومان', Unit::TOMAN, 5_000];
        yield 'negative zero'              => ['-0 تومان', Unit::TOMAN, 0];
        yield 'negative zero rial'         => ['-0 ریال', Unit::RIAL, 0];
        yield 'trailing zero fraction'     => ['100.00 ریال', Unit::RIAL, 100];
    }

    #[DataProvider('parseCases')]
    public function test_parse_valid_inputs(string $input, Unit $defaultUnit, int $expectedRials): void
    {
        self::assertSame($expectedRials, Currency::parse($input, $defaultUnit)->inRials());
    }

    public function test_parse_round_trips_currency_format(): void
    {
        foreach ([0, 5, 10, 12_345, 1_200_000] as $rials) {
            $amount = Amount::fromRials($rials);
            self::assertTrue(Currency::parse(Currency::format($amount, Unit::TOMAN))->equals($amount));
            self::assertTrue(Currency::parse(Currency::format($amount, Unit::RIAL))->equals($amount));
        }
    }

    public function test_parse_rejects_invalid_and_sub_rial_inputs(): void
    {
        foreach (['', '   ', 'تومان', 'abc', '10.5 ریال', '10.25 تومان'] as $bad) {
            try {
                Currency::parse($bad);
                self::fail("Expected FormatException for '{$bad}'");
            } catch (FormatException $e) {
                self::assertSame(ErrorCode::CURRENCY_INVALID_FORMAT, $e->errorCode());
            }
        }
    }

    public function test_parse_rejects_negative_and_overflow(): void
    {
        foreach (['-500 تومان', '-1 ریال'] as $neg) {
            try {
                Currency::parse($neg);
                self::fail("Expected MoneyException for '{$neg}'");
            } catch (MoneyException $e) {
                self::assertSame(ErrorCode::AMOUNT_NEGATIVE, $e->errorCode());
            }
        }

        try {
            Currency::parse('999999999999999999999 ریال');
            self::fail('Expected MoneyException on overflow');
        } catch (MoneyException $e) {
            self::assertSame(ErrorCode::AMOUNT_OVERFLOW, $e->errorCode());
        }
    }
}
