<?php

namespace RRZE\Cris\Tests;

use Brain\Monkey\Functions;
use RRZE\Cris\Tools;

/**
 * Date ranges are rendered in the language of the CRIS block: its prefix for an
 * open range, its order of the parts and its month names, none of which follow
 * the WordPress locale or the site-wide date format.
 *
 * @covers \RRZE\Cris\Tools::make_date
 */
class DateRangeLanguageTest extends CrisTestCase
{
    /** @var array<int,string> Locales make_date() switched to. */
    private array $switched = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->switched = [];
        $switched = &$this->switched;
        Functions\when('switch_to_locale')->alias(function ($locale) use (&$switched) {
            $switched[] = $locale;
            return true;
        });
        Functions\when('restore_previous_locale')->justReturn(true);

        // The month name is the switched locale's business, so the stub only
        // has to honour the format it is given.
        Functions\when('date_i18n')->alias(
            fn($format, $timestamp) => gmdate($format, $timestamp)
        );
    }

    public function test_german_block_prefixes_an_open_end_with_seit(): void
    {
        $this->assertSame('seit 1. October 2025', Tools::make_date('2025-10-01', '', 'de'));
    }

    public function test_english_block_prefixes_an_open_end_with_since(): void
    {
        $this->assertSame('since 1 October 2025', Tools::make_date('2025-10-01', '', 'en'));
    }

    public function test_german_block_prefixes_an_open_start_with_bis(): void
    {
        $this->assertSame('bis 1. October 2025', Tools::make_date('', '2025-10-01', 'de'));
    }

    public function test_english_block_prefixes_an_open_start_with_till(): void
    {
        $this->assertSame('till 1 October 2025', Tools::make_date('', '2025-10-01', 'en'));
    }

    public function test_block_language_defaults_to_german(): void
    {
        $this->assertSame('seit 1. October 2025', Tools::make_date('2025-10-01', ''));
    }

    public function test_closed_range_needs_no_prefix(): void
    {
        $this->assertSame(
            '1 October 2025 - 30 September 2026',
            Tools::make_date('2025-10-01', '2026-09-30', 'en')
        );
    }

    public function test_german_block_takes_its_month_names_from_the_german_locale(): void
    {
        Tools::make_date('2025-10-01', '', 'de');

        $this->assertSame(['de_DE'], $this->switched);
    }

    public function test_english_block_takes_its_month_names_from_the_english_locale(): void
    {
        Tools::make_date('2025-10-01', '', 'en');

        $this->assertSame(['en_US'], $this->switched);
    }
}
