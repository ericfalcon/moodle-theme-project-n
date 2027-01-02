<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * Public, cacheable H5P stylesheet. Its only input is a validated hex colour.
 *
 * @package theme_projectn
 */

// phpcs:disable moodle.Files.RequireLogin.Missing
define('NO_MOODLE_COOKIES', true);
define('NO_DEBUG_DISPLAY', true);
require(__DIR__ . '/../../config.php');

$brand = optional_param('brand', '', PARAM_ALPHANUM);
$css = theme_projectn\output\h5p_branding::css($brand);

header('Content-Type: text/css; charset=utf-8');
header('Cache-Control: public, max-age=31536000, immutable');
header('Content-Length: ' . strlen($css));
echo $css;
