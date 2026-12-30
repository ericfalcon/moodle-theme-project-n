<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// This file is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

// Behat loads plugin contexts before config.php, so this file must not require MOODLE_INTERNAL.

require_once(__DIR__ . '/../../../../lib/behat/behat_base.php');

/**
 * Project N Behat steps for platform-specific test fixtures.
 *
 * @package    theme_projectn
 * @category   test
 * @copyright  2026 Eric Falcon
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class behat_theme_projectn extends behat_base {
    /**
     * Ensure test users belong to a company on Iomad.
     *
     * Iomad redirects users without a company to the site home and filters their
     * course access. On Moodle this step is deliberately a no-op, so the same
     * feature can exercise both platforms.
     *
     * @Given /^the users belong to an IOMAD company when IOMAD is installed$/
     */
    public function users_belong_to_iomad_company_when_installed(): void {
        global $CFG, $DB;

        $legacy = file_exists($CFG->dirroot . '/local/iomad/lib/iomad.php');
        $renamed = !$legacy && class_exists('\local_iomad\iomad');
        if (!$legacy && !$renamed) {
            return;
        }

        $tables = $renamed ? [
            'company' => 'local_iomad_companies',
            'company_users' => 'local_iomad_company_users',
            'department' => 'local_iomad_company_departments',
        ] : [
            'company' => 'company',
            'company_users' => 'company_users',
            'department' => 'department',
        ];

        $companytable = $tables['company'];
        $usertable = $tables['company_users'];
        $departmenttable = $tables['department'];

        $company = $DB->get_record($companytable, ['shortname' => 'projectntests']);
        if (!$company) {
            $category = \core_course_category::create(['name' => 'Project N Behat']);
            $companycolumns = $DB->get_columns($companytable);
            $companydata = [
                'name' => 'Project N Behat',
                'shortname' => 'projectntests',
                'city' => 'Lyon',
                'country' => 'FR',
                'theme' => 'projectn',
                'headingcolor' => '',
                'linkcolor' => '',
                'maincolor' => '',
                'customcss' => '',
            ];
            $categoryfield = isset($companycolumns['coursecategoryid']) ? 'coursecategoryid' : 'category';
            $companydata[$categoryfield] = $category->id;
            $companydata = array_intersect_key($companydata, $companycolumns);
            $companyid = $DB->insert_record($companytable, (object) $companydata);
        } else {
            $companyid = (int) $company->id;
        }

        $departmentcolumns = $DB->get_columns($departmenttable);
        $companyfield = isset($departmentcolumns['companyid']) ? 'companyid' : 'company';
        $parentfield = isset($departmentcolumns['parentid']) ? 'parentid' : 'parent';
        $department = $DB->get_record($departmenttable, [
            $companyfield => $companyid,
            $parentfield => 0,
        ]);
        if (!$department) {
            $departmentdata = [
                'name' => 'Project N Behat',
                'shortname' => 'projectntests',
                $companyfield => $companyid,
                $parentfield => 0,
            ];
            $departmentdata = array_intersect_key($departmentdata, $departmentcolumns);
            $departmentid = $DB->insert_record($departmenttable, (object) $departmentdata);
        } else {
            $departmentid = (int) $department->id;
        }

        // All non-admin users created by the feature belong to the same test company.
        $users = $DB->get_records_select(
            'user',
            "deleted = 0 AND username NOT IN ('guest', 'admin')"
        );
        $membershipcolumns = $DB->get_columns($usertable);
        foreach ($users as $user) {
            if ($DB->record_exists($usertable, ['userid' => $user->id])) {
                continue;
            }
            $membership = [
                'companyid' => $companyid,
                'userid' => $user->id,
                'managertype' => 0,
                'departmentid' => $departmentid,
            ];
            $membership = array_intersect_key($membership, $membershipcolumns);
            $DB->insert_record($usertable, (object) $membership);
        }
    }
}
