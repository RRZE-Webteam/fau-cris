<?php

namespace RRZE\Cris\Tests;

use Brain\Monkey\Functions;
use RRZE\Cris\Tools;

/**
 * The page language is the fallback a block uses when the shortcode carries no
 * display_language. Both of the page's own signals rank above the locale of the
 * request, because the FAU sites resolve a German page's locale to English.
 *
 * @covers \RRZE\Cris\Tools::getPageLanguage
 */
class PageLanguageTest extends CrisTestCase
{
    private const THEME_FIELD = 'fauval_langcode';
    private const MULTILANG = '_rrze_multilang_single_locale';

    /**
     * @param array<string,string> $meta
     */
    private function givenPage(array $meta, string $locale): void
    {
        Functions\when('get_locale')->justReturn($locale);
        Functions\when('get_post_meta')->alias(
            static fn($postID, $key, $single = false) => $meta[$key] ?? ''
        );
    }

    public function test_theme_field_wins_over_everything(): void
    {
        $this->givenPage(
            array(self::THEME_FIELD => 'de', self::MULTILANG => 'en_US'),
            'en_US'
        );
        $this->assertSame('de', Tools::getPageLanguage(1));
    }

    public function test_german_translation_beats_an_english_locale(): void
    {
        $this->givenPage(array(self::MULTILANG => 'de_DE'), 'en_US');
        $this->assertSame('de', Tools::getPageLanguage(1));
    }

    public function test_english_translation_beats_a_german_locale(): void
    {
        $this->givenPage(array(self::MULTILANG => 'en_US'), 'de_DE');
        $this->assertSame('en', Tools::getPageLanguage(1));
    }

    public function test_untranslated_page_falls_back_to_a_german_locale(): void
    {
        $this->givenPage(array(), 'de_DE');
        $this->assertSame('de', Tools::getPageLanguage(1));
    }

    public function test_untranslated_page_falls_back_to_an_english_locale(): void
    {
        $this->givenPage(array(), 'en_US');
        $this->assertSame('en', Tools::getPageLanguage(1));
    }

    public function test_locale_without_a_language_of_its_own_is_ignored(): void
    {
        // rrze-multilang writes 'zxx' (ISO 639-2 for "no linguistic content")
        // on nav menu items, so an unrecognised value is no signal at all.
        $this->givenPage(array(self::MULTILANG => 'zxx'), 'de_DE');
        $this->assertSame('de', Tools::getPageLanguage(1));
    }
}
