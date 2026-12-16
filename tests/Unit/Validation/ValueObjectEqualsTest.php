<?php

declare(strict_types=1);

namespace Eram\Abzar\Tests\Unit\Validation;

use Eram\Abzar\Validation\BillId;
use Eram\Abzar\Validation\CardNumber;
use Eram\Abzar\Validation\Iban;
use Eram\Abzar\Validation\LegalId;
use Eram\Abzar\Validation\NationalId;
use Eram\Abzar\Validation\PhoneNumber;
use Eram\Abzar\Validation\PlateNumber;
use Eram\Abzar\Validation\PostalCode;
use PHPUnit\Framework\TestCase;

final class ValueObjectEqualsTest extends TestCase
{
    public function test_national_id_equals(): void
    {
        $a = NationalId::from('0084575948');
        $b = NationalId::from('۰۰۸-۴۵۷-۵۹۴۸');
        $c = NationalId::from('0499370899');

        self::assertTrue($a->equals($b));
        self::assertFalse($a->equals($c));
    }

    public function test_legal_id_equals(): void
    {
        $a = LegalId::from('10380284790');
        $b = LegalId::from('۱۰۳۸-۰۲۸-۴۷۹۰');
        $c = LegalId::from('62527601891');

        self::assertTrue($a->equals($b));
        self::assertFalse($a->equals($c));
    }

    public function test_card_number_equals(): void
    {
        $a = CardNumber::from('6037701689095443');
        $b = CardNumber::from('۶۰۳۷-۷۰۱۶-۸۹۰۹-۵۴۴۳');
        $c = CardNumber::from('6219861034529007');

        self::assertTrue($a->equals($b));
        self::assertFalse($a->equals($c));
    }

    public function test_iban_equals(): void
    {
        $a = Iban::from('IR820540102680020817909002');
        $b = Iban::from('ir82 0540 1026 8002 0817 9090 02');
        $c = Iban::from(Iban::fake('017'));

        self::assertTrue($a->equals($b));
        self::assertFalse($a->equals($c));
    }

    public function test_phone_number_equals(): void
    {
        $a = PhoneNumber::from('09121234567');
        $b = PhoneNumber::from('+98 912 123 4567');
        $c = PhoneNumber::from('09121234568');

        self::assertTrue($a->equals($b));
        self::assertFalse($a->equals($c));
    }

    public function test_postal_code_equals(): void
    {
        $a = PostalCode::from('1234567890');
        $b = PostalCode::from('۱۲۳۴۵-۶۷۸۹۰');
        $c = PostalCode::from('1234667890');

        self::assertTrue($a->equals($b));
        self::assertFalse($a->equals($c));
    }

    public function test_bill_id_equals(): void
    {
        $singleA = BillId::from('7748317800142');
        $singleB = BillId::from('۷۷۴۸۳۱۷۸۰۰۱۴۲');
        $pairA   = BillId::from('7748317800142', '1770160');
        $pairB   = BillId::from('۷۷۴۸۳۱۷۸۰۰۱۴۲', '۱۷۷۰۱۶۰');

        self::assertTrue($singleA->equals($singleB));
        self::assertTrue($pairA->equals($pairB));
        self::assertFalse($singleA->equals($pairA));
    }

    public function test_plate_number_equals(): void
    {
        $a = PlateNumber::from('12ب345-11');
        $b = PlateNumber::from('۱۲ ب ۳۴۵ ۱۱');
        $c = PlateNumber::from('12ب346-11');

        self::assertTrue($a->equals($b));
        self::assertFalse($a->equals($c));
    }
}
