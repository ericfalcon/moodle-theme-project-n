<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * Native, read-only pedagogical analysis of a course.
 *
 * @package theme_projectn
 */

require('../../config.php');

$id = required_param('id', PARAM_INT);
$course = get_course($id);
require_login($course);

$context = context_course::instance($course->id);
// The first iteration is a teacher-facing structural report.
// Course editing permission is checked server-side; a hidden link is not security.
require_capability('moodle/course:update', $context);

$PAGE->set_url('/theme/projectn/analysis.php', ['id' => $course->id]);
$PAGE->set_course($course);
$PAGE->set_context($context);
$PAGE->set_pagelayout('incourse');
$PAGE->set_title(get_string('analysis_heading', 'theme_projectn'));
$PAGE->set_heading(format_string($course->fullname));

$analysis = \theme_projectn\output\pedagogical_analysis::analyse_course($course);

echo $OUTPUT->header();
echo $OUTPUT->render_from_template('theme_projectn/pedagogical_analysis', $analysis);
echo $OUTPUT->footer();
