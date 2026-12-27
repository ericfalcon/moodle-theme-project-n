<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

namespace theme_projectn;

use theme_projectn\output\learner_dashboard;

global $CFG;
require_once($CFG->dirroot . '/message/output/popup/tests/base.php');

/**
 * Tests for the learner/teacher course dashboard data provider.
 *
 * @package theme_projectn
 */
#[\PHPUnit\Framework\Attributes\CoversClass(learner_dashboard::class)]
final class learner_dashboard_test extends \advanced_testcase {

    use \message_popup_test_helper;

    /**
     * The dashboard applies only to the authenticated user's native dashboard page.
     */
    public function test_applies_uses_moodle_page_type_and_authentication(): void {
        $this->resetAfterTest();
        $user = $this->getDataGenerator()->create_user();
        $this->setUser($user);

        global $PAGE;
        $PAGE->set_pagetype('my-index');
        $this->assertTrue(learner_dashboard::applies($PAGE));

        $PAGE->set_pagetype('course-view');
        $this->assertFalse(learner_dashboard::applies($PAGE));
    }

    /**
     * A user without active course enrolments receives the common empty state.
     */
    public function test_empty_state_for_user_without_enrolments(): void {
        $this->resetAfterTest();
        $user = $this->getDataGenerator()->create_user();
        $this->setUser($user);

        $context = learner_dashboard::get_template_context();

        $this->assertFalse($context['haslearnercourses']);
        $this->assertSame([], $context['learnercourses']);
        $this->assertFalse($context['hasteachercourses']);
        $this->assertSame([], $context['teachercourses']);
        $this->assertFalse($context['hasanycourses']);
        $this->assertNotEmpty($context['emptytitle']);
        $this->assertSame(0, $context['unreadnotificationcount']);
        $this->assertFalse($context['hasunreadnotifications']);
        $this->assertStringContainsString(
            '/message/output/popup/notifications.php',
            $context['notificationsurl']
        );
        global $OUTPUT;
        $summary = $OUTPUT->render_from_template('theme_projectn/dashboard_notifications', $context);
        $this->assertStringNotContainsString('projectn-notification-summary', $summary);
    }

    /**
     * The dashboard count reflects unread notifications from Moodle's native API.
     */
    public function test_unread_notification_count_uses_native_message_api(): void {
        $this->resetAfterTest();
        $user = $this->getDataGenerator()->create_user();
        $sender = $this->getDataGenerator()->create_user();
        $this->setUser($user);

        $this->send_fake_unread_popup_notification(
            $sender,
            $user,
            'Project N popup notification count test'
        );

        $context = learner_dashboard::get_template_context();
        $this->assertSame(1, $context['unreadnotificationcount']);
        $this->assertTrue($context['hasunreadnotifications']);
        global $OUTPUT;
        $summary = $OUTPUT->render_from_template('theme_projectn/dashboard_notifications', $context);
        $this->assertStringContainsString('projectn-notification-summary', $summary);
        $this->assertStringContainsString('/message/output/popup/notifications.php', $summary);
    }

    /**
     * A student enrolment appears in the learner section with a native URL.
     */
    public function test_student_course_is_classified_as_learner(): void {
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course([
            'fullname' => 'Formation apprenant',
            'shortname' => 'LEARN-01',
        ]);
        $user = $this->getDataGenerator()->create_user();
        $this->setUser($user);

        $studentroles = get_archetype_roles('student');
        $studentrole = reset($studentroles);
        $this->getDataGenerator()->enrol_user($user->id, $course->id, $studentrole->id);

        $context = learner_dashboard::get_template_context();

        $this->assertTrue($context['haslearnercourses']);
        $this->assertCount(1, $context['learnercourses']);
        $this->assertSame('Formation apprenant', $context['learnercourses'][0]['fullname']);
        $this->assertStringContainsString(
            '/course/view.php?id=' . $course->id,
            $context['learnercourses'][0]['url']
        );
        $this->assertFalse($context['hasteachercourses']);
        $this->assertArrayNotHasKey('progresspercent', $context['learnercourses'][0]);
        $this->assertArrayNotHasKey('nextactivityurl', $context['learnercourses'][0]);
    }

    /**
     * A non-editing teacher archetype is classified in the teacher section.
     */
    public function test_teacher_course_is_classified_as_teacher(): void {
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course([
            'fullname' => 'Formation enseignée',
            'shortname' => 'TEACH-01',
        ]);
        $user = $this->getDataGenerator()->create_user();
        $this->setUser($user);

        $teacherroles = get_archetype_roles('teacher');
        $teacherrole = reset($teacherroles);
        $this->getDataGenerator()->enrol_user($user->id, $course->id, $teacherrole->id);

        $context = learner_dashboard::get_template_context();

        $this->assertFalse($context['haslearnercourses']);
        $this->assertTrue($context['hasteachercourses']);
        $this->assertCount(1, $context['teachercourses']);
        $this->assertSame('Formation enseignée', $context['teachercourses'][0]['fullname']);
        $this->assertStringContainsString(
            '/course/view.php?id=' . $course->id,
            $context['teachercourses'][0]['url']
        );
        $actionkeys = array_column($context['teachercourses'][0]['actions'], 'key');
        $this->assertSame(['participants', 'grades'], $actionkeys);
        $this->assertStringContainsString(
            '/user/index.php?id=' . $course->id,
            $context['teachercourses'][0]['actions'][0]['url']
        );
        $this->assertStringContainsString(
            '/grade/report/index.php?id=' . $course->id,
            $context['teachercourses'][0]['actions'][1]['url']
        );
    }

