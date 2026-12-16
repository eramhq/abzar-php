<?php

declare(strict_types=1);

namespace Eram\Abzar\Tests\Unit\Fixtures;

use Eram\Abzar\Data\DataSources;
use Eram\Abzar\Validation\BillId;
use Eram\Abzar\Validation\CardNumber;
use Eram\Abzar\Validation\NationalId;
use Eram\Abzar\Validation\PlateNumber;
use Eram\Abzar\Validation\PlateType;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Contract parity tests for the four lookup/extraction specs plus bill amounts:
 * extractCardNumber.spec.ts, getBankNameFromCardNumber.spec.ts,
 * getPlaceByIranNationalId.spec.ts, numberplate.spec.ts, and bill.spec.ts:5-27.
 */
final class LookupAndExtractionContractTest extends PersianToolsFixtureTestCase
{
    /** @param list<string> $expected */
    #[DataProvider('extractCardVectors')]
    public function test_extract_card_number_parity(string $text, array $expected): void
    {
        $found = array_map(
            static fn (CardNumber $card): string => $card->value(),
            CardNumber::extractAll($text),
        );

        self::assertSame($expected, $found);
    }

    /** @return iterable<string, array{string, list<string>}> */
    public static function extractCardVectors(): iterable
    {
        yield 'extractCardNumber.spec.ts:13 plain' => [
            'Card number: 6037701689095443',
            ['6037701689095443'],
        ];
        yield 'extractCardNumber.spec.ts:14 dashes' => [
            'Card: 6037-7016-8909-5443',
            ['6037701689095443'],
        ];
        yield 'extractCardNumber.spec.ts:15 spaces' => [
            'Card: 6037 7016 8909 5443',
            ['6037701689095443'],
        ];
        yield 'extractCardNumber.spec.ts:16 persian digits' => [
            'کارت ۶۰۳۷۷۰۱۶۸۹۰۹۵۴۴۳',
            ['6037701689095443'],
        ];
        yield 'extractCardNumber.spec.ts:17 arabic digits' => [
            'کارت ٦٠٣٧٧٠١٦٨٩٠٩٥٤٤٣',
            ['6037701689095443'],
        ];
        yield 'extractCardNumber.spec.ts:18 invalid checksum skipped' => [
            'Invalid: 1234567890123456',
            [],
        ];
        yield 'extractCardNumber.spec.ts:20-25 multiple cards' => [
            "شماره کارتم رو برات نوشتم:\n6219-8610-3452-9007\nاینم یه شماره کارت دیگه ای که دارم\n5022291070873466\n۵۰۲۲۲۹۱۰۸۱۸۷۳۴۶۶\n۵۰۲۲-۲۹۱۰-۷۰۸۷-۳۴۶۶",
            ['6219861034529007', '5022291070873466', '5022291070873466'],
        ];
    }

    #[DataProvider('bankNameVectors')]
    public function test_get_bank_name_from_card_number_parity(string $input, ?string $expected): void
    {
        $bin = strlen($input) >= 6 ? substr($input, 0, 6) : null;
        if (strlen($input) === 16) {
            self::assertSame($expected, CardNumber::from($input)->bank());
        } else {
            self::assertSame($expected, $bin !== null ? (DataSources::cardBanks()[$bin] ?? null) : null);
        }
    }

    /** @return iterable<string, array{string, ?string}> */
    public static function bankNameVectors(): iterable
    {
        yield 'getBankNameFromCardNumber.spec.ts:5'  => ['6037701689095443', 'بانک کشاورزی'];
        yield 'getBankNameFromCardNumber.spec.ts:6'  => ['6219861034529007', 'بانک سامان'];
        yield 'getBankNameFromCardNumber.spec.ts:9'  => ['610433', 'بانک ملت'];
        yield 'getBankNameFromCardNumber.spec.ts:10' => ['50222919', 'بانک پاسارگاد'];
        yield 'getBankNameFromCardNumber.spec.ts:12' => ['50222', null];
        yield 'getBankNameFromCardNumber.spec.ts:13' => ['999999', null];
    }

    #[DataProvider('nationalIdPlaceVectors')]
    public function test_get_place_by_iran_national_id_parity(string $id, string $expectedCity, ?string $expectedProvince): void
    {
        $ni = NationalId::from($id);
        self::assertSame($expectedCity, $ni->city());
        if ($expectedProvince !== null) {
            self::assertSame($expectedProvince, $ni->province());
        }
    }

