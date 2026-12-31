<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

namespace theme_projectn\\output;

defined('MOODLE_INTERNAL') || die();

/**
 * Tests the formatting of native Iomad company appearance settings.
 *
 * @package theme_projectn
 * @covers \\theme_projectn\\output\\company_branding
 */
final class company_branding_test extends \\advanced_testcase {

    /**
     * Empty company appearance settings do not add an empty CSS payload.
     */
    public function test_empty_company_settings_return_empty_css(): void {
        $this->assertSame('', company_branding::build_css((object)[]));
    }

    /**
     * Company colours and custom CSS are preserved in the generated stylesheet.
     */
    public function test_company_settings_are_rendered_as_iomad_branding(): void {
        $company = (object)[
            'linkcolor' => '#123456',
            'headingcolor' => '#234567',
            'maincolor' => '#345678',
            'customcss' => '.company-banner { border-radius: 0.5rem; }',
        ];

        $this->assertSame(
            'a {color: #123456} ' .
            '.navbar {background-color: #234567!important} ' .
            'body, #nav-drawer {background-color: #345678!important} ' .
            '.company-banner { border-radius: 0.5rem; }',
            company_branding::build_css($company)
        );
    }

    /**
     * Missing optional company fields do not cause notices or invalid CSS.
     */
    public function test_missing_company_fields_return_empty_css(): void {
        $this->assertSame('', company_branding::build_css((object)['id' => 42, 'name' => 'Example']));
    }
}
