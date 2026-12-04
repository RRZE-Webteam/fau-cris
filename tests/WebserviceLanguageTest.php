<?php

namespace RRZE\Cris\Tests;

use Brain\Monkey\Functions;
use RRZE\Cris\CRIS_persons;
use RRZE\Cris\Tools;
use RRZE\Cris\Webservice;

// The webservice classes do not follow the PSR-4 file naming the test
// autoloader expects: CRIS_persons is declared inside Personen.php.
require_once dirname(__DIR__) . '/includes/Personen.php';

/**
 * The messages the webservice classes and the filter builders produce are page
 * output, printed by the renderers through get_error_message(), so they follow
 * the language of the block like every other label rather than the WordPress
 * locale.
 *
 * @covers \RRZE\Cris\Webservice
 * @covers \RRZE\Cris\Tools::patent_filter
 */
class WebserviceLanguageTest extends CrisTestCase
{
    private const NO_PERSON_ID = 'Bitte geben Sie die CRIS-ID der Person an.';
    private const BAD_PATENT_TYPE = 'Falscher Parameter für Patenttyp';

    protected function setUp(): void
    {
        parent::setUp();

        Functions\when('switch_to_locale')->justReturn(true);
        Functions\when('restore_previous_locale')->justReturn(true);
        Functions\when('__')->alias(function ($text) {
            $catalogue = array(
                self::NO_PERSON_ID => 'Please provide the CRIS ID of the person.',
                self::BAD_PATENT_TYPE => 'Invalid patent type',
            );
            return $catalogue[$text] ?? $text;
        });
    }

    public function test_webservice_defaults_to_german(): void
    {
        $this->assertSame('de', (new Webservice())->lang);
    }

    public function test_webservice_keeps_the_language_it_is_given(): void
    {
        $this->assertSame('en', (new Webservice('en'))->lang);
    }

    public function test_subclass_inherits_the_language(): void
    {
        $this->assertSame('en', (new CRIS_persons('en'))->lang);
    }

    public function test_german_block_reports_a_missing_id_in_german(): void
    {
        $this->assertSame(
            self::NO_PERSON_ID,
            (new CRIS_persons('de'))->by_id(null)->get_error_message()
        );
    }

    public function test_english_block_reports_a_missing_id_in_english(): void
    {
        $this->assertSame(
            'Please provide the CRIS ID of the person.',
            (new CRIS_persons('en'))->by_id(null)->get_error_message()
        );
    }

    public function test_german_block_reports_a_bad_type_in_german(): void
    {
        $this->assertSame(
            self::BAD_PATENT_TYPE,
            Tools::patent_filter('', '', '', 'nonsense', 'de')
        );
    }

    public function test_english_block_reports_a_bad_type_in_english(): void
    {
        $this->assertSame(
            'Invalid patent type',
            Tools::patent_filter('', '', '', 'nonsense', 'en')
        );
    }
}
