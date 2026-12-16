<?php

declare(strict_types=1);

namespace Eram\Abzar\Tests\Unit\Validation;

use Eram\Abzar\Validation\Bank;
use Eram\Abzar\Validation\Iban;
use PHPUnit\Framework\TestCase;

final class BankTest extends TestCase
{
    public function test_persian_name_roundtrip(): void
    {
        foreach (Bank::cases() as $case) {
            self::assertSame($case, Bank::fromPersian($case->persianName()));
        }
    }

    public function test_card_surface_form_alias(): void
    {
        self::assertSame(Bank::MARKAZI, Bank::fromPersian('بانک مرکزی ایران'));
        self::assertSame(Bank::MARKAZI, Bank::fromPersian('بانک مرکزی جمهوری اسلامی ایران'));
        self::assertSame(Bank::KOSAR, Bank::fromPersian('موسسه کوثر'));
        self::assertSame(Bank::KOSAR, Bank::fromPersian('موسسه اعتباری کوثر'));
        self::assertSame(Bank::NOOR, Bank::fromPersian('موسسه نور'));
        self::assertSame(Bank::NOOR, Bank::fromPersian('موسسه اعتباری نور'));
    }

    public function test_unknown_returns_null(): void
    {
        self::assertNull(Bank::fromPersian('foo'));
        self::assertNull(Bank::fromPersian(''));
    }

    public function test_defunct_flag(): void
    {
        self::assertTrue(Bank::ANSAR->isDefunct());
        self::assertTrue(Bank::HEKMAT_IRANIAN->isDefunct());
        self::assertFalse(Bank::MELLI->isDefunct());
        self::assertFalse(Bank::PARSIAN->isDefunct());
    }

    public function test_backing_values_are_slugs(): void
    {
        foreach (Bank::cases() as $case) {
            self::assertMatchesRegularExpression('/^[a-z][a-z0-9-]*$/', $case->value);
        }
    }

    public function test_resalat_iban_code_resolves_to_enum(): void
    {
        // B3 — IbanBanks 070 used a surface form Bank::fromPersian() didn't know.
        self::assertSame(Bank::RESALAT, Iban::from(Iban::fake('070'))->bankEnum());
        self::assertSame(Bank::RESALAT, Bank::fromPersian('بانک قرض الحسنه رسالت'));
    }

    public function test_ayandeh_is_defunct(): void
    {
        // License revoked and merged into Bank Melli on 2025-10-23.
        self::assertTrue(Bank::AYANDEH->isDefunct());
    }

    public function test_from_persian_accepts_arabic_yeh_and_kaf(): void
    {
        self::assertSame(Bank::MELLI, Bank::fromPersian('بانك ملي ايران'));
        self::assertSame(Bank::MARKAZI, Bank::fromPersian('بانك مركزي ايران'));
    }

    public function test_gharz_mehr_aliases_resolve_to_mehr_iran(): void
    {
        self::assertSame(Bank::MEHR_IRAN, Bank::fromPersian('بانک قرض الحسنه مهر'));
        self::assertSame(Bank::MEHR_IRAN, Bank::fromPersian('بانک قرض الحسنه مهر ایران'));
        self::assertSame(
            Bank::MEHR_IRAN,
            \Eram\Abzar\Validation\CardNumber::from(\Eram\Abzar\Validation\CardNumber::fake('639370'))->bankEnum(),
        );
    }
}
