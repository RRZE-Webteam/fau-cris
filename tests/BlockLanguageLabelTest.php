<?php

namespace RRZE\Cris\Tests;

use Brain\Monkey\Functions;
use RRZE\Cris\Tools;

/**
 * Labels of CRIS output are translated in the language of the block. The source
 * strings are German, so a German block is handed them unchanged, and an
 * English block is translated against en_US rather than against the WordPress
 * locale, which the surrounding site may resolve to another language.
 *
 * @covers \RRZE\Cris\Tools::label
 */
class BlockLanguageLabelTest extends CrisTestCase
{
    /** @var array<int,string> Locales label() switched to. */
    private array $switched = [];

    /** @var bool Whether label() restored the previous locale. */
    private bool $restored = false;

    protected function setUp(): void
    {
        parent::setUp();

        $this->switched = [];
        $this->restored = false;
        $switched = &$this->switched;
        $restored = &$this->restored;

        Functions\when('switch_to_locale')->alias(function ($locale) use (&$switched) {
            $switched[] = $locale;
            return true;
        });
        Functions\when('restore_previous_locale')->alias(function () use (&$restored) {
            $restored = true;
            return true;
        });

        // Only the en_US catalogue carries translations, so the stub answers
        // from it and falls back to the German source string like gettext does.
        Functions\when('__')->alias(function ($text, $domain = null) use (&$switched) {
            $catalogue = array('Projekte' => 'Projects', 'Weiterlesen' => 'Read more');
            if (in_array('en_US', $switched, true) && isset($catalogue[$text])) {
                return $catalogue[$text];
            }
            return $text;
        });
    }

    public function test_german_block_keeps_the_german_source_string(): void
    {
        $this->assertSame('Projekte', Tools::label('Projekte', 'de'));
    }

    public function test_german_block_needs_no_locale_switch(): void
    {
        Tools::label('Projekte', 'de');

        $this->assertSame([], $this->switched);
    }

    public function test_english_block_is_translated(): void
    {
        $this->assertSame('Projects', Tools::label('Projekte', 'en'));
    }

    public function test_english_block_is_translated_against_the_english_catalogue(): void
    {
        Tools::label('Projekte', 'en');

        $this->assertSame(['en_US'], $this->switched);
    }

    public function test_english_block_restores_the_previous_locale(): void
    {
        Tools::label('Projekte', 'en');

        $this->assertTrue($this->restored);
    }

    public function test_untranslated_string_falls_back_to_the_german_source(): void
    {
        $this->assertSame('Beteiligte Forschende', Tools::label('Beteiligte Forschende', 'en'));
    }

    public function test_block_language_defaults_to_german(): void
    {
        $this->assertSame('Projekte', Tools::label('Projekte'));
    }
}
