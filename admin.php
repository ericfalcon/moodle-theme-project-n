<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

require_once(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/adminlib.php');

admin_externalpage_setup('theme_projectn_admin');

$PAGE->set_url(new moodle_url('/theme/projectn/admin.php'));
$PAGE->set_title(get_string('admin_dashboard_title', 'theme_projectn'));
$PAGE->set_heading(get_string('admin_dashboard_title', 'theme_projectn'));

$adminroot = admin_get_root(false, true);
$context = \theme_projectn\output\admin_dashboard::get_template_context($adminroot);

echo $OUTPUT->header();
echo $OUTPUT->render_from_template('theme_projectn/admin_dashboard', $context);
echo $OUTPUT->footer();
