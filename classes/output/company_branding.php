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
 * Reads the current Iomad company's native appearance settings.
 *
 * Iomad 4.5 stores companies in the legacy "company" table and exposes the
 * global iomad class. Iomad 5.0+ stores them in "local_iomad_companies" and
 * exposes local_iomad\iomad. The theme deliberately uses Iomad's own company
 * selector API so a user's current company and membership rules stay native.
 *
 * @package theme_projectn
 */
class company_branding {

    /**
     * Return the current company id selected by Iomad, or zero outside Iomad.
     *
     * @return int
     */
    public static function get_company_id(): int {
        global $CFG;

        // Iomad 4.5 keeps its global API in this legacy library file. The
        // namespaced Iomad 5.x API is loaded through Moodle's class autoloader.
        if (!class_exists('\\local_iomad\\iomad') && !class_exists('\\iomad') && !empty($CFG->dirroot)) {
            $iomadlibrary = $CFG->dirroot . '/local/iomad/lib/iomad.php';
            if (is_readable($iomadlibrary)) {
                require_once($iomadlibrary);
            }
        }

        $iomadclass = null;
        if (class_exists('\\local_iomad\\iomad')) {
            $iomadclass = '\\local_iomad\\iomad';
        } else if (class_exists('\\iomad')) {
            $iomadclass = '\\iomad';
        }

        if ($iomadclass === null || !method_exists($iomadclass, 'get_my_companyid')) {
            return 0;
        }

        return max(0, (int)$iomadclass::get_my_companyid(\context_system::instance(), false));
    }


    /**
     * Return the active company's native brand colour, or the site Boost colour.
     *
     * Iomad's active company is resolved by its own API. Only validated hex
     * colours are accepted; custom CSS is deliberately not parsed for a brand.
     *
     * @return string
     */
    public static function get_brand_colour(): string {
        global $DB;

        $companyid = self::get_company_id();
        if ($companyid > 0) {
            $manager = $DB->get_manager();
            $tablename = $manager->table_exists('local_iomad_companies')
                ? 'local_iomad_companies'
                : ($manager->table_exists('company') ? 'company' : '');

            if ($tablename !== '') {
                $company = $DB->get_record($tablename, ['id' => $companyid], 'id, headingcolor, linkcolor');
                if ($company) {
                    foreach (['headingcolor', 'linkcolor'] as $field) {
                        $colour = self::normalise_colour($company->{$field} ?? '');
                        if ($colour !== null) {
                            return $colour;
                        }
                    }
                }
            }
        }

        $sitecolour = self::normalise_colour((string)(get_config('theme_boost', 'brandcolor') ?: ''));
        return $sitecolour ?? '#0F6CBF';
    }

    /**
     * Validate and normalise a hex colour.
     *
     * @param string $colour Candidate colour.
     * @return string|null
     */
    private static function normalise_colour(string $colour): ?string {
        if (!preg_match('/^#?([a-f0-9]{3}|[a-f0-9]{6})$/i', trim($colour), $matches)) {
            return null;
        }
        $hex = strtoupper($matches[1]);
        if (strlen($hex) === 3) {
            $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
        }
        return '#' . $hex;
    }

    /**
     * Return a company-specific core_admin file URL, if configured.
     *
     * Iomad stores each file under a filearea suffixed with the company id.
     *
     * @param string $filearea Base file area (logo, logocompact or favicon).
     * @param int|null $maxwidth Requested maximum width.
     * @param int $maxheight Requested maximum height.
     * @return \moodle_url|null
     */
    public static function get_company_file_url(string $filearea, ?int $maxwidth = null, int $maxheight = 200): ?\moodle_url {
        $companyid = self::get_company_id();
        if ($companyid <= 0) {
            return null;
        }

        $filearea .= $companyid;
        $filename = get_config('core_admin', $filearea);
        if (empty($filename)) {
            return null;
        }

        $filepath = $filearea === 'favicon' . $companyid
            ? '64x64/'
            : ((int)$maxwidth . 'x' . (int)$maxheight . '/');

        return \moodle_url::make_pluginfile_url(
            \context_system::instance()->id,
            'core_admin',
            $filearea,
            $filepath,
            theme_get_revision(),
            $filename
        );
    }

    /**
     * Return the CSS configured for the current Iomad company.
     *
     * @return string
     */
    public static function get_css(): string {
        global $DB;

        $companyid = self::get_company_id();
        if ($companyid <= 0) {
            return '';
        }

        // The table name differs between Iomad 4.5 and 5.x. Do not query
        // either schema until its existence has been confirmed.
        $manager = $DB->get_manager();
        if ($manager->table_exists('local_iomad_companies')) {
            $tablename = 'local_iomad_companies';
        } else if ($manager->table_exists('company')) {
            $tablename = 'company';
        } else {
            return '';
        }

        $company = $DB->get_record($tablename, ['id' => $companyid]);
        if (!$company) {
            return '';
        }

        return self::build_css($company);
    }

    /**
     * Build the same company colour and custom CSS layer as Iomad Boost.
     *
     * @param \stdClass $company Company record.
     * @return string
     */
    public static function build_css(\stdClass $company): string {
        $css = '';

        if (!empty($company->linkcolor)) {
            $css .= 'a {color: ' . $company->linkcolor . '} ';
        }
        if (!empty($company->headingcolor)) {
            $css .= '.navbar {background-color: ' . $company->headingcolor . '!important} ';
        }
        if (!empty($company->maincolor)) {
            $css .= 'body, #nav-drawer {background-color: ' . $company->maincolor . '!important} ';
        }
        if (!empty($company->customcss)) {
            $css .= $company->customcss;
        }

        return $css;
    }
}
