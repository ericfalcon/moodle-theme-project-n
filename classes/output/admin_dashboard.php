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
 * Builds the Project N administration task centre from Moodle's native admin tree.
 *
 * @package theme_projectn
 */
class admin_dashboard {

    /** @var string Internal page name used to register the Project N task centre. */
    private const OWN_PAGE = 'theme_projectn_admin';

    /**
     * Return accessible administration categories and pages.
     *
     * @param object|null $root Optional admin tree root, mainly for isolated tests.
     * @param string $query Optional search term.
     * @return array
     */
    public static function get_template_context(?object $root = null, string $query = ''): array {
        if ($root === null) {
            // The complete tree is required: this overview is not a partial admin branch.
            $root = \admin_get_root(false, true);
        }

        $query = trim($query);
        $groups = [];
        $ungrouped = [];

        foreach (self::children($root) as $node) {
            // Categories are containers, not destinations. Their access state must
            // not prune descendants: Moodle/Iomad may expose a permitted child page
            // even when the category itself has no direct access rule.
            if (method_exists($node, 'get_children')) {
                $pages = self::filter_pages(self::collect_pages($node, []), $query);
                if ($pages) {
                    $groups[] = [
                        'id' => self::safe_id((string)($node->name ?? 'administration')),
                        'title' => format_string((string)($node->visiblename ?? get_string('administration'))),
                        'pages' => $pages,
                        'count' => count($pages),
                        'countlabel' => get_string('adminentrycount', 'theme_projectn', count($pages)),
                    ];
                }
            } else if (self::is_available($node)) {
                $ungrouped = array_merge($ungrouped, self::page_context($node, []));
            }
        }

        $ungrouped = self::filter_pages($ungrouped, $query);
        if ($ungrouped) {
            $groups[] = [
                'id' => 'projectn-admin-other',
                'title' => get_string('adminother', 'theme_projectn'),
                'pages' => $ungrouped,
                'count' => count($ungrouped),
                'countlabel' => get_string('adminentrycount', 'theme_projectn', count($ungrouped)),
            ];
        }

        $resultcount = array_sum(array_column($groups, 'count'));
        return [
            'eyebrow' => get_string('admincentreeyebrow', 'theme_projectn'),
            'description' => get_string('admincentredescription', 'theme_projectn'),
            'hasgroups' => !empty($groups),
            'groups' => $groups,
            'emptydescription' => $query === '' ?
                get_string('admincentreempty', 'theme_projectn') :
                get_string('adminsearchnoresults', 'theme_projectn'),
            'searchquery' => $query,
            'hasquery' => $query !== '',
            'resultcount' => $resultcount,
            'resultlabel' => get_string('adminsearchresultcount', 'theme_projectn', $resultcount),
            'searchlabel' => get_string('adminsearchlabel', 'theme_projectn'),
            'searchplaceholder' => get_string('adminsearchplaceholder', 'theme_projectn'),
            'searchbutton' => get_string('adminsearchbutton', 'theme_projectn'),
            'clearsearch' => get_string('adminsearchclear', 'theme_projectn'),
            'nativeurl' => (new \moodle_url('/admin/index.php'))->out(false),
            'nativelabel' => get_string('adminopenfull', 'theme_projectn'),
        ];
    }

    /**
     * Filter pages by their visible title and native category path.
     *
     * @param array $pages
     * @param string $query
     * @return array
     */
    private static function filter_pages(array $pages, string $query): array {
        if ($query === '') {
            return $pages;
        }

        $needle = \core_text::strtolower($query);
        return array_values(array_filter($pages, static function(array $page) use ($needle): bool {
            $haystack = \core_text::strtolower($page['title'] . ' ' . $page['description']);
            return strpos($haystack, $needle) !== false;
        }));
    }

    /**
     * Return children for legacy Iomad and modern Moodle admin tree objects.
     *
     * @param object $node
     * @return array
     */
    private static function children(object $node): array {
        if (!method_exists($node, 'get_children')) {
            return [];
        }
        $children = $node->get_children();
        return is_array($children) ? $children : [];
    }

    /**
     * Apply native access and hidden-state checks. Fail closed if access is unknown.
     *
     * @param object $node
     * @return bool
     */
    private static function is_available(object $node): bool {
        if (!method_exists($node, 'check_access') || !$node->check_access()) {
            return false;
        }
        return !method_exists($node, 'is_hidden') || !$node->is_hidden();
    }

    /**
     * Recursively collect linkable pages from one native administration category.
     *
     * @param object $node
     * @param array $path
     * @return array
     */
    private static function collect_pages(object $node, array $path): array {
        if (method_exists($node, 'get_children')) {
            $nextpath = $path;
            if (!empty($node->visiblename)) {
                $nextpath[] = format_string((string)$node->visiblename);
            }
            $pages = [];
            foreach (self::children($node) as $child) {
                $pages = array_merge($pages, self::collect_pages($child, $nextpath));
            }
            return $pages;
        }

        return self::page_context($node, $path);
    }

    /**
     * Convert a native admin page into a safe template link.
     *
     * @param object $node
     * @param array $path
     * @return array
     */
    private static function page_context(object $node, array $path): array {
        if (!self::is_available($node) || ($node->name ?? '') === self::OWN_PAGE) {
            return [];
        }

        $url = null;
        if (method_exists($node, 'get_settings_page_url')) {
            $url = $node->get_settings_page_url();
        } elseif (!empty($node->url)) {
            $url = new \moodle_url($node->url);
        }

        if (!$url instanceof \moodle_url) {
            return [];
        }

        return [[
            'title' => format_string((string)($node->visiblename ?? $node->name ?? '')),
            'description' => implode(' · ', $path),
            'url' => $url->out(false),
        ]];
    }

    /**
     * Make a stable, CSS-safe heading identifier from an admin tree name.
     *
     * @param string $name
     * @return string
     */
    private static function safe_id(string $name): string {
        $id = preg_replace('/[^a-z0-9_-]+/i', '-', $name);
        return 'projectn-admin-' . trim((string)$id, '-');
    }
}
