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
 * Builds the colour layer used inside H5P's isolated content frame.
 *
 * @package theme_projectn
 */
class h5p_branding {
    /**
     * Return a cacheable stylesheet URL carrying only a validated public colour.
     *
     * The endpoint does not need a Moodle session: the active company is
     * resolved here, in the authenticated page request, before the URL is made.
     *
     * @return \moodle_url
     */
    public static function stylesheet_url(): \moodle_url {
        return new \moodle_url('/theme/projectn/h5p.php', [
            'brand' => ltrim(company_branding::get_brand_colour(), '#'),
            'rev' => theme_get_revision(),
        ]);
    }

    /**
     * Generate H5P theme variables and overrides for legacy content types.
     *
     * @param string|null $brand Candidate brand colour.
     * @return string
     */
    public static function css(?string $brand): string {
        $brand = self::normalise($brand) ?? '#0F6CBF';
        $main = self::contrast_colour($brand);
        $on = self::relative_luminance($main) > 0.5 ? '#111418' : '#FFFFFF';
        $dark = self::mix($main, '#000000', 0.15);
        $darker = self::mix($main, '#000000', 0.3);
        $tint = static fn(float $ratio): string => self::mix($brand, '#FFFFFF', $ratio);

        $variables = [
            '--h5p-theme-main-cta-base' => $main,
            '--h5p-theme-main-cta-dark' => $dark,
            '--h5p-theme-main-cta-light' => self::mix($main, '#FFFFFF', 0.12),
            '--h5p-theme-contrast-cta' => $on,
            '--h5p-theme-contrast-cta-white' => $main,
            '--h5p-theme-focus' => $main,
            '--h5p-theme-secondary-contrast-cta-hover' => $tint(0.92),
            '--h5p-theme-background' => $tint(0.98),
            '--h5p-theme-alternative-light' => $tint(0.97),
            '--h5p-theme-alternative-base' => $tint(0.94),
            '--h5p-theme-alternative-dark' => $tint(0.88),
            '--h5p-theme-alternative-darker' => $tint(0.8),
            '--h5p-theme-stroke-1' => $tint(0.85),
            '--h5p-theme-stroke-2' => $tint(0.92),
        ];
        $css = ':root{';
        foreach ($variables as $name => $value) {
            $css .= $name . ':' . $value . ';';
        }
        $css .= '}';

        $rules = [
            '.h5p-joubelui-button,.joubel-simple-rounded-button,.h5p-question-buttons .h5p-joubelui-button'
                => "background:{$main};color:{$on}",
            '.h5p-joubelui-button:hover,.h5p-joubelui-button:focus,.joubel-simple-rounded-button:hover,'
                . '.joubel-simple-rounded-button:focus' => "background:{$dark};color:{$on}",
            '.h5p-joubelui-button:active,.joubel-simple-rounded-button:active'
                => "background:{$darker};box-shadow:inset 0 4px 0 {$darker}",
            '.joubel-progress-circle-active-border,.h5p-joubelui-score-bar-progress' => "background-color:{$main}",
            '.h5p-joubelui-progressbar-background' => "background-color:{$darker}",
            '.h5p-question-feedback,.joubel-icon-edit .h5p-icon-circle:before,.joubel-icon-edit .h5p-icon-pencil:before'
                => "color:{$main}",
            '.h5p-course-presentation .h5p-summary-score-meter>span' => "background-color:{$main}",
            '.h5p-interactive-video .h5p-text-interaction>.h5p-interaction-button,'
                . '.h5p-interactive-video .h5p-table-interaction>.h5p-interaction-button'
                => "background-color:{$main};color:{$on}",
            '.h5p-interactive-video .h5p-text-interaction:hover>.h5p-interaction-button,'
                . '.h5p-interactive-video .h5p-table-interaction:hover>.h5p-interaction-button'
                => "background-color:{$dark}",
            '.h5p-interactive-video .h5p-poster.goto-clickable-visualize,'
                . '.h5p-interactive-video .h5p-dialog.goto-clickable-visualize .h5p-dialog-inner'
                => "border-color:{$main}",
            '.h5p-interactive-video :focus-visible' => "outline-color:{$main}",
            '.ui-state-active,.ui-widget-content .ui-state-active,.ui-widget-header .ui-state-active'
                => "border-color:{$dark};background:{$main};color:{$on}",
            '.h5p-course-presentation .h5p-progressbar .h5p-progressbar-part-show'
                => "background:{$main};filter:none",
            '.h5p-course-presentation .h5p-element-button' => "background:{$main};color:{$on}",
            '.h5p-course-presentation .h5p-element-button:hover,.h5p-course-presentation .h5p-element-button:focus'
                => "background:{$dark}",
            '.h5p-course-presentation .h5p-progressbar a:focus,.h5p-course-presentation .h5p-footer [role="button"]:focus,'
                . '.h5p-content:not(.using-mouse) .h5p-course-presentation .h5p-wrapper:focus::after'
                => "outline-color:{$main}",
            '.h5p-audio-inner:not(.h5p-audio-transparent) .h5p-audio-minimal-button'
                => "background:{$main};border-color:{$main};color:{$on}",
            '.h5p-audio-inner:not(.h5p-audio-transparent) .h5p-audio-minimal-button:hover,'
                . '.h5p-audio-inner:not(.h5p-audio-transparent) .h5p-audio-minimal-play-paused,'
                . '.h5p-audio-inner:not(.h5p-audio-transparent) .h5p-audio-minimal-pause'
                => "background:{$dark};border-color:{$dark};color:{$on}",
        ];
        foreach ($rules as $selector => $declarations) {
            $css .= $selector . '{' . $declarations . '}';
        }
        return $css;
    }

