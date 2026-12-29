<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

namespace theme_projectn;

use theme_projectn\output\global_navigation;

/**
 * Tests for the Project N global navigation data provider.
 *
 * @package theme_projectn
 */
#[\PHPUnit\Framework\Attributes\CoversClass(global_navigation::class)]
final class global_navigation_test extends \advanced_testcase {
    /**
     * The four primary destinations are distinct and ordered by common tasks.
     */
    public function test_primary_destinations_are_available_in_expected_order(): void {
        $this->resetAfterTest();
        $context = global_navigation::get_template_context();

        $this->assertSame(['home', 'dashboard', 'courses', 'calendar'], array_column($context['items'], 'key'));
        $this->assertSame(
            [
                (new \moodle_url('/'))->out(false),
                (new \moodle_url('/my/'))->out(false),
                (new \moodle_url('/my/courses.php'))->out(false),
                (new \moodle_url('/calendar/view.php'))->out(false),
            ],
            array_column($context['items'], 'url')
        );
    }

    /**
     * The site home is current on both supported native home URLs.
     *
     * @param string $url Native URL.
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('site_home_urls')]
    public function test_home_destination_is_current(string $url): void {
        global $PAGE;

        $this->resetAfterTest();
        $PAGE->set_url(new \moodle_url($url));
        $context = global_navigation::get_template_context();

        $this->assertTrue($context['items'][0]['current']);
        $this->assertFalse($context['items'][1]['current']);
        $this->assertFalse($context['items'][2]['current']);
        $this->assertFalse($context['items'][3]['current']);
    }

    /**
     * @return array
     */
    public static function site_home_urls(): array {
        return [
            'root' => ['/'],
            'index' => ['/index.php'],
        ];
    }

    /**
     * The dashboard has its own current navigation destination.
     */
    public function test_dashboard_destination_is_current(): void {
        global $PAGE;

        $this->resetAfterTest();
        $PAGE->set_url(new \moodle_url('/my/'));
        $context = global_navigation::get_template_context();

        $this->assertFalse($context['items'][0]['current']);
        $this->assertTrue($context['items'][1]['current']);
        $this->assertFalse($context['items'][2]['current']);
        $this->assertFalse($context['items'][3]['current']);
    }

    /**
     * The courses destination is current on the user's course list.
     */
    public function test_courses_destination_is_current(): void {
        global $PAGE;

        $this->resetAfterTest();
        $PAGE->set_url(new \moodle_url('/my/courses.php'));
        $context = global_navigation::get_template_context();

        $this->assertFalse($context['items'][0]['current']);
        $this->assertFalse($context['items'][1]['current']);
        $this->assertTrue($context['items'][2]['current']);
        $this->assertFalse($context['items'][3]['current']);
    }

    /**
     * Calendar remains the fourth primary destination.
     */
    public function test_calendar_destination_is_current(): void {
        global $PAGE;

        $this->resetAfterTest();
        $user = $this->getDataGenerator()->create_user();
        $this->setUser($user);
        $PAGE->set_url(new \moodle_url('/calendar/view.php'));
        $context = global_navigation::get_template_context();

        $this->assertCount(4, $context['items']);
        $this->assertTrue($context['items'][3]['current']);
        $this->assertSame((new \moodle_url('/calendar/view.php'))->out(false), $context['items'][3]['url']);
    }

    /**
     * A course page does not mark a global destination current.
     */
    public function test_unrelated_page_has_no_current_global_destination(): void {
        global $PAGE;

        $this->resetAfterTest();
        $PAGE->set_url(new \moodle_url('/course/view.php', ['id' => 42]));
        $context = global_navigation::get_template_context();

        foreach ($context['items'] as $item) {
            $this->assertFalse($item['current']);
        }
    }
}
