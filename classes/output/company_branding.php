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
     * Return the CSS configured for the current Iomad company.
     *
     * @return string
     */
    public static function get_css(): string {
        global $DB;

        $iomadclass = null;
        if (class_exists('\\local_iomad\\iomad')) {
            $iomadclass = '\\local_iomad\\iomad';
        } else if (class_exists('\\iomad')) {
            $iomadclass = '\\iomad';
        }

        // Moodle installations without Iomad must remain fully independent.
        if ($iomadclass === null || !method_exists($iomadclass, 'get_my_companyid')) {
            return '';
        }

        $companyid = (int)$iomadclass::get_my_companyid(\\context_system::instance(), false);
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
     * @param \\stdClass $company Company record.
     * @return string
     */
    public static function build_css(\\stdClass $company): string {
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
