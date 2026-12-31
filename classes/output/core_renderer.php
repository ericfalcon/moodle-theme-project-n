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
 * Project N core renderer.
 *
 * @package theme_projectn
 */
class core_renderer extends \theme_boost\output\core_renderer {

    /**
     * Return the current company's logo, falling back to the native site logo.
     *
     * @param int|null $maxwidth Maximum width.
     * @param int $maxheight Maximum height.
     * @return \\moodle_url|false
     */
    public function get_logo_url($maxwidth = null, $maxheight = 200) {
        $companylogo = company_branding::get_company_file_url('logo', $maxwidth, $maxheight);
        return $companylogo ?: parent::get_logo_url($maxwidth, $maxheight);
    }

    /**
     * Return the current company's compact logo, falling back to Boost.
     *
     * @param int $maxwidth Maximum width.
     * @param int $maxheight Maximum height.
     * @return \\moodle_url|false
     */
    public function get_compact_logo_url($maxwidth = 300, $maxheight = 300) {
        $companylogo = company_branding::get_company_file_url('logocompact', $maxwidth, $maxheight);
        if (!$companylogo) {
            // Do not display another company's or the platform's compact logo
            // when this company has a primary logo but no compact variant.
            $companylogo = company_branding::get_company_file_url('logo', $maxwidth, $maxheight);
        }
        return $companylogo ?: parent::get_compact_logo_url($maxwidth, $maxheight);
    }

    /**
     * Return the current company's favicon, falling back to the native favicon.
     *
     * @return \\moodle_url
     */
    public function favicon() {
        $companyfavicon = company_branding::get_company_file_url('favicon');
        return $companyfavicon ?: parent::favicon();
    }

    /**
     * Add the current Iomad company's native appearance settings to the page.
     *
     * The company is resolved by Iomad itself. Moodle-only installations and
     * users without an active company receive the unchanged Boost head output.
     *
     * @return string
     */
    public function standard_head_html() {
        $output = parent::standard_head_html();
        $companycss = company_branding::get_css();

        if ($companycss !== '') {
            $output .= '<style id="theme-projectn-company-branding">' . $companycss . '</style>';
        }

        return $output;
    }

    /**
     * Present the native Moodle dashboard with a view suited to each course role.
     *
     * The role distinction only selects a presentation template. Enrolments,
     * roles, capabilities and course access remain managed by Moodle and Iomad.
     *
     * @return string
     */
    public function full_header() {
        $header = parent::full_header();

        // Render the global navigation after Boost's page header. The earlier
        // before_standard_top_of_body hook runs before Boost's fixed navbar and
        // caused the navigation to be covered on tablet and desktop widths.
        $navigation = '';
        $excludedlayouts = ['login', 'popup', 'embedded', 'maintenance', 'print', 'secure'];
        if (isloggedin() && !isguestuser() && !in_array($this->page->pagelayout, $excludedlayouts, true)) {
            $navigation = $this->render_from_template(
                'theme_projectn/global_navigation',
                global_navigation::get_template_context()
            );
        }

        // Add concise orientation without replacing native page content or controls.
        $intro = $this->render_first_impression_intro();

        if (!learner_dashboard::applies($this->page)) {
            return $header . $navigation . $intro;
        }

        $context = learner_dashboard::get_template_context();
        $dashboard = '';
        // Respect the user's native dashboard configuration. Keep block_manager's
        // default visibility rules so hidden blocks remain manageable while editing.
        // If myoverview is present, it remains the learner course list. Without it,
        // render learner cards only when learner course assignments actually exist.
        $this->page->blocks->load_blocks();
        $hasnativeoverview = $this->page->blocks->is_block_present('myoverview');

        if (!$hasnativeoverview && !empty($context['haslearnercourses'])) {
            $dashboard .= $this->render_from_template('theme_projectn/dashboard_learner', $context);
        }

        // Teaching assignments add a distinct management view with capability-based actions.
        if (!empty($context['hasteachercourses'])) {
            $dashboard .= $this->render_from_template('theme_projectn/dashboard_teacher', $context);
        }

        // When the native overview is present, it owns its own empty state.
        // The Project N learner fallback is rendered only when that block is absent.

        return $header . $navigation . $intro . $dashboard;
    }

    /**
     * Render orientation panels on the site home and native My courses page.
     *
     * @return string
     */
    private function render_first_impression_intro(): string {
        $path = $this->page->url instanceof \moodle_url ? $this->page->url->get_path() : '';
        $path = rtrim($path, '/');

        if ($this->page->pagelayout === 'frontpage' || $path === '/index.php' || $path === '') {
            $authenticated = isloggedin() && !isguestuser();
            $context = [
                'variant' => 'home',
                'eyebrow' => get_string('sitehomeeyebrow', 'theme_projectn'),
                'description' => get_string('sitehomedescription', 'theme_projectn'),
                'actions' => [
                    [
                        'label' => get_string($authenticated ? 'sitehomecourses' : 'sitehomelogin', 'theme_projectn'),
                        'url' => (new \moodle_url($authenticated ? '/my/courses.php' : '/login/index.php'))->out(false),
                        'primary' => true,
                    ],
                    [
                        'label' => get_string($authenticated ? 'sitehomedashboard' : 'sitehomecatalogue', 'theme_projectn'),
                        'url' => (new \moodle_url($authenticated ? '/my/' : '/course/index.php'))->out(false),
                        'primary' => false,
                    ],
                ],
            ];
            return $this->render_from_template('theme_projectn/page_intro', $context);
        }

        if ($path === '/my/courses.php' || str_ends_with($path, '/my/courses.php')) {
            $context = [
                'variant' => 'courses',
                'eyebrow' => get_string('mycourseseyebrow', 'theme_projectn'),
                'description' => get_string('mycoursesdescription', 'theme_projectn'),
                'actions' => [
                    [
                        'label' => get_string('mycoursesdashboard', 'theme_projectn'),
                        'url' => (new \moodle_url('/my/'))->out(false),
                        'primary' => false,
                    ],
                ],
            ];
            return $this->render_from_template('theme_projectn/page_intro', $context);
        }

        return '';
    }
}
