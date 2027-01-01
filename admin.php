<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

require('../../config.php');
require_once($CFG->libdir . '/adminlib.php');

admin_externalpage_setup('theme_projectn_admin');

$PAGE->set_url(new moodle_url('/theme/projectn/admin.php'));
$PAGE->set_title(get_string('admincentre', 'theme_projectn'));
$PAGE->set_heading(get_string('admincentre', 'theme_projectn'));

$query = optional_param('q', '', PARAM_TEXT);

echo $OUTPUT->header();
echo $OUTPUT->render_from_template(
    'theme_projectn/admin_dashboard',
    \theme_projectn\output\admin_dashboard::get_template_context(null, $query)
);
echo $OUTPUT->footer();
