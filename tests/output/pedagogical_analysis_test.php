<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

namespace theme_projectn;

use theme_projectn\output\pedagogical_analysis;

/**
 * Tests for the native structural pedagogical analysis.
 *
 * @package theme_projectn
 */
#[\PHPUnit\Framework\Attributes\CoversClass(pedagogical_analysis::class)]
final class pedagogical_analysis_test extends \advanced_testcase {
    /**
     * A forum can support more than one ABC-LD dimension.
     */
    public function test_forum_suggestions_are_non_exclusive(): void {
        $this->assertSame(
            ['discussion', 'collaboration'],
            pedagogical_analysis::suggest_dimensions('forum')
        );
    }

    /**
     * Unknown third-party modules remain unclassified, not discarded.
     */
    public function test_unknown_module_has_no_automatic_suggestion(): void {
        $this->assertSame([], pedagogical_analysis::suggest_dimensions('thirdpartyactivity'));
    }

    /**
     * Resource types receive only indicative acquisition suggestions.
     */
    public function test_resource_suggestion_is_limited_to_acquisition(): void {
        $this->assertSame(['acquisition'], pedagogical_analysis::suggest_dimensions('resource'));
    }

    /**
     * All six ABC-LD dimensions are exposed in a stable order.
     */
    public function test_all_six_dimensions_are_available(): void {
        $dimensions = pedagogical_analysis::get_dimensions();
        $this->assertSame(
            ['acquisition', 'discussion', 'investigation', 'practice', 'collaboration', 'production'],
            array_keys($dimensions)
        );
        $this->assertCount(6, $dimensions);
    }
    /**
     * The report counts visible course modules and keeps suggestions non-exclusive.
     */
    public function test_course_analysis_counts_visible_modules_without_learner_data(): void {
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course([
            'fullname' => 'Cours de test analyse',
            'shortname' => 'ANALYSE-01',
        ]);
        $user = $this->getDataGenerator()->create_user();
        $this->setUser($user);
        $editingroles = get_archetype_roles('editingteacher');
        $editingrole = reset($editingroles);
        $this->getDataGenerator()->enrol_user($user->id, $course->id, $editingrole->id);

        $this->getDataGenerator()->create_module('forum', [
            'course' => $course->id,
            'name' => 'Espace de discussion',
        ]);
        $this->getDataGenerator()->create_module('resource', [
            'course' => $course->id,
            'name' => 'Document de référence',
        ]);

        $report = pedagogical_analysis::analyse_course($course);

        $this->assertSame(2, $report['observedcount']);
        $this->assertSame(2, $report['suggestedcount']);
        $this->assertSame(0, $report['unclassifiedcount']);
        $counts = array_column($report['dimensions'], 'count', 'label');
        $this->assertSame(1, $counts[get_string('abclddiscussion', 'theme_projectn')]);
        $this->assertSame(1, $counts[get_string('abcldcollaboration', 'theme_projectn')]);
        $this->assertSame(1, $counts[get_string('abcldacquisition', 'theme_projectn')]);
        $this->assertArrayNotHasKey('learners', $report);
        $this->assertArrayNotHasKey('grades', $report);
    }


    /**
     * The inventory preserves the course section order and module order.
     */
    public function test_course_analysis_preserves_section_and_activity_order(): void {
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course([
            'fullname' => 'Cours multi-sections',
            'shortname' => 'ANALYSE-ORDER',
            'numsections' => 3,
        ]);
        $user = $this->getDataGenerator()->create_user();
        $this->setUser($user);
        $editingroles = get_archetype_roles('editingteacher');
        $editingrole = reset($editingroles);
        $this->getDataGenerator()->enrol_user($user->id, $course->id, $editingrole->id);

        $this->getDataGenerator()->create_module('forum', [
            'course' => $course->id,
            'section' => 1,
            'name' => 'Premier forum',
        ]);
        $this->getDataGenerator()->create_module('page', [
            'course' => $course->id,
            'section' => 1,
            'name' => 'Deuxième élément',
        ]);
        $this->getDataGenerator()->create_module('resource', [
            'course' => $course->id,
            'section' => 3,
            'name' => 'Ressource section trois',
        ]);

        rebuild_course_cache($course->id, true);
        $report = pedagogical_analysis::analyse_course($course);

        $this->assertSame([0, 1, 2, 3], array_column($report['sections'], 'number'));
        $this->assertSame([0, 2, 0, 1], array_column($report['sections'], 'count'));
        $this->assertSame(
            ['Premier forum', 'Deuxième élément'],
            array_column($report['sections'][1]['items'], 'name')
        );
        $this->assertSame('Ressource section trois', $report['sections'][3]['items'][0]['name']);
        $this->assertSame(3, $report['observedcount']);
    }

    /**
     * Hidden activities are exposed to an editing teacher but not to a learner.
     */
    public function test_hidden_activity_visibility_follows_current_user_permissions(): void {
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course([
            'fullname' => 'Cours avec activité masquée',
            'shortname' => 'ANALYSE-HIDDEN',
        ]);
        $this->getDataGenerator()->create_module('page', [
            'course' => $course->id,
            'name' => 'Page visible',
        ]);
        $this->getDataGenerator()->create_module('page', [
            'course' => $course->id,
            'name' => 'Page masquée',
            'visible' => 0,
        ]);
        rebuild_course_cache($course->id, true);

        $learner = $this->getDataGenerator()->create_user();
        $studentroles = get_archetype_roles('student');
        $studentrole = reset($studentroles);
        $this->getDataGenerator()->enrol_user($learner->id, $course->id, $studentrole->id);
        $this->setUser($learner);
        $learnerreport = pedagogical_analysis::analyse_course($course);
        $this->assertSame(1, $learnerreport['observedcount']);
        $this->assertSame(['Page visible'], array_column($learnerreport['sections'][0]['items'], 'name'));

        $teacher = $this->getDataGenerator()->create_user();
        $editingroles = get_archetype_roles('editingteacher');
        $editingrole = reset($editingroles);
        $this->getDataGenerator()->enrol_user($teacher->id, $course->id, $editingrole->id);
        $this->setUser($teacher);
        $teacherreport = pedagogical_analysis::analyse_course($course);
        $this->assertSame(2, $teacherreport['observedcount']);
        $this->assertSame(
            ['Page visible', 'Page masquée'],
            array_column($teacherreport['sections'][0]['items'], 'name')
        );
    }



    /**
     * An empty course still returns a valid report with zero observed elements.
     */
    public function test_empty_course_returns_zero_counts_and_sections(): void {
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course([
            'fullname' => 'Cours sans activité',
            'shortname' => 'ANALYSE-EMPTY',
            'numsections' => 2,
        ]);
        $user = $this->getDataGenerator()->create_user();
        $this->setUser($user);
        $editingroles = get_archetype_roles('editingteacher');
        $editingrole = reset($editingroles);
        $this->getDataGenerator()->enrol_user($user->id, $course->id, $editingrole->id);

        $report = pedagogical_analysis::analyse_course($course);

        $this->assertSame(0, $report['observedcount']);
        $this->assertSame(0, $report['suggestedcount']);
        $this->assertSame(0, $report['unclassifiedcount']);
        $this->assertFalse($report['hasobserved']);
        $this->assertFalse($report['hasunclassified']);
        $this->assertCount(3, $report['sections']);
        foreach ($report['sections'] as $section) {
            $this->assertSame(0, $section['count']);
            $this->assertFalse($section['hasitems']);
            $this->assertSame([], $section['items']);
        }
    }


}
