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
     * Add the theme's learner dashboard while Moodle is building the page header.
     *
     * This follows the renderer lifecycle used by mature Moodle themes: the page
     * type is checked before the main content has started rendering. In
     * particular, no page body classes or other page metadata are changed from
     * main_content(), which is too late in Moodle's output lifecycle.
     *
     * @return string
     */
    public function full_header() {
        $header = parent::full_header();

        if (!learner_dashboard::applies($this->page)) {
            return $header;
        }

        $context = learner_dashboard::get_template_context();
        return $header . $this->render_from_template('theme_projectn/learner_dashboard', $context);
    }
}
