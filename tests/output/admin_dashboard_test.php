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

        $context = admin_dashboard::get_template_context($root);

        $this->assertTrue($context['hasgroups']);
        $this->assertCount(1, $context['groups']);
        $this->assertCount(1, $context['groups'][0]['pages']);
        $this->assertSame('Visible settings', $context['groups'][0]['pages'][0]['title']);
        $this->assertStringContainsString('visiblepage', $context['groups'][0]['pages'][0]['url']);
    }
}
