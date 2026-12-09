<?php

namespace RRZE\Cris\Tests;

use RRZE\Cris\Sustainability;

/**
 * The person format of the SDG output comes from the shortcode, where editors
 * write it by hand: it is therefore normalised rather than trusted, and an
 * unknown value falls back to the grouped default instead of rendering nothing.
 *
 * @covers \RRZE\Cris\Sustainability::person_format
 */
class SdgPersonFormatTest extends CrisTestCase
{
    public function test_list_is_kept(): void
    {
        $this->assertSame('list', Sustainability::person_format('list'));
    }

    public function test_card_is_kept(): void
    {
        $this->assertSame('card', Sustainability::person_format('card'));
    }

    public function test_mixed_is_kept(): void
    {
        $this->assertSame('mixed', Sustainability::person_format('mixed'));
    }

    public function test_case_and_padding_are_ignored(): void
    {
        $this->assertSame('list', Sustainability::person_format(' List '));
    }

    public function test_a_missing_attribute_groups_the_people(): void
    {
        $this->assertSame('mixed', Sustainability::person_format(''));
    }

    public function test_an_unknown_format_groups_the_people(): void
    {
        $this->assertSame('mixed', Sustainability::person_format('cards'));
    }
}
