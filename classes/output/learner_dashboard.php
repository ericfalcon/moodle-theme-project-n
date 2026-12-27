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
        return $page->pagetype === 'my-index' && isloggedin() && !isguestuser();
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
        global $DB, $USER;

        $enrolledcourses = enrol_get_my_courses(
            'id, fullname, shortname, visible, showgrades, enablecompletion, legacyfiles',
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

            foreach ($assignedroles as $assignedrole) {
                if (($roles[$assignedrole->roleid]->archetype ?? '') === 'student') {
                    $islearner = true;
                    break;
                }
            }
            $isteacher = self::is_teaching($coursecontext, (int) $USER->id);

            $card = [
                'fullname' => format_string($course->fullname),
                'shortname' => format_string($course->shortname),
                'url' => (new \moodle_url('/course/view.php', ['id' => $course->id]))->out(false),
            ];

            if ($isteacher) {
                $teachercard = $card;
                $teachercard['actions'] = self::get_teacher_actions($coursecontext, $course);
                $teachercard['hasactions'] = !empty($teachercard['actions']);
                $teachercourses[] = $teachercard;
            }
            // Enrolment through Moodle's native course API remains the fallback
            // for learner presentation when no explicit student archetype exists.
            if ($islearner || !$isteacher) {
                $learnercourses[] = $card;
            }
        }

        $learnercourses = array_slice($learnercourses, 0, 6);
        $teachercourses = array_slice($teachercourses, 0, 6);

        // Match the exact unread count used by Boost's native notification bell.
        // This excludes notifications that are not delivered to the web popup.
        $unreadnotificationcount = \message_popup\api::count_unread_popup_notifications((int) $USER->id);

        return [
            'unreadnotificationcount' => $unreadnotificationcount,
            'hasunreadnotifications' => $unreadnotificationcount > 0,
            'unreadnotificationscountlabel' => get_string(
                'unreadnotificationscount',
                'theme_projectn',
                $unreadnotificationcount
            ),
            'notificationsheading' => get_string('notificationsheading', 'theme_projectn'),
            'notificationsdescription' => get_string('notificationsdescription', 'theme_projectn'),
            'notificationsurl' => (new \moodle_url('/message/output/popup/notifications.php'))->out(false),
            'notificationslinklabel' => get_string('viewnotifications', 'theme_projectn'),
            'learnerheading' => get_string('learnerdashboardheading', 'theme_projectn'),
            'learnerdescription' => get_string('learnerdashboarddescription', 'theme_projectn'),
            'haslearnercourses' => !empty($learnercourses),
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
            'teacheremptytitle' => get_string('teacherdashboardemptytitle', 'theme_projectn'),
            'teacheremptydescription' => get_string('teacherdashboardemptydescription', 'theme_projectn'),
        ];
    }
}
