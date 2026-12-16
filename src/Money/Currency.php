<?php

declare(strict_types=1);

namespace Eram\Abzar\Money;

use Eram\Abzar\Digits\DigitConverter;
use Eram\Abzar\Exception\FormatException;
use Eram\Abzar\Exception\MoneyException;
use Eram\Abzar\Format\NumberFormatter;
use Eram\Abzar\Text\CharNormalizer;
use Eram\Abzar\Validation\ErrorCode;

/**
 * Toman / Rial formatter — a thin opinionated wrapper over
 * {@see NumberFormatter::withSeparators()} with the Persian currency unit
 * word appended. {@see self::convert()} covers the Toman ↔ Rial ×10 / ÷10 pair,
 * and {@see self::parse()} parses formatted or user-typed strings into an {@see Amount}.
 */
final class Currency
{
    private function __construct()
    {
    }

    /**
     * An {@see Amount} is rendered in $unit; a Toman rendering of a rial
     * amount that isn't a multiple of 10 keeps its fraction (12,345 rials →
     * {@code ۱،۲۳۴.۵ تومان}). Scalars are formatted as given.
     */
    public static function format(
        int|float|string|Amount $amount,
        Unit $unit = Unit::TOMAN,
        bool $persianDigits = true,
        bool $withUnit = true,
        string $separator = '،',
    ): string {
        if ($amount instanceof Amount) {
            $rials  = $amount->inRials();
            $amount = match (true) {
                $unit === Unit::RIAL => $rials,
                $rials % 10 === 0    => intdiv($rials, 10),
                default              => intdiv($rials, 10) . '.' . ($rials % 10),
            };
        }

        $formatted = NumberFormatter::withSeparators($amount, $separator);

        if ($persianDigits) {
            $formatted = DigitConverter::toPersian($formatted);
        }

        if ($withUnit) {
            $formatted .= ' ' . $unit->persianName();
        }

        return $formatted;
    }

    /**
     * Parse a human-entered or {@see self::format()}-rendered Iranian currency
     * string into an {@see Amount}. Recognizes Persian / Arabic / ASCII digits,
     * thousand separators (`,`, `،`, `٬`, whitespace / NBSP), Arabic decimal
     * separator (`٫`), and trailing or leading unit labels (`تومان`, `تومن`,
     * `ریال`, `toman`, `rial`, `irr`). When no unit label is present,
     * `$defaultUnit` applies.
     *
     * Toman inputs may carry a single fractional digit representing rials
     * (e.g. `۱،۲۳۴.۵ تومان` → 12,345 rials), so {@see self::format()} round-trips.
     *
     * @throws FormatException when the string is not a valid currency amount or
     *                         carries sub-rial fractional precision.
     * @throws MoneyException  when the parsed amount is negative or overflows PHP_INT_MAX.
     */
    public static function parse(string $input, Unit $defaultUnit = Unit::TOMAN): Amount
    {
        static $normalizer = null;
        $normalizer ??= new CharNormalizer();

        $normalized = DigitConverter::toEnglish(trim($normalizer->normalize($input)));
        if ($normalized === '') {
            throw FormatException::forInput(ErrorCode::CURRENCY_INVALID_FORMAT, $input, 32);
        }

        $unit = $defaultUnit;
        $unitRegex = '(?:تومان|تومن|ریال|toman|tomans|rial|rials|irr)';

        if (preg_match('/^(.*?)[\s\x{200C}]*(' . $unitRegex . ')$/iu', $normalized, $m) === 1) {
            $unit       = self::unitFromLabel($m[2]);
            $normalized = trim($m[1]);
        } elseif (preg_match('/^(' . $unitRegex . ')[\s\x{200C}]*(.+)$/iu', $normalized, $m) === 1) {
            $unit       = self::unitFromLabel($m[1]);
            $normalized = trim($m[2]);
        }

        $normalized = str_replace('٫', '.', $normalized);
        $normalized = preg_replace('/[\s,،٬]/u', '', $normalized) ?? $normalized;
        if (preg_match('/^\+\d/', $normalized)) {
            $normalized = substr($normalized, 1);
        }

        if (!preg_match('/^(-)?(\d+)(?:\.(\d+))?$/', $normalized, $parts)) {
            throw FormatException::forInput(ErrorCode::CURRENCY_INVALID_FORMAT, $input, 32);
        }

        $negative = $parts[1] === '-';
        $intStr   = ltrim($parts[2], '0');
        $intStr   = $intStr === '' ? '0' : $intStr;
        $fracStr  = isset($parts[3]) ? rtrim($parts[3], '0') : '';

        if ($unit === Unit::RIAL) {
            if ($fracStr !== '') {
                throw FormatException::forInput(ErrorCode::CURRENCY_INVALID_FORMAT, $input, 32);
            }
            if ($negative) {
                if ($intStr === '0') {
                    return Amount::zero();
                }
                throw MoneyException::forInput(ErrorCode::AMOUNT_NEGATIVE, $input, 32);
            }

            return Amount::fromRials(self::digitsToInt($intStr, $input));
        }

        if (strlen($fracStr) > 1) {
            throw FormatException::forInput(ErrorCode::CURRENCY_INVALID_FORMAT, $input, 32);
        }

        if ($negative) {
            if ($intStr === '0' && $fracStr === '') {
                return Amount::zero();
            }
            throw MoneyException::forInput(ErrorCode::AMOUNT_NEGATIVE, $input, 32);
        }

        $rialDigits = $intStr . ($fracStr === '' ? '0' : $fracStr);
        $rialDigits = ltrim($rialDigits, '0');

        return Amount::fromRials($rialDigits === '' ? 0 : self::digitsToInt($rialDigits, $input));
    }

    public static function convert(
        int|float $amount,
        Unit $from,
        Unit $to,
    ): int|float {
        if ($from === $to) {
            return $amount;
        }

        // Integer `/` stays int when exact (12340 → 1234) and yields a float
        // otherwise (1235 → 123.5).
        return $from === Unit::TOMAN ? $amount * 10 : $amount / 10;
    }

    private static function unitFromLabel(string $label): Unit
    {
        return match (mb_strtolower($label, 'UTF-8')) {
            'ریال', 'rial', 'rials', 'irr' => Unit::RIAL,
            default                        => Unit::TOMAN,
        };
    }

    private static function digitsToInt(string $digits, string $originalInput): int
    {
        $max = (string) PHP_INT_MAX;
        if (strlen($digits) > strlen($max) || (strlen($digits) === strlen($max) && strcmp($digits, $max) > 0)) {
            throw MoneyException::forInput(ErrorCode::AMOUNT_OVERFLOW, $originalInput, 32);
        }

        return (int) $digits;
    }
}