    /** @return iterable<string, array{string, string, ?string}> */
    public static function nationalIdPlaceVectors(): iterable
    {
        yield 'getPlaceByIranNationalId.spec.ts:5'     => ['0499370899', 'شهرری', null];
        yield 'getPlaceByIranNationalId.spec.ts:6'     => ['0790419904', 'سبزوار', null];
        yield 'getPlaceByIranNationalId.spec.ts:7'     => ['0084575948', 'تهران مرکزی', null];
        yield 'getPlaceByIranNationalId.spec.ts:8'     => ['0060495219', 'تهران مرکزی', null];
        yield 'getPlaceByIranNationalId.spec.ts:9'     => ['0671658506', 'بجنورد', null];
        yield 'getPlaceByIranNationalId.spec.ts:11'    => ['0643005846', 'بیرجند', null];
        yield 'getPlaceByIranNationalId.spec.ts:12'    => ['0906582709', 'کاشمر', null];
        yield 'getPlaceByIranNationalId.spec.ts:13'    => ['0451727304', 'شمیران', null];
        yield 'getPlaceByIranNationalId.spec.ts:14'    => ['0371359058', 'قم', null];
        yield 'getPlaceByIranNationalId.spec.ts:15'    => ['5049478618', 'پارس آباد', null];
        yield 'getPlaceByIranNationalId.spec.ts:16'    => ['2110990147', 'گرگان', null];
        yield 'getPlaceByIranNationalId.spec.ts:21-22' => ['2540201288', 'استهبان', 'فارس'];
    }

    public function test_get_place_invalid_ids_rejected(): void
    {
        // getPlaceByIranNationalId.spec.ts:25-26
        self::assertFalse(NationalId::validate('008454594')->isValid());
        self::assertFalse(NationalId::validate('8881234567')->isValid());
    }

    public function test_numberplate_car_parity(): void
    {
        // numberplate.spec.ts:41-62, 127-148, 281-297, 318
        $plate = PlateNumber::from('12ب145-47');
        self::assertSame('12', $plate->twoDigit());
        self::assertSame('ب', $plate->letter());
        self::assertSame('145', $plate->threeDigit());
        self::assertSame('47', $plate->cityCode());
        self::assertSame('مرکزی', $plate->province());
        self::assertSame(PlateType::PRIVATE, $plate->type());
        self::assertSame('شخصی', $plate->type()->persianName());

        // numberplate.spec.ts:215-235 — unknown letter 'g' yields warning (not strictly valid)
        $unknownLetter = PlateNumber::validate('12g451-47');
        self::assertTrue($unknownLetter->isValid());
        self::assertFalse($unknownLetter->isStrictlyValid());

        // Unassigned code 01 yields warning + null province (numberplate.spec.ts:65-83)
        $unknownProvince = PlateNumber::validate('12الف451-01');
        self::assertTrue($unknownProvince->isValid());
        self::assertFalse($unknownProvince->isStrictlyValid());
        $vo = PlateNumber::from('12الف451-01');
        self::assertSame(PlateType::GOVERNMENT, $vo->type());
        self::assertSame('دولتی', $vo->type()->persianName());
        self::assertNull($vo->province());
    }

    #[DataProvider('billAmountVectors')]
    public function test_bill_amount_parity(string $billId, string $paymentId, int $expectedRials, int $expectedToman): void
    {
        $bill = BillId::from($billId, $paymentId);
        $amount = $bill->amount();

        self::assertNotNull($amount);
        self::assertSame($expectedRials, $amount->inRials());
        self::assertSame($expectedToman, $amount->inToman());
    }

    /** @return iterable<string, array{string, string, int, int}> */
    public static function billAmountVectors(): iterable
    {
        yield 'bill.spec.ts:6-9'   => ['1117753200140', '12070160', 120_000, 12_000];
        yield 'bill.spec.ts:10-13' => ['1177809000142', '570108', 5_000, 500];
        yield 'bill.spec.ts:30'    => ['7748317800142', '1770160', 17_000, 1_700];
        yield 'bill.spec.ts:35'    => ['2050327604613', '1070189', 10_000, 1_000];
    }

    #[DataProvider('divergences')]
    public function test_divergence(string $api, string $input, mixed $upstream, mixed $abzar, string $reason): void
    {
        $actual = match ($api) {
            'getPlaceByIranNationalId' => NationalId::validate($input)->isValid(),
            'numberplate'              => PlateNumber::from($input)->province(),
            'billAmount'               => BillId::tryFrom(...explode(':', $input, 2)),
            default                    => throw new \InvalidArgumentException("Unknown API {$api}"),
        };

        self::assertDivergence($upstream, $abzar, $actual, $reason);
    }

    /** @return iterable<string, array{string, string, mixed, mixed, string}> */
    public static function divergences(): iterable
    {
        yield 'getPlaceByIranNationalId.spec.ts:18' => [
            'getPlaceByIranNationalId',
            '0084545943',
            true,
            false,
            '0084545943 fails the mod-11 checksum; upstream looks up the 3-digit prefix without verifying the checksum, whereas abzar validates first.',
        ];
        yield 'numberplate.spec.ts:240-257' => [
            'numberplate',
            '12الف451-50',
            null,
            'تهران',
            'City code 50 is assigned to Tehran in abzar\'s PlateCodes table (cross-checked against fa.wikipedia), whereas upstream omits 50.',
        ];
        yield 'bill.spec.ts:14-17' => [
            'billAmount',
            '1117753200140:1770165',
            17_000,
            null,
            '1770165 fails the payment cross-checksum against 1117753200140; upstream computes the amount without verifying the pair, whereas BillId::tryFrom() rejects mismatched pairs.',
        ];
    }
}
