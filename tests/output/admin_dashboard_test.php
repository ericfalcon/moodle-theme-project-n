<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

namespace theme_projectn;

use theme_projectn\output\admin_dashboard;

/**
 * Tests the Project N administration task centre.
 *
 * @package theme_projectn
 * @coversDefaultClass \theme_projectn\output\admin_dashboard
 */
final class admin_dashboard_test extends \advanced_testcase {

    /**
     * Only visible, accessible native pages are exposed as task-centre links.
     *
     * @covers ::get_template_context
     */
    public function test_context_uses_native_access_and_hidden_checks(): void {
        $this->resetAfterTest();

        $visiblepage = new class {
            public $name = 'visiblepage';
            public $visiblename = 'Visible settings';

            public function check_access(): bool {
                return true;
            }

            public function is_hidden(): bool {
                return false;
            }

            public function get_settings_page_url(): \moodle_url {
                return new \moodle_url('/admin/settings.php', ['section' => 'visiblepage']);
            }
        };
        $hiddenpage = new class {
            public $name = 'hiddenpage';
            public $visiblename = 'Hidden settings';

            public function check_access(): bool {
                return true;
            }

            public function is_hidden(): bool {
                return true;
            }

            public function get_settings_page_url(): \moodle_url {
                return new \moodle_url('/admin/settings.php', ['section' => 'hiddenpage']);
            }
        };
        $deniedpage = new class {
            public $name = 'deniedpage';
            public $visiblename = 'Restricted settings';

            public function check_access(): bool {
                return false;
            }

            public function is_hidden(): bool {
                return false;
            }

            public function get_settings_page_url(): \moodle_url {
                return new \moodle_url('/admin/settings.php', ['section' => 'deniedpage']);
            }
        };
        $category = new class($visiblepage, $hiddenpage, $deniedpage) {
            public $name = 'users';
            public $visiblename = 'Users';
            private $items;

            public function __construct($visible, $hidden, $denied) {
                $this->items = [$visible, $hidden, $denied];
            }

            // A category can have no direct access while containing a page
            // that is independently available to the current administrator.
            public function check_access(): bool {
                return false;
            }

            public function is_hidden(): bool {
                return false;
            }

            public function get_children(): array {
                return $this->items;
            }
        };
        $root = new class($category) {
            private $items;

            public function __construct($category) {
                $this->items = [$category];
            }

            public function get_children(): array {
                return $this->items;
            }
        };

        $context = admin_dashboard::get_template_context($root);

        $this->assertTrue($context['hasgroups']);
        $this->assertCount(1, $context['groups']);
        $this->assertCount(1, $context['groups'][0]['pages']);
        $this->assertSame('Visible settings', $context['groups'][0]['pages'][0]['title']);
        $this->assertStringContainsString('visiblepage', $context['groups'][0]['pages'][0]['url']);
    }

    /**
     * Search matches both native page labels and their category path.
     *
     * @covers ::get_template_context
     */
    public function test_context_filters_pages_by_title_and_category_path(): void {
        $this->resetAfterTest();

        $makepage = static function(string $name, string $title): object {
            return new class($name, $title) {
                public $name;
                public $visiblename;
                public function __construct(string $name, string $title) {
                    $this->name = $name;
                    $this->visiblename = $title;
                }
                public function check_access(): bool {
                    return true;
                }
                public function is_hidden(): bool {
                    return false;
                }
                public function get_settings_page_url(): \moodle_url {
                    return new \moodle_url('/admin/settings.php', ['section' => $this->name]);
                }
            };
        };

        $userspage = $makepage('userssettings', 'Account settings');
        $coursepage = $makepage('coursesettings', 'Course settings');
        $category = new class($userspage, $coursepage) {
            public $name = 'users';
            public $visiblename = 'User management';
            private $items;
            public function __construct($users, $courses) {
                $this->items = [$users, $courses];
            }
            public function check_access(): bool {
                return true;
            }
            public function is_hidden(): bool {
                return false;
            }
            public function get_children(): array {
                return $this->items;
            }
        };
        $root = new class($category) {
            private $items;
            public function __construct($category) {
                $this->items = [$category];
            }
            public function get_children(): array {
                return $this->items;
            }
        };

        $titlematch = admin_dashboard::get_template_context($root, 'course');
        $this->assertSame(1, $titlematch['resultcount']);
        $this->assertSame('Course settings', $titlematch['groups'][0]['pages'][0]['title']);

        $pathmatch = admin_dashboard::get_template_context($root, 'management');
        $this->assertSame(2, $pathmatch['resultcount']);

        $nomatch = admin_dashboard::get_template_context($root, 'not-a-real-setting');
        $this->assertFalse($nomatch['hasgroups']);
        $this->assertSame(0, $nomatch['resultcount']);
        $this->assertSame(get_string('adminsearchnoresults', 'theme_projectn'), $nomatch['emptydescription']);
    }
}
