<?php

declare(strict_types=1);

namespace Eram\Abzar\Money;

use Eram\Abzar\Exception\MoneyException;
use Eram\Abzar\Format\NumberToWords;
use Eram\Abzar\Validation\ErrorCode;

/**
 * Immutable value object representing a monetary amount in Iranian currency.
 *
 * Stored internally as Rials (IRR) to eliminate the Rial/Toman ×10 confusion
 * that plagues Iranian payment and billing code. Construct via
 * {@see self::fromRials()} or {@see self::fromToman()}; arithmetic returns
 * new instances.
 *
 * For display formatting (Persian digits, thousand separators, unit suffix)
 * pair with {@see \Eram\Abzar\Money\Currency}. Persian / Arabic digit strings
 * are a Validation-layer concern — normalize upstream via
 * {@see \Eram\Abzar\Digits\DigitConverter} before constructing.
 */
final class Amount implements \JsonSerializable
{
    private function __construct(
        private readonly int $rials,
    ) {
        if ($rials < 0) {
            throw MoneyException::forInput(ErrorCode::AMOUNT_NEGATIVE, (string) $rials);
        }
    }

    public static function zero(): self
    {
        return new self(0);
    }

    /**
     * @throws MoneyException
     */
    public static function fromRials(int $rials): self
    {
        return new self($rials);
    }

    /**
     * @throws MoneyException
     */
    public static function fromToman(int $toman): self
    {
        if ($toman < 0) {
            throw MoneyException::forInput(ErrorCode::AMOUNT_NEGATIVE, (string) $toman);
        }
        if ($toman > intdiv(PHP_INT_MAX, 10)) {
            throw MoneyException::forInput(ErrorCode::AMOUNT_OVERFLOW, (string) $toman);
        }
        return new self($toman * 10);
    }

    public function inRials(): int
    {
        return $this->rials;
    }

    public function inToman(): int
    {
        return intdiv($this->rials, 10);
    }

    public function equals(self $other): bool
    {
        return $this->rials === $other->rials;
    }

    public function isZero(): bool
    {
        return $this->rials === 0;
    }

    /**
     * @throws MoneyException when the sum would overflow PHP_INT_MAX.
     */
    public function add(self $other): self
    {
        if ($this->rials > PHP_INT_MAX - $other->rials) {
            throw MoneyException::forInput(
                ErrorCode::AMOUNT_OVERFLOW,
                $this->rials . '+' . $other->rials,
            );
        }
        return new self($this->rials + $other->rials);
    }

    /**
     * @throws MoneyException when the result would be negative.
     */
    public function subtract(self $other): self
    {
        return new self($this->rials - $other->rials);
    }

    public function greaterThan(self $other): bool
    {
        return $this->rials > $other->rials;
    }

    public function lessThan(self $other): bool
    {
        return $this->rials < $other->rials;
    }

    public function greaterThanOrEqual(self $other): bool
    {
        return $this->rials >= $other->rials;
    }

    public function lessThanOrEqual(self $other): bool
    {
        return $this->rials <= $other->rials;
    }

    /**
     * @return int `-1` / `0` / `1`; suitable as a `usort` callback.
     */
    public function compareTo(self $other): int
    {
        return $this->rials <=> $other->rials;
    }

    /**
     * @throws MoneyException when `$qty` is negative or the product would overflow.
     */
    public function times(int $qty): self
    {
        if ($qty < 0) {
            throw MoneyException::forInput(ErrorCode::AMOUNT_NEGATIVE, (string) $qty);
        }
        if ($qty !== 0 && $this->rials > intdiv(PHP_INT_MAX, $qty)) {
            throw MoneyException::forInput(
                ErrorCode::AMOUNT_OVERFLOW,
                $this->rials . '*' . $qty,
            );
        }
        return new self($this->rials * $qty);
    }

    /**
     * Apply a percentage, rounding to the nearest rial.
     *
     * Past ~2^53 rials the intermediate multiplication loses float precision,
     * so `percentOf(100)` is not byte-exact for amounts above that magnitude.
     * Well outside the realistic IRR range — noted here for completeness.
     *
     * @param int|float $pct  percentage (e.g. `9` for 9% VAT, `0.5` for half a percent).
     * @param 1|2|3|4   $mode one of `PHP_ROUND_HALF_*`; defaults to banker's rounding.
     *
     * @throws MoneyException when `$pct` is negative, non-finite, or the result would overflow.
     */
    public function percentOf(int|float $pct, int $mode = PHP_ROUND_HALF_EVEN): self
    {
        if (!is_finite((float) $pct)) {
            throw MoneyException::forInput(ErrorCode::AMOUNT_OVERFLOW, is_nan((float) $pct) ? 'NAN' : 'INF');
        }
        if ($pct < 0) {
            throw MoneyException::forInput(ErrorCode::AMOUNT_NEGATIVE, (string) $pct);
        }
        $computed = round($this->rials * $pct / 100, 0, $mode);
        // (float) PHP_INT_MAX rounds up to 2^63 (ULP ~2048 at this magnitude),
        // so `>=` is required — any float that equals 2^63 is undefined under (int).
        if (!is_finite($computed) || $computed < 0.0 || $computed >= (float) PHP_INT_MAX) {
            throw MoneyException::forInput(
                ErrorCode::AMOUNT_OVERFLOW,
                $this->rials . '*' . $pct . '%',
            );
        }
        return new self((int) $computed);
    }

