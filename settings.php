<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

defined('MOODLE_INTERNAL') || die();

// Register a dedicated platform-administration entry. The page itself calls
// admin_externalpage_setup(), so Moodle performs the authoritative access check.
if ($hassiteconfig) {
    $ADMIN->add('themes', new admin_externalpage(
        'theme_projectn_admin',
        get_string('admincentre', 'theme_projectn'),
        $CFG->wwwroot . '/theme/projectn/admin.php',
        'moodle/site:config'
    ));
}


if ($ADMIN->fulltree) {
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


if ($ADMIN->fulltree) {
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
