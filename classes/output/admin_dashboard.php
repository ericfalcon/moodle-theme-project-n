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
 * Builds the Project N administration task cockpit from Moodle's native admin tree.
 *
 * The tree remains the source of truth for destinations, visibility and access.
 *
 * @package theme_projectn
 */
class admin_dashboard {
    /** Maximum number of direct shortcuts shown in each domain card. */
    private const MAX_SHORTCUTS = 5;

    /**
     * Build the Mustache context from the native administration tree.
     *
     * @param object $adminroot Native admin root returned by admin_get_root().
     * @return array
     */
    public static function get_template_context($adminroot): array {
        $groups = [];
        $otherlinks = [];

        foreach ($adminroot->get_children() as $node) {
            if (!self::is_available($node)) {
                continue;
            }

            if (method_exists($node, 'get_children')) {
                $links = self::collect_links($node, self::MAX_SHORTCUTS);
                if (!$links) {
                    continue;
                }

                $groups[] = [
                    'title' => format_string($node->visiblename),
                    'url' => self::get_url($node),
                    'links' => $links,
                    'icon' => self::get_icon($node->name),
                ];
                continue;
            }

            $link = self::make_link($node);
            if ($link) {
                $otherlinks[] = $link;
            }
        }

        if ($otherlinks) {
            $groups[] = [
                'title' => get_string('admin_dashboard_other', 'theme_projectn'),
                'url' => (new \moodle_url('/admin/index.php'))->out(false),
                'links' => array_slice($otherlinks, 0, self::MAX_SHORTCUTS),
                'icon' => 'fa-cog',
            ];
        }

        return [
            'title' => get_string('admin_dashboard_title', 'theme_projectn'),
            'intro' => get_string('admin_dashboard_intro', 'theme_projectn'),
            'groups' => $groups,
            'hasgroups' => !empty($groups),
            'nativeadminurl' => (new \moodle_url('/admin/index.php'))->out(false),
            'searchurl' => (new \moodle_url('/admin/search.php'))->out(false),
        ];
    }

    /**
     * Check visibility and access using the node's native methods.
     *
     * @param object $node
     * @return bool
     */
    private static function is_available($node): bool {
        if (!method_exists($node, 'check_access') || !method_exists($node, 'is_hidden')) {
            return false;
        }

        return !$node->is_hidden() && $node->check_access();
    }

    /**
     * Collect accessible leaf pages under a native category.
     *
     * @param object $category
     * @param int $limit
     * @return array
     */
    private static function collect_links($category, int $limit): array {
        $links = [];

        foreach ($category->get_children() as $child) {
            if (!self::is_available($child)) {
                continue;
            }

            if (method_exists($child, 'get_children')) {
                foreach (self::collect_links($child, $limit - count($links)) as $link) {
                    $links[] = $link;
                    if (count($links) >= $limit) {
                        break 2;
                    }
                }
                continue;
            }

            $link = self::make_link($child);
            if ($link) {
                $links[] = $link;
            }

            if (count($links) >= $limit) {
                break;
            }
        }

        return $links;
    }

    /**
     * Convert a native linkable administration node to a safe URL and label.
     *
     * @param object $node
     * @return array|null
     */
    private static function make_link($node): ?array {
        if (!method_exists($node, 'get_settings_page_url')) {
            return null;
        }

        return [
            'title' => format_string($node->visiblename),
            'url' => self::get_url($node),
        ];
    }

    /**
     * Resolve a native administration URL without rebuilding its parameters.
     *
     * @param object $node
     * @return string
     */
    private static function get_url($node): string {
        $url = $node->get_settings_page_url();
        return $url instanceof \moodle_url ? $url->out(false) : (string)$url;
    }

    /**
     * Return a restrained Font Awesome icon based on a native category identifier.
     *
     * @param string $name
     * @return string
     */
    private static function get_icon(string $name): string {
        $icons = [
            'users' => 'fa-users',
            'courses' => 'fa-graduation-cap',
            'grades' => 'fa-chart-bar',
            'appearance' => 'fa-palette',
            'plugins' => 'fa-puzzle-piece',
            'security' => 'fa-shield-alt',
            'server' => 'fa-server',
            'iomad' => 'fa-building',
        ];

        foreach ($icons as $needle => $icon) {
            if (strpos($name, $needle) !== false) {
                return $icon;
            }
        }

        return 'fa-folder-open';
    }
}
