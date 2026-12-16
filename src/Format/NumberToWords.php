<?php

declare(strict_types=1);

namespace Eram\Abzar\Format;

use Eram\Abzar\Digits\DigitConverter;
use Eram\Abzar\Exception\FormatException;
use Eram\Abzar\Validation\ErrorCode;

final class NumberToWords
{
    private function __construct()
    {
    }

    private const ONES     = PersianNumerals::ONES;
    private const TEENS    = PersianNumerals::TEENS;
    private const TENS     = PersianNumerals::TENS;
    private const HUNDREDS = PersianNumerals::HUNDREDS;
    private const SCALES   = PersianNumerals::SCALES;

    public static function convert(int|float|string $number): string
    {
        if (is_string($number)) {
            return self::convertNumericString($number);
        }

        if (is_float($number) && !is_finite($number)) {
            $label = is_nan($number) ? 'NAN' : ($number > 0 ? 'INF' : '-INF');
            throw FormatException::forInput(ErrorCode::NUMBER_TO_WORDS_OUT_OF_RANGE, $label);
        }

        if ($number === 0 || $number === 0.0) {
            return 'صفر';
        }

        $prefix = '';
        if ($number < 0) {
            $prefix = 'منفی ';
            if (is_float($number)) {
                $number = abs($number);
            }
        }

        if (is_float($number)) {
            if ($number > PHP_INT_MAX) {
                throw FormatException::forInput(ErrorCode::NUMBER_TO_WORDS_OUT_OF_RANGE, (string) $number);
            }

            // PHP doubles carry ~PHP_FLOAT_DIG significant digits. When the caller
            // hands us more than that, IEEE-754 has already rounded — what we'd
            // convert is not what they typed. Refuse rather than return a
            // plausibly-wrong word.
            $rounded = (float) sprintf('%.' . PHP_FLOAT_DIG . 'g', $number);
            if ($rounded !== $number) {
                throw FormatException::forInput(ErrorCode::NUMBER_TO_WORDS_PRECISION_LOSS, (string) $number);
            }

            $str = number_format($number, 10, '.', '');
            $parts = explode('.', $str);
            $integerPart = (int) $parts[0];
            $decimalPart = isset($parts[1]) ? rtrim($parts[1], '0') : '';

            $result = $integerPart === 0 && $decimalPart !== ''
                ? ''
                : self::convertInteger($integerPart);

            if ($decimalPart !== '') {
                $leadingZeros = strspn($decimalPart, '0');
                $significant  = substr($decimalPart, $leadingZeros);

                if ($significant !== '') {
                    $separator = $result !== '' ? ' ممیز ' : 'صفر ممیز ';
                    $zeroWords = $leadingZeros > 0
                        ? str_repeat('صفر ', $leadingZeros)
                        : '';
                    $result .= $separator . $zeroWords . self::convertInteger((int) $significant);
                }
            }

            return $prefix . ($result !== '' ? $result : 'صفر');
        }

        return $prefix . self::convertInteger($number);
    }

    /**
     * Convert a decimal numeric string without IEEE-754 float precision loss.
     * Accepts Persian / Arabic / ASCII digits, optional grouping separators,
     * Arabic decimal separator (٫), and a leading +/- sign.
     */
    private static function convertNumericString(string $raw): string
    {
        $normalized = str_replace('٫', '.', DigitConverter::toEnglish(trim($raw)));
        $normalized = preg_replace('/[\s,،٬]/u', '', $normalized) ?? $normalized;
        if (preg_match('/^\+\d/', $normalized)) {
            $normalized = substr($normalized, 1);
        }

        if (!preg_match('/^-?\d+(?:\.\d+)?$/', $normalized)) {
            throw FormatException::forInput(ErrorCode::NUMBER_FORMATTER_INVALID, $raw, 32);
        }

        $negative = str_starts_with($normalized, '-');
        if ($negative) {
            $normalized = substr($normalized, 1);
        }

        $parts       = explode('.', $normalized, 2);
        $integerStr  = ltrim($parts[0], '0');
        $decimalPart = isset($parts[1]) ? rtrim($parts[1], '0') : '';

        if ($integerStr === '' && $decimalPart === '') {
            return 'صفر';
        }

        $prefix = $negative ? 'منفی ' : '';
        $result = $integerStr === '' ? '' : self::convertDigitString($integerStr, $raw);

        if ($decimalPart !== '') {
            $leadingZeros = strspn($decimalPart, '0');
            $significant  = substr($decimalPart, $leadingZeros);

            if ($significant !== '') {
                $separator = $result !== '' ? ' ممیز ' : 'صفر ممیز ';
                $zeroWords = $leadingZeros > 0
                    ? str_repeat('صفر ', $leadingZeros)
                    : '';
                $result .= $separator . $zeroWords . self::convertDigitString($significant, $raw);
            }
        }

        return $prefix . $result;
    }

    /**
     * Convert a non-empty unsigned ASCII digit string (no leading zeros) into
     * Persian words, supporting values up to 999 quintillion without int overflow.
     */
    private static function convertDigitString(string $digits, string $originalInput): string
    {
        $len    = strlen($digits);
        $groups = [];
        for ($end = $len; $end > 0; $end -= 3) {
            $start    = max(0, $end - 3);
            $groups[] = (int) substr($digits, $start, $end - $start);
        }

        return self::formatGroups($groups, $originalInput);
    }

    private static function convertInteger(int $number): string
    {
        if ($number === 0) {
            return 'صفر';
        }

        $original = $number;
        $groups = [];
        while ($number !== 0) {
            $groups[] = abs($number % 1000);
            $number = intdiv($number, 1000);
        }

        return self::formatGroups($groups, (string) $original);
    }

    /**
     * @param list<int> $groups least-significant 3-digit group first
     */
    private static function formatGroups(array $groups, string $original): string
    {
        $parts = [];
        for ($i = count($groups) - 1; $i >= 0; $i--) {
            if ($groups[$i] === 0) {
                continue;
            }

            $groupText = self::convertGroup($groups[$i]);
            if ($i > 0) {
                if (!isset(self::SCALES[$i])) {
                    throw FormatException::forInput(ErrorCode::NUMBER_TO_WORDS_OUT_OF_RANGE, $original);
                }
                $groupText .= ' ' . self::SCALES[$i];
            }

            $parts[] = $groupText;
        }

        return implode(' و ', $parts);
    }

    private static function convertGroup(int $number): string
    {
        $parts = [];

        $hundreds = intdiv($number, 100);
        if ($hundreds > 0) {
            $parts[] = self::HUNDREDS[$hundreds];
        }

        $remainder = $number % 100;

        if ($remainder >= 10 && $remainder <= 19) {
            $parts[] = self::TEENS[$remainder - 10];
        } else {
            $tens = intdiv($remainder, 10);
            $ones = $remainder % 10;

            if ($tens > 0) {
                $parts[] = self::TENS[$tens];
            }
            if ($ones > 0) {
                $parts[] = self::ONES[$ones];
            }
        }

        return implode(' و ', $parts);
    }
}