    /**
     * The amount in Persian words, for cheques, invoices and receipts:
     * {@code یکصد و بیست هزار تومان}. A Toman rendering of a rial amount that
     * isn't a multiple of 10 spells the remainder out instead of truncating it
     * (12,345 rials → {@code یک هزار و دویست و سی و چهار تومان و پنج ریال}).
     */
    public function toWords(Unit $unit = Unit::TOMAN): string
    {
        if ($unit === Unit::RIAL) {
            return NumberToWords::convert($this->rials) . ' ' . Unit::RIAL->persianName();
        }

        $toman     = intdiv($this->rials, 10);
        $remainder = $this->rials % 10;
        $rialWords = NumberToWords::convert($remainder) . ' ' . Unit::RIAL->persianName();

        return match (true) {
            $remainder === 0 => NumberToWords::convert($toman) . ' ' . Unit::TOMAN->persianName(),
            $toman === 0     => $rialWords,
            default          => NumberToWords::convert($toman) . ' ' . Unit::TOMAN->persianName() . ' و ' . $rialWords,
        };
    }

    /**
     * Sum zero or more amounts. Empty input returns {@see self::zero()}.
     *
     * @throws MoneyException when the running total would overflow PHP_INT_MAX.
     */
    public static function sum(self ...$amounts): self
    {
        $total = self::zero();
        foreach ($amounts as $amount) {
            $total = $total->add($amount);
        }

        return $total;
    }

    public static function min(self $first, self ...$rest): self
    {
        $min = $first;
        foreach ($rest as $candidate) {
            if ($candidate->rials < $min->rials) {
                $min = $candidate;
            }
        }

        return $min;
    }

    public static function max(self $first, self ...$rest): self
    {
        $max = $first;
        foreach ($rest as $candidate) {
            if ($candidate->rials > $max->rials) {
                $max = $candidate;
            }
        }

        return $max;
    }

    /**
     * Split this amount proportionally across integer ratios without losing a
     * single rial to rounding. Remainder rials are distributed 1-by-1 across
     * positive-ratio buckets from left to right, so
     * {@code Amount::sum(...$amount->allocate($ratios))->equals($amount)} always holds.
     *
     * @param list<int> $ratios non-empty list of non-negative weights whose sum is positive.
     *
     * @return non-empty-list<self>
     *
     * @throws MoneyException when $ratios is empty, contains a negative weight,
     *                        sums to zero, or its sum overflows PHP_INT_MAX.
     */
    public function allocate(array $ratios): array
    {
        if ($ratios === []) {
            throw MoneyException::forInput(ErrorCode::AMOUNT_INVALID_RATIO, 'empty');
        }

        $total = 0;
        foreach ($ratios as $ratio) {
            if ($ratio < 0) {
                throw MoneyException::forInput(ErrorCode::AMOUNT_INVALID_RATIO, (string) $ratio);
            }
            if ($total > PHP_INT_MAX - $ratio) {
                throw MoneyException::forInput(ErrorCode::AMOUNT_OVERFLOW, $total . '+' . $ratio);
            }
            $total += $ratio;
        }

        if ($total === 0) {
            throw MoneyException::forInput(ErrorCode::AMOUNT_INVALID_RATIO, '0');
        }

        $quotient  = intdiv($this->rials, $total);
        $baseRem   = $this->rials % $total;
        $shares    = [];
        $allocated = 0;

        foreach ($ratios as $ratio) {
            if ($ratio === 0) {
                $share = 0;
            } elseif ($baseRem === 0) {
                $share = $quotient * $ratio;
            } elseif ($baseRem <= intdiv(PHP_INT_MAX, $ratio)) {
                $share = ($quotient * $ratio) + intdiv($baseRem * $ratio, $total);
            } else {
                // Fallback when both $baseRem and $ratio are large enough that
                // their product exceeds PHP_INT_MAX (still bounded by $total).
                $share = ($quotient * $ratio) + (int) floor(($baseRem / $total) * $ratio);
            }
            $shares[]   = $share;
            $allocated += $share;
        }

        $remainder = $this->rials - $allocated;
        $i         = 0;
        $count     = count($ratios);
        while ($remainder > 0) {
            if ($ratios[$i] > 0) {
                $shares[$i]++;
                $remainder--;
            }
            $i = ($i + 1) % $count;
        }

        /** @var non-empty-list<self> */
        return array_map(static fn (int $rials): self => new self($rials), $shares);
    }

    /**
     * @return array{rials: int}
     */
    public function jsonSerialize(): array
    {
        return ['rials' => $this->rials];
    }
}
