<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

namespace theme_projectn;

use theme_projectn\output\learner_dashboard;

/**
 * Tests for the learner/teacher course dashboard data provider.
 *
 * @package theme_projectn
 */
#[\PHPUnit\Framework\Attributes\CoversClass(learner_dashboard::class)]
final class learner_dashboard_test extends \advanced_testcase {

    /**
     * The dashboard applies only to the authenticated user's native dashboard page.
     */
    public function test_applies_uses_moodle_page_type_and_authentication(): void {
        $this->resetAfterTest();
        $user = $this->getDataGenerator()->create_user();
        $this->setUser($user);

        global $PAGE;
        foreach (['/my/', '/my/index.php'] as $url) {
            $PAGE->set_url($url);
            $PAGE->set_pagetype('my-index');
            $this->assertTrue(learner_dashboard::applies($PAGE), 'The native dashboard URL must be recognised: ' . $url);
        }

        // The native My courses page has the same Moodle page type but a distinct URL.
        $PAGE->set_url('/my/courses.php');
        $PAGE->set_pagetype('my-index');
        $this->assertFalse(learner_dashboard::applies($PAGE));

        $PAGE->set_url('/course/view.php', ['id' => 42]);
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
    }

    /**
     * The learner empty state puts its next step beside the explanation.
     */
    public function test_learner_empty_state_renders_a_contextual_next_step(): void {
        $this->resetAfterTest();
        $user = $this->getDataGenerator()->create_user();
        $this->setUser($user);

        global $PAGE;
        set_config('theme', 'projectn');
        $PAGE->set_url('/my/');

        $context = learner_dashboard::get_template_context();
        $renderer = $PAGE->get_renderer('core');

        $learnerhtml = $renderer->render_from_template('theme_projectn/dashboard_learner', $context);
        $this->assert_empty_state_action_markup($learnerhtml, $context['moreurl'], $context['allcourseslabel']);
    }

    /**
     * Assert that the empty-state action follows its explanation inside the state, with no duplicate header action.
     *
     * @param string $html Rendered dashboard HTML.
     * @param string $url Native Moodle destination.
     * @param string $label Existing Moodle language string.
     */
    private function assert_empty_state_action_markup(string $html, string $url, string $label): void {
        $document = new \DOMDocument();
        $previous = libxml_use_internal_errors(true);
        $document->loadHTML($html);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $xpath = new \DOMXPath($document);
        $emptyxpath = '//*[contains(concat(" ", normalize-space(@class), " "), " projectn-learner-dashboard__empty ")]';
        $emptycontainers = $xpath->query($emptyxpath);
        $this->assertSame(1, $emptycontainers->length, 'Exactly one empty state must be rendered.');

        $empty = $emptycontainers->item(0);
        $actions = $xpath->query(
            './/a[contains(concat(" ", normalize-space(@class), " "), " projectn-learner-dashboard__empty-action ")]',
            $empty
        );
        $this->assertSame(1, $actions->length, 'The next step must appear exactly once inside the empty state.');

        $action = $actions->item(0);
        $this->assertSame($url, $action->getAttribute('href'));
        $this->assertSame($label, trim($action->textContent));

        $orderedaction = $xpath->query(
            './h3/following-sibling::p[1]/following-sibling::a[contains(concat(" ", normalize-space(@class), " "), " projectn-learner-dashboard__empty-action ")]',
            $empty
        );
        $this->assertSame(1, $orderedaction->length, 'The action must follow the explanatory paragraph.');

        $headeractions = $xpath->query(
            '//*[contains(concat(" ", normalize-space(@class), " "), " projectn-learner-dashboard__header ")]'
                . '//a[contains(concat(" ", normalize-space(@class), " "), " projectn-learner-dashboard__more ")]',
            $document
        );
        $this->assertSame(0, $headeractions->length, 'The empty state must not duplicate the header action.');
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
        $this->assertContains('analysis', $actionkeys);
        $analysisaction = array_values(array_filter($actions, static function(array $action): bool {
            return $action['key'] === 'analysis';
        }))[0];
        $this->assertStringContainsString('/theme/projectn/analysis.php?id=' . $course->id, $analysisaction['url']);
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
     * Effective teaching capability takes precedence over an additional learner assignment.
     */
    public function test_same_course_is_classified_by_effective_teaching_capability(): void {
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

        $this->assertFalse($context['haslearnercourses']);
        $this->assertTrue($context['hasteachercourses']);
        $this->assertCount(1, $context['teachercourses']);
        $this->assertSame('Formation à double rôle', $context['teachercourses'][0]['fullname']);
    }

    /**
     * The Iomad company course editor capability grants the teaching presentation.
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
     * A manager with grade:viewall is presented as teaching, regardless of role names.
     */
    public function test_manager_with_grade_viewall_capability_is_classified_as_teacher(): void {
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
        $this->assertFalse($context['haslearnercourses']);
        $this->assertSame('Formation de gestion', $context['teachercourses'][0]['fullname']);
    }

    /**
     * The administrator can control the number of course cards within safe bounds.
     */
    public function test_dashboard_course_limit_setting_is_applied_to_both_spaces(): void {
        $this->resetAfterTest();
        set_config('dashboardcourseslimit', 3, 'theme_projectn');

        $user = $this->getDataGenerator()->create_user();
        $this->setUser($user);
        $studentroles = get_archetype_roles('student');
        $studentrole = reset($studentroles);
        $teacherroles = get_archetype_roles('teacher');
        $teacherrole = reset($teacherroles);

        for ($i = 1; $i <= 5; $i++) {
            $learnercourse = $this->getDataGenerator()->create_course([
                'fullname' => 'Learner course ' . $i,
                'shortname' => 'LIMIT-L-' . $i,
            ]);
            $this->getDataGenerator()->enrol_user($user->id, $learnercourse->id, $studentrole->id);

            $teachercourse = $this->getDataGenerator()->create_course([
                'fullname' => 'Teacher course ' . $i,
                'shortname' => 'LIMIT-T-' . $i,
            ]);
            $this->getDataGenerator()->enrol_user($user->id, $teachercourse->id, $teacherrole->id);
        }

        $context = learner_dashboard::get_template_context();

        $this->assertCount(3, $context['learnercourses']);
        $this->assertCount(3, $context['teachercourses']);
    }


    /**
     * The desktop card density setting is exposed and invalid values fall back safely.
     */
    public function test_dashboard_desktop_columns_setting_is_exposed_and_validated(): void {
        $this->resetAfterTest();
        $user = $this->getDataGenerator()->create_user();
        $this->setUser($user);

        set_config('dashboarddesktopcolumns', 2, 'theme_projectn');
        $context = learner_dashboard::get_template_context();
        $this->assertSame('projectn-course-grid--columns-2', $context['dashboardcolumnsclass']);

        set_config('dashboarddesktopcolumns', 99, 'theme_projectn');
        $context = learner_dashboard::get_template_context();
        $this->assertSame('projectn-course-grid--columns-3', $context['dashboardcolumnsclass']);
    }

}
