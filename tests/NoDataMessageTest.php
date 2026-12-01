<?php

namespace RRZE\Cris\Tests;

use Brain\Monkey\Functions;
use RRZE\Cris\Tools;

/**
 * The empty-result paragraph of a renderer is CRIS output and so is written in
 * the language of the block: both the "nothing found" message and the notice
 * that stands in for it when the fetch failed.
 *
 * @covers \RRZE\Cris\Tools::no_data_message
 */
class NoDataMessageTest extends CrisTestCase
{
    private const NOTHING_FOUND = 'Es wurden leider keine Projekte gefunden.';
    private const UNAVAILABLE = 'Die CRIS-Daten sind momentan nicht verfügbar. Bitte versuchen Sie es später erneut.';

    protected function setUp(): void
    {
        parent::setUp();

        Functions\when('switch_to_locale')->justReturn(true);
        Functions\when('restore_previous_locale')->justReturn(true);
        Functions\when('esc_html')->returnArg();
        Functions\when('is_wp_error')->alias(static fn($thing) => $thing instanceof \WP_Error);
        Functions\when('__')->alias(function ($text) {
            $catalogue = array(
                self::NOTHING_FOUND => 'No projects found.',
                self::UNAVAILABLE => 'Data is currently unavailable. Please try again later.',
            );
            return $catalogue[$text] ?? $text;
        });
    }

    public function test_german_block_reports_nothing_found_in_german(): void
    {
        $this->assertSame(
            '<p>Es wurden leider keine Projekte gefunden.</p>',
            Tools::no_data_message(null, self::NOTHING_FOUND, 'de')
        );
    }

    public function test_english_block_reports_nothing_found_in_english(): void
    {
        $this->assertSame(
            '<p>No projects found.</p>',
            Tools::no_data_message(null, self::NOTHING_FOUND, 'en')
        );
    }

    public function test_german_block_reports_a_fetch_failure_in_german(): void
    {
        $this->assertSame(
            '<p class="cris-error">' . self::UNAVAILABLE . '</p>',
            Tools::no_data_message(new \WP_Error('cris-fetch-failed'), self::NOTHING_FOUND, 'de')
        );
    }

    public function test_english_block_reports_a_fetch_failure_in_english(): void
    {
        $this->assertSame(
            '<p class="cris-error">Data is currently unavailable. Please try again later.</p>',
            Tools::no_data_message(new \WP_Error('cris-fetch-failed'), self::NOTHING_FOUND, 'en')
        );
    }

    public function test_block_language_defaults_to_german(): void
    {
        $this->assertSame(
            '<p>Es wurden leider keine Projekte gefunden.</p>',
            Tools::no_data_message(null, self::NOTHING_FOUND)
        );
    }
}
