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

}
