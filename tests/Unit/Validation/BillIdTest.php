<?php

declare(strict_types=1);

namespace Eram\Abzar\Tests\Unit\Validation;

use Eram\Abzar\Validation\BillId;
use Eram\Abzar\Validation\BillType;
use Eram\Abzar\Validation\Details\BillIdDetails;
use Eram\Abzar\Validation\ErrorCode;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class BillIdTest extends TestCase
{
    public function test_empty_input_fails(): void
    {
        $result = BillId::validate('');
        self::assertFalse($result->isValid());
        self::assertSame([ErrorCode::BILL_ID_EMPTY], $result->errorCodes());
    }

    public function test_short_input_fails(): void
    {
        $result = BillId::validate('12');
        self::assertFalse($result->isValid());
        self::assertSame([ErrorCode::BILL_ID_WRONG_LENGTH], $result->errorCodes());
    }

    public function test_bill_id_checksum_mismatch_fails(): void
    {
        // Deliberately invalid last digit.
        $result = BillId::validate('1234567899');
        self::assertFalse($result->isValid());
        self::assertSame([ErrorCode::BILL_ID_INVALID_CHECKSUM], $result->errorCodes());
    }

    public function test_single_field_validate_populates_detail_without_payment_id(): void
    {
        $result = BillId::validate('7748317800142');
        self::assertTrue($result->isValid());
        $detail = $result->detail();
        self::assertInstanceOf(BillIdDetails::class, $detail);
        self::assertSame('7748317800142', $detail->billId);
        self::assertNull($detail->paymentId);
        self::assertSame(BillType::PHONE, $detail->type);
    }

    /**
     * Test vectors sourced from persian-tools/test/bill.spec.ts.
     */
    #[DataProvider('upstreamValidPairs')]
    public function test_upstream_valid_pairs_pass(string $billId, string $paymentId, BillType $type): void
    {
        $result = BillId::validatePair($billId, $paymentId);
        self::assertTrue($result->isValid(), 'errors: ' . implode('; ', $result->errors()));
        $detail = $result->detail();
        self::assertInstanceOf(BillIdDetails::class, $detail);
        self::assertSame($type, $detail->type);
        self::assertSame($paymentId, $detail->paymentId);
    }

    /**
     * @return iterable<string, array{string, string, BillType}>
     */
    public static function upstreamValidPairs(): iterable
    {
        yield 'phone' => ['7748317800142', '1770160', BillType::PHONE];
        yield 'water' => ['2050327604613', '1070189', BillType::WATER];
    }

    #[DataProvider('upstreamInvalidPairs')]
    public function test_upstream_invalid_pairs_fail(string $billId, string $paymentId): void
    {
        $result = BillId::validatePair($billId, $paymentId);
        self::assertFalse($result->isValid());
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function upstreamInvalidPairs(): iterable
    {
        // persian-tools marks these as isValid=false.
        yield 'bad bill checksum'       => ['2234322344613', '1070189'];
        yield 'payment mismatch'        => ['9174639504124', '12908197'];
    }

    public function test_payment_id_mismatch_fails(): void
    {
        // Upstream valid bill, wrong payment-check digits.
        $result = BillId::validatePair('7748317800142', '1770199');
        self::assertFalse($result->isValid());
        self::assertSame([ErrorCode::BILL_ID_PAYMENT_MISMATCH], $result->errorCodes());
    }

    public function test_validate_pair_rejects_empty_payment_id(): void
    {
        $result = BillId::validatePair('7748317800142', '');
        self::assertFalse($result->isValid());
        self::assertSame([ErrorCode::BILL_ID_PAYMENT_EMPTY], $result->errorCodes());
    }

    public function test_validate_pair_rejects_short_payment_id(): void
    {
        $result = BillId::validatePair('7748317800142', '12');
        self::assertFalse($result->isValid());
        self::assertSame([ErrorCode::BILL_ID_PAYMENT_WRONG_LENGTH], $result->errorCodes());
    }

    public function test_type_decoding_for_constructed_pair(): void
    {
        // Constructed via the documented algorithm so we hit every known type.
        $billPrefix = '12345678902'; // type digit = 2 → electric
        $billId     = $billPrefix . (string) self::mod11($billPrefix);

        $paymentPrefix = '1234';
        $first         = self::mod11($paymentPrefix);
        $second        = self::mod11($billId . $paymentPrefix . (string) $first);
        $paymentId     = $paymentPrefix . $first . $second;

        $result = BillId::validatePair($billId, $paymentId);
        self::assertTrue($result->isValid(), 'errors: ' . implode('; ', $result->errors()));
        $detail = $result->detail();
        self::assertInstanceOf(BillIdDetails::class, $detail);
        self::assertSame(BillType::ELECTRIC, $detail->type);
        self::assertSame($billId, $detail->billId);
    }

    public function test_unknown_type_digit_decodes_to_other(): void
    {
        // Type digit '7' isn't in the table — falls through to 'other'
        // (a documented leniency over upstream's 'unknown' rejection).
        $billPrefix = '12345678907';
        $billId     = $billPrefix . (string) self::mod11($billPrefix);

        $paymentPrefix = '1234';
        $first         = self::mod11($paymentPrefix);
        $second        = self::mod11($billId . $paymentPrefix . (string) $first);
        $paymentId     = $paymentPrefix . $first . $second;

        $result = BillId::validatePair($billId, $paymentId);
        self::assertTrue($result->isValid());
        $detail = $result->detail();
        self::assertInstanceOf(BillIdDetails::class, $detail);
        self::assertSame(BillType::OTHER, $detail->type);
    }

    private static function mod11(string $digits): int
    {
        $weights = [2, 3, 4, 5, 6, 7];
        $sum     = 0;
        $len     = strlen($digits);
        for ($i = 0; $i < $len; $i++) {
            $sum += (int) $digits[$len - 1 - $i] * $weights[$i % 6];
        }
        $rem = $sum % 11;

        return $rem < 2 ? 0 : 11 - $rem;
    }

    public function test_bill_id_longer_than_13_digits_rejected(): void
    {
        $result = BillId::validate('12345678901234');
        self::assertSame([ErrorCode::BILL_ID_WRONG_LENGTH], $result->errorCodes());
    }

    public function test_fake_round_trips(): void
    {
        for ($i = 0; $i < 50; $i++) {
            $bill = BillId::fake();
            self::assertTrue(BillId::validate($bill)->isValid(), "generated $bill");
            self::assertLessThanOrEqual(13, strlen($bill));

            $payment = BillId::fakePaymentId($bill);
            self::assertTrue(BillId::validatePair($bill, $payment)->isValid(), "generated $bill / $payment");
        }
    }

    public function test_fake_honors_type(): void
    {
        $bill = BillId::fake(BillType::GAS);
        self::assertSame(BillType::GAS, BillId::from($bill, BillId::fakePaymentId($bill))->type());
    }

    public function test_fake_rejects_other_type(): void
    {
        $this->expectException(\Eram\Abzar\Exception\ValidationException::class);
        BillId::fake(BillType::OTHER);
    }

    public function test_fake_payment_id_rejects_invalid_bill(): void
    {
        $this->expectException(\Eram\Abzar\Exception\ValidationException::class);
        BillId::fakePaymentId('123');
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function paymentIdWithStrayLetter(): iterable
    {
        yield 'leading letter'  => ['x12070160'];
        yield 'trailing letter' => ['12070160x'];
    }

    #[DataProvider('paymentIdWithStrayLetter')]
    public function test_payment_id_with_stray_letter_is_wrong_length(string $paymentId): void
    {
        $result = BillId::validatePair('1117753200140', $paymentId);
        self::assertSame([ErrorCode::BILL_ID_PAYMENT_WRONG_LENGTH], $result->errorCodes());
    }

    public function test_single_field_from_and_try_from(): void
    {
        $bill = BillId::from('7748317800142');
        self::assertSame('7748317800142', $bill->value());
        self::assertSame('7748317800142', $bill->billId());
        self::assertNull($bill->paymentId());
        self::assertNull($bill->amount());
        self::assertSame(BillType::PHONE, $bill->type());

        self::assertNotNull(BillId::tryFrom('7748317800142'));
        self::assertNull(BillId::tryFrom('123'));
    }

    public function test_amount_decodes_payment_id(): void
    {
        $a = BillId::from('1117753200140', '12070160');
        self::assertNotNull($a->amount());
        self::assertSame(120_000, $a->amount()->inRials());
        self::assertSame(12_000, $a->amount()->inToman());

        $b = BillId::from('1177809000142', '570108');
        self::assertNotNull($b->amount());
        self::assertSame(5_000, $b->amount()->inRials());

        $c = BillId::from('7748317800142', '1770160');
        self::assertNotNull($c->amount());
        self::assertSame(17_000, $c->amount()->inRials());

        // Guard against manually constructed BillIdDetails with short paymentId
        $shortDetail = new BillIdDetails('7748317800142', '12345', BillType::PHONE);
        self::assertNull($shortDetail->amount());
    }
}
