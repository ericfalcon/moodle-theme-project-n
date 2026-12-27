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
 * Supplies native course data for the learner and teacher dashboard views.
 *
 * Moodle and Iomad remain responsible for enrolments, role assignments,
 * capabilities and access control. This class only prepares presentation data.
 *
 * @package theme_projectn
 */
class learner_dashboard {

    /**
     * Moodle and Iomad role archetypes which represent teaching assignments.
     *
     * Iomad declares its company course roles as archetypes, so no role
     * shortnames or locally invented role classification are needed here.
     */
    private const TEACHER_ARCHETYPES = [
        'editingteacher',
        'teacher',
        'companycourseeditor',
        'companycoursenoneditor',
    ];

    /**
     * Whether the custom presentation applies to the current Moodle page.
     *
     * @param \moodle_page $page Current page.
     * @return bool
     */
    public static function applies(\moodle_page $page): bool {
        return $page->pagetype === 'my-index' && isloggedin() && !isguestuser();
    }

    /**
     * Build the Mustache context from the user's native course enrolments.
     *
     * No progress, next-activity or calendar aggregation is performed here:
     * those are Moodle features with their own native interfaces.
     *
     * @return array
     */
    public static function get_template_context(): array {
        global $DB, $USER;

        $enrolledcourses = enrol_get_my_courses(
            'id, fullname, shortname, visible',
            'visible DESC, sortorder ASC',
            0
        );

        $roles = $DB->get_records('role', [], '', 'id, archetype');
        $learnercourses = [];
        $teachercourses = [];

        foreach ($enrolledcourses as $course) {
            $coursecontext = \context_course::instance($course->id);
            $assignedroles = get_user_roles($coursecontext, $USER->id, true);
            $islearner = false;
            $isteacher = false;

            foreach ($assignedroles as $assignedrole) {
                $archetype = $roles[$assignedrole->roleid]->archetype ?? '';
                if (in_array($archetype, self::TEACHER_ARCHETYPES, true)) {
                    $isteacher = true;
                } else if ($archetype === 'student') {
                    $islearner = true;
                }
            }

            $card = [
                'fullname' => format_string($course->fullname),
                'shortname' => format_string($course->shortname),
                'url' => (new \moodle_url('/course/view.php', ['id' => $course->id]))->out(false),
            ];

            if ($isteacher) {
                $teachercourses[] = $card;
            }
            // Enrolment through Moodle's native course API remains the fallback
            // for learner presentation when no explicit student archetype exists.
            if ($islearner || !$isteacher) {
                $learnercourses[] = $card;
            }
        }

        $learnercourses = array_slice($learnercourses, 0, 6);
        $teachercourses = array_slice($teachercourses, 0, 6);

        return [
            'learnerheading' => get_string('learnerdashboardheading', 'theme_projectn'),
            'learnerdescription' => get_string('learnerdashboarddescription', 'theme_projectn'),
            'haslearnercourses' => !empty($learnercourses),
            'learnercourses' => $learnercourses,
            'teacherheading' => get_string('teacherdashboardheading', 'theme_projectn'),
            'teacherdescription' => get_string('teacherdashboarddescription', 'theme_projectn'),
            'hasteachercourses' => !empty($teachercourses),
            'hasanycourses' => !empty($learnercourses) || !empty($teachercourses),
            'teachercourses' => $teachercourses,
            'moreurl' => (new \moodle_url('/my/courses.php'))->out(false),
            'allcourseslabel' => get_string('learnerdashboardallcourses', 'theme_projectn'),
            'opencourselabel' => get_string('learnerdashboardopencourse', 'theme_projectn'),
            'emptytitle' => get_string('learnerdashboardemptytitle', 'theme_projectn'),
            'emptydescription' => get_string('learnerdashboardemptydescription', 'theme_projectn'),
            'teacheremptytitle' => get_string('teacherdashboardemptytitle', 'theme_projectn'),
            'teacheremptydescription' => get_string('teacherdashboardemptydescription', 'theme_projectn'),
        ];
    }
}
