<?php

declare(strict_types=1);

namespace Eram\Abzar\Tests\Unit\Text;

use Eram\Abzar\Exception\EnvironmentException;
use Eram\Abzar\Text\PersianCollator;
use Eram\Abzar\Validation\ErrorCode;
use PHPUnit\Framework\TestCase;

final class PersianCollatorTest extends TestCase
{
    public function test_compare_orders_persian_alphabetically(): void
    {
        $this->requireIntl();
        $c = new PersianCollator();
        $this->assertLessThan(0, $c->compare('ا', 'ب'));
        $this->assertGreaterThan(0, $c->compare('ب', 'ا'));
        $this->assertSame(0, $c->compare('الف', 'الف'));
    }

    public function test_persian_specific_letters_sort_in_alphabetical_not_codepoint_order(): void
    {
        $this->requireIntl();
        $c = new PersianCollator();
        // Native codepoint order places پ (U+067E), چ (U+0686), ژ (U+0698), گ (U+06AF)
        // after Arabic letters; Persian collation orders them right after ب, ج, ز, ک.
        $this->assertSame(
            ['ب', 'پ', 'ت', 'ج', 'چ', 'ح', 'ز', 'ژ', 'س', 'ک', 'گ', 'ل'],
            array_values($c->sort(['گ', 'ل', 'ک', 'ژ', 'پ', 'چ', 'ت', 'ب', 'ح', 'ج', 'س', 'ز'])),
        );
    }

    public function test_sort_reorders_words(): void
    {
        $this->requireIntl();
        $c = new PersianCollator();
        $sorted = $c->sort(['ج', 'ب', 'ا']);
        $this->assertSame(['ا', 'ب', 'ج'], array_values($sorted));
    }

    public function test_sort_by_extracts_key(): void
    {
        $this->requireIntl();
        $c = new PersianCollator();
        $rows = [
            ['name' => 'پرویز', 'n' => 2],
            ['name' => 'تارا', 'n' => 3],
            ['name' => 'بهرام', 'n' => 1],
        ];
        $out = $c->sortBy($rows, static fn (array $row): string => $row['name']);
        $this->assertSame([1, 2, 3], array_column($out, 'n'));
    }

    public function test_requires_ext_intl_throws_environment_exception(): void
    {
        if (class_exists(\Collator::class)) {
            self::markTestSkipped('ext-intl is available; the EnvironmentException path only fires when it is missing.');
        }

        try {
            new PersianCollator();
            $this->fail('Expected EnvironmentException was not thrown.');
        } catch (EnvironmentException $e) {
            $this->assertSame(ErrorCode::ENV_MISSING_EXT_INTL, $e->errorCode());
        }
    }

    private function requireIntl(): void
    {
        if (!class_exists(\Collator::class)) {
            self::markTestSkipped('ext-intl not available; PersianCollator tests require it.');
        }
    }
}
