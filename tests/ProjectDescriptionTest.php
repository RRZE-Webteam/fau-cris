<?php

namespace RRZE\Cris\Tests;

use RRZE\Cris\Projekte;

/**
 * A project detail page shows the Abstract of a project, but CRIS leaves that
 * field empty on many projects that do carry a Kurzbeschreibung, which is then
 * the only description there is. Both fields are language specific, so the
 * language of the block decides which one of the pair is read first, and the
 * section is labelled after the field the text came from.
 *
 * @covers \RRZE\Cris\Projekte::project_description_field
 */
class ProjectDescriptionTest extends CrisTestCase
{
    public function test_the_abstract_wins_over_the_kurzbeschreibung(): void
    {
        $project = array(
            'cfabstr' => 'Abstract',
            'kurzbeschreibung' => 'Kurzbeschreibung',
        );

        $this->assertSame('cfabstr', Projekte::project_description_field($project, 'de'));
    }

    public function test_the_kurzbeschreibung_stands_in_for_a_missing_abstract(): void
    {
        $project = array(
            'cfabstr' => '',
            'kurzbeschreibung' => 'Kurzbeschreibung',
        );

        $this->assertSame('kurzbeschreibung', Projekte::project_description_field($project, 'de'));
    }

    public function test_an_english_block_reads_the_english_abstract(): void
    {
        $project = array(
            'cfabstr' => 'Zusammenfassung',
            'cfabstr_en' => 'Abstract',
        );

        $this->assertSame('cfabstr_en', Projekte::project_description_field($project, 'en'));
    }

    public function test_an_english_block_reads_the_english_kurzbeschreibung(): void
    {
        $project = array(
            'kurzbeschreibung' => 'Kurzbeschreibung',
            'kurzbeschreibung_en' => 'Short description',
        );

        $this->assertSame('kurzbeschreibung_en', Projekte::project_description_field($project, 'en'));
    }

    public function test_an_abstract_of_the_other_language_still_wins(): void
    {
        $project = array(
            'cfabstr' => '',
            'cfabstr_en' => 'Abstract',
            'kurzbeschreibung' => 'Kurzbeschreibung',
        );

        $this->assertSame('cfabstr_en', Projekte::project_description_field($project, 'de'));
    }

    public function test_a_blank_abstract_counts_as_missing(): void
    {
        $project = array(
            'cfabstr' => "  \n",
            'kurzbeschreibung' => 'Kurzbeschreibung',
        );

        $this->assertSame('kurzbeschreibung', Projekte::project_description_field($project, 'de'));
    }

    public function test_a_project_without_either_field_has_no_description(): void
    {
        $this->assertSame('', Projekte::project_description_field(array(), 'de'));
    }
}
