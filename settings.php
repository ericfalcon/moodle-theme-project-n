<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

defined('MOODLE_INTERNAL') || die();

if ($ADMIN->fulltree) {
    $settings = new admin_settingpage(
        'theme_projectn_dashboard_settings',
        get_string('settingsgeneral', 'theme_projectn')
    );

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

    $ADMIN->add('themes', $settings);
}
