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
 * Read-only structural analysis of a Moodle course.
 *
 * The analysis describes visible course structure only. It does not inspect
 * learner activity, grades, attempts, messages or completion records.
 *
 * @package theme_projectn
 */
class pedagogical_analysis {
    /** @var array<string, array<int, string>> Non-exclusive, indicative module mappings. */
    private const DIMENSION_HINTS = [
        'resource' => ['acquisition'],
        'page' => ['acquisition'],
        'book' => ['acquisition'],
        'url' => ['acquisition'],
        'folder' => ['acquisition'],
        'label' => ['acquisition'],
        'lesson' => ['acquisition', 'practice'],
        'scorm' => ['acquisition', 'practice'],
        'forum' => ['discussion', 'collaboration'],
        'chat' => ['discussion'],
        'assign' => ['practice', 'production'],
        'quiz' => ['practice'],
        'workshop' => ['collaboration', 'production'],
        'wiki' => ['collaboration', 'production'],
        'glossary' => ['investigation', 'production'],
        'database' => ['investigation', 'production'],
    ];

    /**
     * Return the six ABC Learning Design dimensions with translated labels.
     *
     * @return array<string, string>
     */
    public static function get_dimensions(): array {
        return [
            'acquisition' => get_string('abcldacquisition', 'theme_projectn'),
            'discussion' => get_string('abclddiscussion', 'theme_projectn'),
            'investigation' => get_string('abcldinvestigation', 'theme_projectn'),
            'practice' => get_string('abcldpractice', 'theme_projectn'),
            'collaboration' => get_string('abcldcollaboration', 'theme_projectn'),
            'production' => get_string('abcldproduction', 'theme_projectn'),
        ];
    }

    /**
     * Return indicative dimensions for a module type.
     *
     * An empty result means that the module is retained in the inventory but
     * no ABC-LD suggestion is made by this initial, deliberately conservative rule set.
     *
     * @param string $modname Moodle module component name.
     * @return string[]
     */
    public static function suggest_dimensions(string $modname): array {
        return self::DIMENSION_HINTS[$modname] ?? [];
    }

    /**
     * Analyse the course structure visible to the current user.
     *
     * @param \stdClass $course Course record.
     * @return array
     */
    public static function analyse_course(\stdClass $course): array {
        $dimensions = self::get_dimensions();
        $counts = array_fill_keys(array_keys($dimensions), 0);
        $sections = [];
        $observed = 0;
        $suggested = 0;

        $modinfo = get_fast_modinfo($course);
        $modulesbysection = [];
        foreach ($modinfo->get_cms() as $cm) {
            // Respect availability, group access and visibility as Moodle exposes them.
            if (!$cm->uservisible) {
                continue;
            }
            $modulesbysection[$cm->sectionnum][] = $cm;
        }

        foreach ($modinfo->get_section_info_all() as $sectionnum => $sectioninfo) {
            if (!$sectioninfo->uservisible) {
                continue;
            }

            $items = [];
            foreach ($modulesbysection[$sectionnum] ?? [] as $cm) {
                $hints = self::suggest_dimensions($cm->modname);
                $observed++;
                if ($hints) {
                    $suggested++;
                }
                foreach ($hints as $dimension) {
                    $counts[$dimension]++;
                }

                $items[] = [
                    'name' => format_string($cm->name),
                    'type' => $cm->modname,
                    'url' => $cm->url ? $cm->url->out(false) : '',
                    'hasurl' => !empty($cm->url),
                    'suggestions' => array_map(static function(string $key) use ($dimensions): string {
                        return $dimensions[$key];
                    }, $hints),
                    'hassuggestions' => !empty($hints),
                ];
            }

            $sections[] = [
                'name' => format_string(get_section_name($course, (int) $sectionnum)),
                'number' => (int) $sectionnum,
                'count' => count($items),
                'hasitems' => !empty($items),
                'items' => $items,
            ];
        }

        $dimensionrows = [];
        foreach ($dimensions as $key => $label) {
            $dimensionrows[] = [
                'label' => $label,
                'count' => $counts[$key],
            ];
        }

        return [
            'coursename' => format_string($course->fullname),
            'sections' => $sections,
            'hassections' => !empty($sections),
            'dimensions' => $dimensionrows,
            'observedcount' => $observed,
            'suggestedcount' => $suggested,
            'unclassifiedcount' => $observed - $suggested,
            'hasunclassified' => $observed > $suggested,
            'hasobserved' => $observed > 0,
            'methodnote' => get_string('analysis_method_note', 'theme_projectn'),
            'privacynote' => get_string('analysis_privacy_note', 'theme_projectn'),
            'suggestionnote' => get_string('analysis_suggestion_note', 'theme_projectn'),
        ];
    }
}
