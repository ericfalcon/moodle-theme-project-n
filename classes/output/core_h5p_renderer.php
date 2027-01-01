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
 * H5P renderer that applies the active Moodle/Iomad brand colour inside content frames.
 *
 * @package theme_projectn
 */
class core_h5p_renderer extends \core_h5p\output\renderer {
    /**
     * Append the Project N brand stylesheet after Moodle's native H5P styles.
     *
     * @param \stdClass[] $styles Stylesheets to load.
     * @param array $libraries H5P libraries.
     * @param string $embedtype Embed type.
     */
    public function h5p_alter_styles(&$styles, array $libraries, string $embedtype) {
        parent::h5p_alter_styles($styles, $libraries, $embedtype);
        $url = h5p_branding::stylesheet_url();
        $styles[] = (object)[
            'path' => $url->out_omit_querystring(),
            'version' => '?' . $url->get_query_string(false),
        ];
    }
}
