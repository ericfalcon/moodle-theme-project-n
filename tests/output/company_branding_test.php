<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

namespace theme_projectn\output;

defined('MOODLE_INTERNAL') || die();

/**
 * Tests the formatting of native Iomad company appearance settings.
 *
 * @package theme_projectn
 * @covers \theme_projectn\output\company_branding
 */
final class company_branding_test extends \advanced_testcase {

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

    /**
     * The H5P brand uses the native Boost site colour on Moodle-only installs.
     */
    public function test_site_brand_colour_uses_validated_boost_setting(): void {
        $this->resetAfterTest();
        if (class_exists('\\local_iomad\\iomad') || class_exists('\\iomad')) {
            $this->markTestSkipped('Iomad resolves the active company colour instead of the site Boost colour.');
        }
        set_config('brandcolor', '#663399', 'theme_boost');
        $this->assertSame('#663399', company_branding::get_brand_colour());

        set_config('brandcolor', 'red;body{}', 'theme_boost');
        $this->assertSame('#0F6CBF', company_branding::get_brand_colour());
    }

    /**
     * Company logo and favicon URLs use the active company's native file areas.
     */
    public function test_company_images_use_active_company_file_areas(): void {
        global $SESSION;

        $this->resetAfterTest();
        $SESSION->currenteditingcompany = 42;

        // Moodle-only jobs do not have an Iomad company API and should skip this
        // integration assertion rather than fabricate company state.
        if (company_branding::get_company_id() !== 42) {
            $this->markTestSkipped('Iomad company context is not available.');
        }

        set_config('logo42', 'company-logo.png', 'core_admin');
        set_config('logocompact42', 'company-compact.png', 'core_admin');
        set_config('favicon42', 'company-favicon.png', 'core_admin');

        $logo = company_branding::get_company_file_url('logo', 120, 80);
        $compactlogo = company_branding::get_company_file_url('logocompact', 300, 300);
        $favicon = company_branding::get_company_file_url('favicon');

        $this->assertInstanceOf(\moodle_url::class, $logo);
        $this->assertInstanceOf(\moodle_url::class, $compactlogo);
        $this->assertInstanceOf(\moodle_url::class, $favicon);
        $this->assertStringContainsString('/logo42/120x80/', $logo->out(false));
        $this->assertStringContainsString('/logocompact42/300x300/', $compactlogo->out(false));
        $this->assertStringContainsString('/favicon42/64x64/', $favicon->out(false));
    }

}
