<?php

namespace RRZE\Cris\Tests;

use Brain\Monkey\Functions;
use RRZE\Cris\Personen;

/**
 * The projects of a person are introduced by a sentence between the heading
 * and the accordion, so that the heading is not followed straight by the next
 * heading. It names the person and follows the language of the block.
 *
 * @covers \RRZE\Cris\Personen::projects_intro
 */
class PersonProjectsIntroTest extends CrisTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Functions\when('esc_html')->alias(function ($text) {
            return htmlspecialchars($text, ENT_QUOTES);
        });
        Functions\when('switch_to_locale')->justReturn(true);
        Functions\when('restore_previous_locale')->justReturn(true);
        Functions\when('__')->alias(function ($text, $domain = null) {
            $catalogue = array(
                '%s ist an den folgenden Projekten beteiligt.' => '%s participates in the following projects.'
            );
            return $catalogue[$text] ?? $text;
        });
    }

    public function test_german_block_names_the_person(): void
    {
        $this->assertSame(
            '<p class="cris-person-projects-intro">Erika Mustermann ist an den folgenden Projekten beteiligt.</p>',
            Personen::projects_intro('Erika Mustermann', 'de')
        );
    }

    public function test_english_block_is_translated(): void
    {
        $this->assertStringContainsString(
            'Erika Mustermann participates in the following projects.',
            Personen::projects_intro('Erika Mustermann', 'en')
        );
    }

    public function test_a_person_without_a_name_gets_no_sentence(): void
    {
        $this->assertSame('', Personen::projects_intro('  ', 'de'));
    }

    public function test_the_name_is_escaped(): void
    {
        $this->assertStringContainsString(
            'Erika &amp; Max Mustermann',
            Personen::projects_intro('Erika & Max Mustermann', 'de')
        );
    }
}
