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
