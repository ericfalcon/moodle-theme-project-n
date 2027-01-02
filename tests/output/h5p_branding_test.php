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
 * Tests the H5P brand stylesheet.
 *
 * @package theme_projectn
 * @covers \theme_projectn\output\h5p_branding
 */
final class h5p_branding_test extends \advanced_testcase {
    public function test_renderer_adds_projectn_stylesheet_after_native_h5p_styles(): void {
        global $PAGE;
        $this->resetAfterTest();
        // Renderer selection follows the active theme; the test runner may use Boost by default.
        $PAGE->force_theme('projectn');
        // H5P's library autoloader provides the H5PFileStorage interface used by file_storage.
        \\core_h5p\\local\\library\\autoloader::register();
        $renderer = $PAGE->get_renderer('core_h5p');
        $this->assertInstanceOf(core_h5p_renderer::class, $renderer);
        $styles = [];
        $renderer->h5p_alter_styles($styles, [], 'div');
        $this->assertNotEmpty($styles);
        $last = end($styles);
        $this->assertStringContainsString('/theme/projectn/h5p.php', $last->path);
        $this->assertStringContainsString('brand=', $last->version);
    }

    public function test_stylesheet_contains_h5p_theme_variables_and_legacy_overrides(): void {
        $css = h5p_branding::css('#2559A8');
        $this->assertStringContainsString('--h5p-theme-main-cta-base:', $css);
        $this->assertStringContainsString('.h5p-joubelui-button', $css);
        $this->assertStringContainsString('.h5p-course-presentation', $css);
        $this->assertStringContainsString('.h5p-interactive-video', $css);
        $this->assertStringContainsString('.h5p-audio-inner', $css);
    }

    public function test_invalid_colour_uses_safe_default(): void {
        $this->assertStringContainsString(
            '--h5p-theme-main-cta-base:#0F6CBF;',
            h5p_branding::css('red;body{display:none}')
        );
    }

    public function test_brand_colour_changes_generated_stylesheet(): void {
        $blue = h5p_branding::css('#2559A8');
        $purple = h5p_branding::css('#663399');
        $this->assertNotSame($blue, $purple);
        $this->assertStringContainsString('#663399', $purple);
    }
}
