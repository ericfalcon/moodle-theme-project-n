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
     * Present the native Moodle dashboard with a view suited to each course role.
     *
     * The role distinction only selects a presentation template. Enrolments,
     * roles, capabilities and course access remain managed by Moodle and Iomad.
     *
     * @return string
     */
    public function full_header() {
        $header = parent::full_header();

        if (!learner_dashboard::applies($this->page)) {
            return $header;
        }

        $context = learner_dashboard::get_template_context();
        // Render the native notification summary once, even when both course views apply.
        $dashboard = $this->render_from_template('theme_projectn/dashboard_notifications', $context);

        if (!empty($context['haslearnercourses'])) {
            $dashboard .= $this->render_from_template('theme_projectn/dashboard_learner', $context);
        }

        if (!empty($context['hasteachercourses'])) {
            $dashboard .= $this->render_from_template('theme_projectn/dashboard_teacher', $context);
        }

        if (empty($context['hasanycourses'])) {
            $dashboard .= $this->render_from_template('theme_projectn/dashboard_learner', $context);
        }

        return $header . $dashboard;
    }
}