    /**
     * Editing teachers receive the native course settings shortcut through course:update.
     */
    public function test_course_settings_shortcut_requires_effective_update_capability(): void {
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course([
            'fullname' => 'Course settings capability',
            'shortname' => 'TEACH-SETTINGS',
        ]);
        $user = $this->getDataGenerator()->create_user();
        $this->setUser($user);

        $editingroles = get_archetype_roles('editingteacher');
        $editingrole = reset($editingroles);
        $this->getDataGenerator()->enrol_user($user->id, $course->id, $editingrole->id);

        $context = learner_dashboard::get_template_context();
        $actions = $context['teachercourses'][0]['actions'];
        $actionkeys = array_column($actions, 'key');

        $this->assertContains('settings', $actionkeys);
        $settingsaction = array_values(array_filter($actions, static function(array $action): bool {
            return $action['key'] === 'settings';
        }))[0];
        $this->assertStringContainsString('/course/edit.php?id=' . $course->id, $settingsaction['url']);
    }

    /**
     * One account can be a learner in one course and a teacher in another.
     */
    public function test_user_can_appear_in_both_sections(): void {
        $this->resetAfterTest();
        $learnercourse = $this->getDataGenerator()->create_course([
            'fullname' => 'Formation suivie',
            'shortname' => 'LEARN-02',
        ]);
        $teachercourse = $this->getDataGenerator()->create_course([
            'fullname' => 'Formation animée',
            'shortname' => 'TEACH-02',
        ]);
        $user = $this->getDataGenerator()->create_user();
        $this->setUser($user);

        $studentroles = get_archetype_roles('student');
        $studentrole = reset($studentroles);
        $this->getDataGenerator()->enrol_user($user->id, $learnercourse->id, $studentrole->id);

        $teacherroles = get_archetype_roles('teacher');
        $teacherrole = reset($teacherroles);
        $this->getDataGenerator()->enrol_user($user->id, $teachercourse->id, $teacherrole->id);

        $context = learner_dashboard::get_template_context();

        $this->assertCount(1, $context['learnercourses']);
        $this->assertSame('Formation suivie', $context['learnercourses'][0]['fullname']);
        $this->assertCount(1, $context['teachercourses']);
        $this->assertSame('Formation animée', $context['teachercourses'][0]['fullname']);
    }


    /**
     * A course with both native learner and teacher assignments appears in both views.
     */
    public function test_same_course_can_appear_in_both_sections_for_multiple_roles(): void {
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course([
            'fullname' => 'Formation à double rôle',
            'shortname' => 'DUAL-ROLE',
        ]);
        $user = $this->getDataGenerator()->create_user();
        $this->setUser($user);

        $studentroles = get_archetype_roles('student');
        $studentrole = reset($studentroles);
        $this->getDataGenerator()->enrol_user($user->id, $course->id, $studentrole->id);

        $teacherroles = get_archetype_roles('teacher');
        $teacherrole = reset($teacherroles);
        role_assign($teacherrole->id, $user->id, \context_course::instance($course->id)->id);

        $context = learner_dashboard::get_template_context();

        $this->assertSame('Formation à double rôle', $context['learnercourses'][0]['fullname']);
        $this->assertSame('Formation à double rôle', $context['teachercourses'][0]['fullname']);
    }

    /**
     * Iomad teaching archetypes are recognised through the native role archetype.
     */
    public function test_iomad_company_course_editor_capability_is_classified_as_teacher(): void {
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course([
            'fullname' => 'Formation Iomad',
            'shortname' => 'IOMAD-TEACH',
        ]);
        $user = $this->getDataGenerator()->create_user();
        $this->setUser($user);

        $roleid = create_role(
            'Iomad company course editor',
            'iomadcourseeditorfixture',
            'Iomad course editor test role',
            'companycourseeditor'
        );
        $coursecontext = \context_course::instance($course->id);
        assign_capability('moodle/grade:viewall', CAP_ALLOW, $roleid, $coursecontext->id);
        // Moodle's native helper also allows course:enrolreview to view participants.
        assign_capability('moodle/course:enrolreview', CAP_ALLOW, $roleid, $coursecontext->id);
        assign_capability('gradereport/grader:view', CAP_ALLOW, $roleid, $coursecontext->id);

        // Enrol with the Iomad-like role: the capability, not its archetype name,
        // is what identifies the teaching assignment.
        $this->getDataGenerator()->enrol_user($user->id, $course->id, $roleid);

        $context = learner_dashboard::get_template_context();

        $this->assertFalse($context['haslearnercourses']);
        $this->assertTrue($context['hasteachercourses']);
        $this->assertCount(1, $context['teachercourses']);
        $this->assertSame('Formation Iomad', $context['teachercourses'][0]['fullname']);
        $this->assertSame(['participants', 'grades'], array_column($context['teachercourses'][0]['actions'], 'key'));
    }

    /**
     * A manager with grade:viewall remains a learner when enrolled as a student and also gets the teacher view.
     */
    public function test_manager_with_grade_viewall_capability_appears_in_both_sections(): void {
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course([
            'fullname' => 'Formation de gestion',
            'shortname' => 'MANAGER-01',
        ]);
        $user = $this->getDataGenerator()->create_user();
        $this->setUser($user);

        $studentroles = get_archetype_roles('student');
        $studentrole = reset($studentroles);
        $this->getDataGenerator()->enrol_user($user->id, $course->id, $studentrole->id);

        $managerroles = get_archetype_roles('manager');
        $managerrole = reset($managerroles);
        role_assign($managerrole->id, $user->id, \context_course::instance($course->id)->id);

        $context = learner_dashboard::get_template_context();

        $this->assertTrue($context['hasteachercourses']);
        $this->assertTrue($context['haslearnercourses']);
        $this->assertSame('Formation de gestion', $context['learnercourses'][0]['fullname']);
        $this->assertSame('Formation de gestion', $context['teachercourses'][0]['fullname']);
    }
}