    /**
     * Validate and normalise a hex colour.
     *
     * @param string|null $colour Candidate.
     * @return string|null
     */
    private static function normalise(?string $colour): ?string {
        if ($colour === null || !preg_match('/^#?([a-f0-9]{3}|[a-f0-9]{6})$/i', trim($colour), $matches)) {
            return null;
        }
        $hex = strtoupper($matches[1]);
        if (strlen($hex) === 3) {
            $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
        }
        return '#' . $hex;
    }

    /** @param string $hex Hex colour. @return float */
    private static function relative_luminance(string $hex): float {
        $channels = [];
        foreach (str_split(ltrim($hex, '#'), 2) as $part) {
            $value = hexdec($part) / 255;
            $channels[] = $value <= 0.04045 ? $value / 12.92 : (($value + 0.055) / 1.055) ** 2.4;
        }
        return 0.2126 * $channels[0] + 0.7152 * $channels[1] + 0.0722 * $channels[2];
    }

    /** @param string $colour Hex colour. @return string */
    private static function contrast_colour(string $colour): string {
        $whitecontrast = 1.05 / (self::relative_luminance($colour) + 0.05);
        $darkcontrast = (self::relative_luminance($colour) + 0.05) / 0.05;
        // H5P CTA text is normally white; darken very light brand colours enough
        // to retain at least 4.5:1 against white, rather than shipping unreadable text.
        if ($whitecontrast >= 4.5) {
            return $colour;
        }
        if ($darkcontrast >= 4.5) {
            return '#111418';
        }
        return $colour;
    }

    /** @param string $from Hex colour. @param string $to Hex colour. @param float $ratio Mix ratio. @return string */
    private static function mix(string $from, string $to, float $ratio): string {
        $a = array_map('hexdec', str_split(ltrim($from, '#'), 2));
        $b = array_map('hexdec', str_split(ltrim($to, '#'), 2));
        $out = '#';
        foreach ($a as $index => $value) {
            $out .= sprintf('%02X', (int)round($value * (1 - $ratio) + $b[$index] * $ratio));
        }
        return $out;
    }
}
