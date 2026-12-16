<?php

declare(strict_types=1);

namespace Eram\Abzar\Tests\Unit\Exception;

use Eram\Abzar\Exception\AbzarException;
use Eram\Abzar\Exception\EnvironmentException;
use Eram\Abzar\Exception\FormatException;
use Eram\Abzar\Exception\MoneyException;
use Eram\Abzar\Exception\ValidationException;
use Eram\Abzar\Validation\ErrorCode;
use Eram\Abzar\Validation\ValidationResult;
use PHPUnit\Framework\TestCase;

final class ExceptionTest extends TestCase
{
    public function test_abzar_exception_uses_error_code_message_and_previous(): void
    {
        $prev = new \RuntimeException('root cause');
        $e    = new FormatException(ErrorCode::NUMBER_FORMATTER_INVALID, null, $prev);

        self::assertInstanceOf(AbzarException::class, $e);
        self::assertSame(ErrorCode::NUMBER_FORMATTER_INVALID, $e->errorCode());
        self::assertSame(ErrorCode::NUMBER_FORMATTER_INVALID->message(), $e->getMessage());
        self::assertSame(0, $e->getCode());
        self::assertSame($prev, $e->getPrevious());
    }

    public function test_format_exception_for_input_handles_empty_and_truncated_input(): void
    {
        $empty = FormatException::forInput(ErrorCode::NUMBER_FORMATTER_INVALID, "\x00\x07");
        self::assertSame(ErrorCode::NUMBER_FORMATTER_INVALID->message(), $empty->getMessage());
        self::assertSame(ErrorCode::NUMBER_FORMATTER_INVALID, $empty->errorCode());

        $long = FormatException::forInput(ErrorCode::NUMBER_FORMATTER_INVALID, str_repeat('a', 100), 10);
        self::assertSame(
            ErrorCode::NUMBER_FORMATTER_INVALID->message() . ': ' . str_repeat('a', 10) . '…',
            $long->getMessage(),
        );

        $defaultMax = FormatException::forInput(ErrorCode::NUMBER_FORMATTER_INVALID, str_repeat('b', 70));
        self::assertSame(
            ErrorCode::NUMBER_FORMATTER_INVALID->message() . ': ' . str_repeat('b', 64) . '…',
            $defaultMax->getMessage(),
        );
    }

    public function test_money_exception_for_input_handles_empty_and_truncated_input(): void
    {
        $empty = MoneyException::forInput(ErrorCode::AMOUNT_NEGATIVE, '');
        self::assertSame(ErrorCode::AMOUNT_NEGATIVE->message(), $empty->getMessage());
        self::assertSame(ErrorCode::AMOUNT_NEGATIVE, $empty->errorCode());

        $withInput = MoneyException::forInput(ErrorCode::AMOUNT_OVERFLOW, str_repeat('9', 70));
        self::assertSame(
            ErrorCode::AMOUNT_OVERFLOW->message() . ': ' . str_repeat('9', 64) . '…',
            $withInput->getMessage(),
        );
    }

    public function test_environment_exception_missing_formats_detail(): void
    {
        $e = EnvironmentException::missing(ErrorCode::ENV_MISSING_EXT_INTL, 'ext-intl required');

        self::assertSame(ErrorCode::ENV_MISSING_EXT_INTL, $e->errorCode());
        self::assertSame(
            ErrorCode::ENV_MISSING_EXT_INTL->message() . ': ext-intl required',
            $e->getMessage(),
        );
    }

    public function test_validation_exception_from_result_handles_errors_warnings_and_fallback(): void
    {
        $invalid = ValidationResult::invalid(ErrorCode::NATIONAL_ID_EMPTY);
        $e1      = ValidationException::fromResult($invalid);
        self::assertSame($invalid, $e1->result());
        self::assertSame(ErrorCode::NATIONAL_ID_EMPTY, $e1->errorCode());
        self::assertSame(ErrorCode::NATIONAL_ID_EMPTY->message(), $e1->getMessage());

        $warnOnly = ValidationResult::validWithWarnings(ErrorCode::CARD_NUMBER_UNKNOWN_BIN);
        $e2       = ValidationException::fromResult($warnOnly);
        self::assertSame(ErrorCode::CARD_NUMBER_UNKNOWN_BIN, $e2->errorCode());
        self::assertSame(ErrorCode::CARD_NUMBER_UNKNOWN_BIN->message(), $e2->getMessage());

        $plainString = ValidationResult::invalid('custom error');
        $e3          = ValidationException::fromResult($plainString);
        self::assertSame(ErrorCode::VALIDATION_FAILED, $e3->errorCode());
        self::assertSame('custom error', $e3->getMessage());

        $validResult = ValidationResult::valid();
        $e4          = ValidationException::fromResult($validResult);
        self::assertSame(ErrorCode::VALIDATION_FAILED, $e4->errorCode());
        self::assertSame(ErrorCode::VALIDATION_FAILED->message(), $e4->getMessage());

        $emptyInvalid = ValidationResult::invalid([]);
        $e5           = ValidationException::fromResult($emptyInvalid);
        self::assertSame(ErrorCode::VALIDATION_FAILED, $e5->errorCode());
        self::assertSame(ErrorCode::VALIDATION_FAILED->message(), $e5->getMessage());
    }

    public function test_validation_exception_for_fake_argument(): void
    {
        $e = ValidationException::forFakeArgument('bad prefix');

        self::assertSame(ErrorCode::FAKE_INVALID_ARGUMENT, $e->errorCode());
        self::assertFalse($e->result()->isValid());
        self::assertSame([ErrorCode::FAKE_INVALID_ARGUMENT], $e->result()->errorCodes());
        self::assertSame(
            ErrorCode::FAKE_INVALID_ARGUMENT->message() . ': bad prefix',
            $e->getMessage(),
        );
    }
}
