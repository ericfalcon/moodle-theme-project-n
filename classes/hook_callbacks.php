<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

namespace theme_projectn;

defined('MOODLE_INTERNAL') || die();

/**
 * Output hook callbacks for Project N.
 *
 * @package theme_projectn
 */
class hook_callbacks {
    /**
     * Add the global accessibility repairs.
     *
     * Moodle remains responsible for contextual navigation, access checks,
     * course navigation, breadcrumbs and administration menus.
     *
     * @param \core\hook\output\before_standard_top_of_body_html_generation $hook
     */
    public static function before_standard_top_of_body_html_generation(
        \core\hook\output\before_standard_top_of_body_html_generation $hook
    ): void {
        global $PAGE;

        // A theme hook can be dispatched while another theme is active.
        if ($PAGE->theme->name !== 'projectn') {
            return;
        }

        // Apply the shared ARIA repairs on every Project N page, including
        // guest-facing pages. The module only changes known, narrowly scoped
        // Moodle/IOMAD markup and uses translated names for the two moremenus.
        if (!during_initial_install()) {
            $PAGE->requires->js_call_amd('theme_projectn/aria_repair', 'init', [
                [],
                [
                    'site' => get_string('menusite', 'theme_projectn'),
                    'page' => get_string('menupage', 'theme_projectn'),
                ],
                [
                    'updates' => get_string('repairupdates', 'theme_projectn'),
                    'changes' => get_string('repairchanges', 'theme_projectn'),
                    'progress' => get_string('courseprogress', 'theme_projectn'),
                ],
            ]);
        }
    }
}
