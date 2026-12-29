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
     * Render the native page content, adding the course dashboard on /my/.
     *
     * The dashboard is prepended inside the main content placeholder, after
     * Boost has rendered the page header and navigation.
     *
     * @return string
     */
    public function main_content() {
        // Prepare the dashboard context before Boost starts rendering the main
        // content. Native APIs used by the context may still register page
        // requirements or body classes, which Moodle forbids after output starts.
        $dashboardcontext = null;
        if (isloggedin() && !isguestuser() && $this->page->url instanceof \\moodle_url) {
            // Moodle may expose the dashboard path with or without a trailing slash
            // depending on the request/rewriting layer and platform version.
            $path = rtrim($this->page->url->get_path(), '/');
            if (in_array($path, ['/my', '/my/index.php'], true)) {
                $dashboardcontext = learner_dashboard::get_template_context();
            }
        }

        $content = parent::main_content();
        if ($dashboardcontext === null) {
            return $content;
        }

        $dashboard = $this->render_from_template('theme_projectn/learner_dashboard', $dashboardcontext);
        return $dashboard . $content;
    }
}
