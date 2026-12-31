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
     * Whether the custom presentation applies to the current Moodle page.
     *
     * @param \moodle_page $page Current page.
     * @return bool
     */
    public static function applies(\moodle_page $page): bool {
        if ($page->pagetype !== 'my-index' || !isloggedin() || isguestuser()) {
            return false;
        }

        // Moodle also uses "my-index" for /my/courses.php. Restrict the custom
        // dashboard to its own native URLs so My courses stays a separate page.
        $path = $page->url instanceof \moodle_url ? rtrim($page->url->get_path(), '/') : '';
        // The dashboard and My courses share the same page type. Exclude the
        // latter by its native URL; tolerate platform-specific dashboard URLs.
        return !str_ends_with($path, '/my/courses.php');
    }

    /**
     * Whether the user teaches a course, based on Moodle's effective capabilities.
     *
     * This follows Épure's established approach instead of maintaining a list of
     * Moodle or Iomad role archetypes. Iomad course roles are recognised through
     * the capabilities they grant, including moodle/grade:viewall.
     *
     * @param \context_course $context Course context.
     * @param int $userid User id.
     * @return bool
     */
    private static function is_teaching(\context_course $context, int $userid): bool {
        global $USER;

        if (has_capability('moodle/grade:viewall', $context, $userid, false)) {
            return true;
        }

        // Respect Moodle's temporary role switch for the current user.
        if ((int) $USER->id === $userid && is_role_switched($context->instanceid)) {
            return false;
        }

        // A site administrator teaches courses they are not enrolled in.
        return is_siteadmin($userid) && !is_enrolled($context, $userid, '', true);
    }

    /**
     * Build the native course-management shortcuts available to the current user.
     *
     * Each destination is exposed only when its own effective course capability is
     * granted. The destination performs its normal Moodle/Iomad access checks again.
     *
     * @param \context_course $context Course context.
     * @param \stdClass $course Course record with native option fields.
     * @return array
     */
    private static function get_teacher_actions(\context_course $context, \stdClass $course): array {
        $actions = [];
        $navigationoptions = course_get_user_navigation_options($context, $course);
        $administrationoptions = course_get_user_administration_options($course, $context);

        if (!empty($navigationoptions->participants)) {
            $actions[] = [
                'key' => 'participants',
                'label' => get_string('teacheractionparticipants', 'theme_projectn'),
                'url' => (new \moodle_url('/user/index.php', ['id' => $course->id]))->out(false),
            ];
        }

        if (!empty($navigationoptions->grades)) {
            $actions[] = [
                'key' => 'grades',
                'label' => get_string('teacheractiongrades', 'theme_projectn'),
                // Let Moodle redirect to the last or best available native grade report.
                'url' => (new \moodle_url('/grade/report/index.php', ['id' => $course->id]))->out(false),
            ];
        }

        if (!empty($administrationoptions->update)) {
            $actions[] = [
                'key' => 'settings',
                'label' => get_string('teacheractionsettings', 'theme_projectn'),
                'url' => (new \moodle_url('/course/edit.php', ['id' => $course->id]))->out(false),
            ];
            $actions[] = [
                'key' => 'analysis',
                'label' => get_string('teacheractionanalysis', 'theme_projectn'),
                'url' => (new \moodle_url('/theme/projectn/analysis.php', ['id' => $course->id]))->out(false),
            ];
        }

        return $actions;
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
        global $USER;

        $enrolledcourses = enrol_get_my_courses(
            'id, fullname, shortname, visible, showgrades, enablecompletion, legacyfiles',
            'visible DESC, sortorder ASC',
            0
        );

        $learnercourses = [];
        $teachercourses = [];

        // Keep the dashboard concise by default while allowing administrators
        // to choose a bounded number of course cards.
        $configuredlimit = get_config('theme_projectn', 'dashboardcourseslimit');
        $courselimit = $configuredlimit === false ? 6 : (int)$configuredlimit;
        $courselimit = max(3, min(12, $courselimit));

        // Keep mobile and tablet layouts fluid while allowing a denser desktop grid.
        $configuredcolumns = get_config('theme_projectn', 'dashboarddesktopcolumns');
        $dashboardcolumns = $configuredcolumns === false ? 3 : (int)$configuredcolumns;
        if (!in_array($dashboardcolumns, [2, 3, 4], true)) {
            $dashboardcolumns = 3;
        }
        $dashboardcolumnsclass = 'projectn-course-grid--columns-' . $dashboardcolumns;

        foreach ($enrolledcourses as $course) {
            $coursecontext = \context_course::instance($course->id);
            // Épure's proven split is capability-based: an enrolled course is either
            // taught (grade:viewall) or followed. Never inspect role names/archetypes.
            $isteacher = self::is_teaching($coursecontext, (int) $USER->id);

            $card = [
                'fullname' => format_string($course->fullname),
                'shortname' => format_string($course->shortname),
                'url' => (new \moodle_url('/course/view.php', ['id' => $course->id]))->out(false),
            ];

            if ($isteacher) {
                $teachercard = $card;
                // Only prepare action links for the six cards that will be displayed.
                if (count($teachercourses) < $courselimit) {
                    $teachercard['actions'] = self::get_teacher_actions($coursecontext, $course);
                    $teachercard['hasactions'] = !empty($teachercard['actions']);
                }
                $teachercourses[] = $teachercard;
            }
            if (!$isteacher) {
                $learnercourses[] = $card;
            }
        }

        $learnercourses = array_slice($learnercourses, 0, $courselimit);
        $teachercourses = array_slice($teachercourses, 0, $courselimit);

        return [
            'learnerheading' => get_string('learnerdashboardheading', 'theme_projectn'),
            'learnerdescription' => get_string('learnerdashboarddescription', 'theme_projectn'),
            'haslearnercourses' => !empty($learnercourses),
            'dashboardcolumnsclass' => $dashboardcolumnsclass,
            'learnercourses' => $learnercourses,
            'teacherheading' => get_string('teacherdashboardheading', 'theme_projectn'),
            'teacherdescription' => get_string('teacherdashboarddescription', 'theme_projectn'),
            'teacheractionslabel' => get_string('teacheractionslabel', 'theme_projectn'),
            'hasteachercourses' => !empty($teachercourses),
            'hasanycourses' => !empty($learnercourses) || !empty($teachercourses),
            'teachercourses' => $teachercourses,
            'moreurl' => (new \moodle_url('/my/courses.php'))->out(false),
            'allcourseslabel' => get_string('learnerdashboardallcourses', 'theme_projectn'),
            'opencourselabel' => get_string('learnerdashboardopencourse', 'theme_projectn'),
            'emptytitle' => get_string('learnerdashboardemptytitle', 'theme_projectn'),
            'emptydescription' => get_string('learnerdashboardemptydescription', 'theme_projectn'),
        ];
    }
}
