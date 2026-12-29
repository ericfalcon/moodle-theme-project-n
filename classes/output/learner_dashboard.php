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
 * Data provider for the learner dashboard.
 *
 * Courses are classified from role assignments in each course context. Moodle
 * remains responsible for enrolment, capability evaluation and access control.
 *
 * @package theme_projectn
 */
class learner_dashboard {
    /** Maximum number of course cards displayed in each section. */
    private const COURSE_LIMIT = 6;

    /** Iomad role shortnames identifying company-level teaching assignments. */
    private const IOMAD_TEACHER_ROLES = ['companycourseeditor', 'companycoursenoeditor'];

    /**
     * Build the Mustache context for the learner dashboard.
     *
     * @return array
     */
    public static function get_template_context(): array {
        global $DB, $USER, $CFG;

        $enrolledcourses = enrol_get_my_courses(
            'id, fullname, shortname, visible, enablecompletion',
            'visible DESC, sortorder ASC',
            0
        );

        // Load role archetypes once. Custom roles without an archetype are
        // additionally detected through their effective course capabilities.
        $roles = $DB->get_records('role', [], '', 'id, shortname, archetype');
        $learnercourses = [];
        $teachercourses = [];

        foreach ($enrolledcourses as $course) {
            $coursecontext = \context_course::instance($course->id);
            $assignedroles = get_user_roles($coursecontext, $USER->id, true);
            $isteacher = false;

            foreach ($assignedroles as $assignedrole) {
                $roleid = $assignedrole->roleid;
                $archetype = $roles[$roleid]->archetype ?? '';

                if (in_array($roles[$roleid]->shortname ?? '', self::IOMAD_TEACHER_ROLES, true)
                        || in_array($archetype, ['editingteacher', 'teacher'], true)) {
                    $isteacher = true;
                    break;
                }
            }

            // Custom teaching roles may not have a standard Moodle archetype.
            // Do not let broad manager/admin roles trigger this fallback.
            if (!$isteacher && empty($assignedroles)) {
                $isteacher = has_capability('moodle/course:update', $coursecontext, $USER)
                    || has_capability('moodle/grade:viewall', $coursecontext, $USER);
            } else if (!$isteacher) {
                $hascustomrole = false;
                foreach ($assignedroles as $assignedrole) {
                    $roleid = $assignedrole->roleid;
                    if (empty($roles[$roleid]->archetype)) {
                        $hascustomrole = true;
                        break;
                    }
                }
                if ($hascustomrole) {
                    $isteacher = has_capability('moodle/course:update', $coursecontext, $USER)
                        || has_capability('moodle/grade:viewall', $coursecontext, $USER);
                }
            }

            $courseurl = new \moodle_url('/course/view.php', ['id' => $course->id]);
            $card = [
                // Retain the course object only until visible cards are selected.
                'course' => $course,
                'fullname' => format_string($course->fullname),
                'shortname' => format_string($course->shortname),
                'url' => $courseurl->out(false),
                'hasprogress' => false,
                'hasnextactivity' => false,
            ];

            if ($isteacher) {
                $teachercourses[] = $card;
            } else {
                // The enrolment API has already restricted this list to the
                // current user's active course enrolments.
                $learnercourses[] = $card;
            }
        }

        $learnercourses = array_slice($learnercourses, 0, self::COURSE_LIMIT);
        $teachercourses = array_slice($teachercourses, 0, self::COURSE_LIMIT);

        // Completion, next activities and calendar actions are limited to the
        // learner cards that will be displayed.
        $upcomingactions = [];
        // The action-event API relies on constants declared by calendar/lib.php.
        // Dashboard rendering does not otherwise guarantee that this library is loaded.
        if (!empty($learnercourses)) {
            require_once($CFG->dirroot . '/calendar/lib.php');
        }
        $now = time();
        $actionwindow = $now + (30 * DAYSECS);

        foreach ($learnercourses as &$card) {
            $course = $card['course'];

            // Retrieve actionable calendar events through Moodle's calendar action API.
            // This honours activity callbacks, user/group overrides and visibility.
            $actionevents = \core_calendar\local\api::get_action_events_by_course(
                $course,
                $now,
                $actionwindow,
                null,
                5
            );

            foreach ($actionevents as $actionevent) {
                $action = $actionevent->get_action();
                $eventtime = $actionevent->get_times()->get_sort_time()->getTimestamp();
                $actionurl = $action->get_url();
                $hasactionurl = $action->is_actionable() && $actionurl instanceof \moodle_url;

                $upcomingactions[] = [
                    'name' => format_string($actionevent->get_name()),
                    'coursename' => format_string($course->fullname),
                    'date' => userdate($eventtime, get_string('strftimedatetime', 'langconfig')),
                    'datetime' => gmdate('c', $eventtime),
                    'timestamp' => $eventtime,
                    'hasurl' => $hasactionurl,
                    'url' => $hasactionurl ? $actionurl->out(false) : '',
                    'actionlabel' => format_string($action->get_name()),
                ];
            }

            unset($card['course']);

            if (empty($course->enablecompletion)) {
                continue;
            }

            $completioninfo = new \completion_info($course);
            $activities = $completioninfo->get_activities();
            $trackablecount = 0;
            $completedcount = 0;
            $nextactivity = null;

            // Moodle exposes completion state per activity, not through a
            // get_progress_percentage() method on completion_info.
            foreach ($activities as $cm) {
                if (!$cm->uservisible || !$completioninfo->is_enabled($cm)) {
                    continue;
                }

                $trackablecount++;
                $completiondata = $completioninfo->get_data($cm, false, $USER->id);
                if ($completiondata->completionstate >= COMPLETION_COMPLETE) {
                    $completedcount++;
                } else if ($nextactivity === null) {
                    $nextactivity = $cm;
                }
            }

            if ($trackablecount > 0) {
                $progress = (int) round(($completedcount / $trackablecount) * 100);
                $card['hasprogress'] = true;
                $card['progresspercent'] = $progress;
                $card['progresslabel'] = get_string(
                    'learnerdashboardprogress',
                    'theme_projectn',
                    $progress
                );
            }

            if ($nextactivity !== null && $nextactivity->url instanceof \moodle_url) {
                // Use the URL supplied by Moodle's course-module information.
                // Module endpoints are not assumed to share a universal view.php route.
                $card['hasnextactivity'] = true;
                $card['nextactivitylabel'] = get_string(
                    'learnerdashboardnextactivity',
                    'theme_projectn'
                );
                $card['nextactivityname'] = format_string($nextactivity->name);
                $card['nextactivityurl'] = $nextactivity->url->out(false);
            }
        }
        unset($card);

        foreach ($teachercourses as &$card) {
            unset($card['course']);
        }
        unset($card);

        // Merge events from the displayed learner courses and keep the five
        // nearest actions, independently of the number of enrolled courses.
        usort($upcomingactions, static function($left, $right): int {
            return $left['timestamp'] <=> $right['timestamp'];
        });
        $upcomingactions = array_slice($upcomingactions, 0, 5);
        foreach ($upcomingactions as &$upcomingaction) {
            unset($upcomingaction['timestamp']);
        }
        unset($upcomingaction);

        // Count unread notifications from Moodle's native notifications table.
        // Do not call the external API's execute() method from a renderer: its
        // validate_context() resets the page output and can add body classes
        // after the HTTP response header has already started.
        // This is the same recipient/read-state filter used by Moodle's API.
        $unreadnotificationcount = $DB->count_records_select(
            'notifications',
            'useridto = :useridto AND timeread IS NULL',
            ['useridto' => (int) $USER->id]
        );

        return [
            'hasnotifications' => true,
            'unreadnotificationcount' => $unreadnotificationcount,
            'unreadnotificationscountlabel' => get_string(
                'unreadnotificationscount',
                'theme_projectn',
                $unreadnotificationcount
            ),
            'notificationsheading' => get_string('notificationsheading', 'theme_projectn'),
            'notificationsdescription' => get_string('notificationsdescription', 'theme_projectn'),
            'notificationpreferencesurl' => (new \moodle_url('/message/notificationpreferences.php'))->out(false),
            'notificationpreferenceslabel' => get_string('notificationpreferences', 'theme_projectn'),
            'hasupcomingactions' => !empty($upcomingactions),
            'upcomingactions' => $upcomingactions,
            'upcomingactionsheading' => get_string('upcomingactionsheading', 'theme_projectn'),
            'upcomingactionsdescription' => get_string('upcomingactionsdescription', 'theme_projectn'),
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
            'morelabel' => get_string('learnerdashboardmore', 'theme_projectn'),
            'emptytitle' => get_string('learnerdashboardemptytitle', 'theme_projectn'),
            'emptydescription' => get_string('learnerdashboardemptydescription', 'theme_projectn'),
            'teacheremptytitle' => get_string('teacherdashboardemptytitle', 'theme_projectn'),
            'teacheremptydescription' => get_string('teacherdashboardemptydescription', 'theme_projectn'),
        ];
    }
}
