<?php

declare(strict_types=1);

namespace Eram\Abzar\Validation\Details;

use Eram\Abzar\Money\Amount;
use Eram\Abzar\Validation\BillType;

/**
 * Parsed details for a valid bill ID. {@code paymentId} is {@code null} when
 * the DTO was produced by single-field {@see \Eram\Abzar\Validation\BillId::validate()}
 * or {@code BillId::from($billId)}; populated when a payment ID is supplied.
 */
final class BillIdDetails implements ValidationDetail
{
    public function __construct(
        public readonly string $billId,
        public readonly ?string $paymentId,
        public readonly BillType $type,
    ) {
    }

    /**
     * Payment amount encoded in {@code paymentId} (digits before the trailing
     * 5-digit year/period/checksum tail, multiplied by 1,000 rials), or
     * {@code null} when no payment ID is present.
     */
    public function amount(): ?Amount
    {
        if ($this->paymentId === null || strlen($this->paymentId) < 6) {
            return null;
        }

        return Amount::fromRials((int) substr($this->paymentId, 0, -5) * 1000);
    }

    /**
     * @return array{bill_id: string, payment_id: ?string, type: string}
     */
    public function jsonSerialize(): array
    {
        return [
            'bill_id'    => $this->billId,
            'payment_id' => $this->paymentId,
            'type'       => $this->type->value,
        ];
    }
}
