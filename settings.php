<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

defined('MOODLE_INTERNAL') || die();

if ($ADMIN->fulltree) {
    // Register the task cockpit in the native administration tree. Its access
    // remains protected by Moodle's platform configuration capability.
    if (!$ADMIN->locate('theme_projectn_admin')) {
        $ADMIN->add('themes', new admin_externalpage(
            'theme_projectn_admin',
            get_string('admin_dashboard_title', 'theme_projectn'),
            new moodle_url('/theme/projectn/admin.php'),
            'moodle/site:config'
        ));
    }

    // Moodle creates the theme's admin_settingpage before including this file.
    // Add settings to that instance; do not create or register a second page.
    $settings->add(new admin_setting_configselect(
        'theme_projectn/dashboardcourseslimit',
        get_string('dashboardcourseslimit', 'theme_projectn'),
        get_string('dashboardcourseslimit_desc', 'theme_projectn'),
        6,
        [
            3 => 3,
            6 => 6,
            9 => 9,
            12 => 12,
        ]
    ));

    $settings->add(new admin_setting_configselect(
        'theme_projectn/dashboarddesktopcolumns',
        get_string('dashboarddesktopcolumns', 'theme_projectn'),
        get_string('dashboarddesktopcolumns_desc', 'theme_projectn'),
        3,
        [2 => 2, 3 => 3, 4 => 4]
    ));
}
