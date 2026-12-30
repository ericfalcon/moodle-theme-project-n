<?php
// Prepare a real, non-privileged learner and an enrolled course for browser tests.
define('CLI_SCRIPT', true);
$platformdir = getenv('MOODLE_DIR');
if (!$platformdir || !is_file($platformdir . '/config.php')) {
    fwrite(STDERR, "MOODLE_DIR does not point to an installed platform.\n");
    exit(1);
}
require($platformdir . '/config.php');
require_once($CFG->dirroot . '/course/lib.php');
require_once($CFG->dirroot . '/user/lib.php');
require_once($CFG->dirroot . '/lib/enrollib.php');
require_once($CFG->dirroot . '/course/modlib.php');
require_once($CFG->dirroot . '/lib/resourcelib.php');

global $DB, $CFG;
$admin = get_admin();
\core\session\manager::set_user($admin);

// Make the site front page available to authenticated test accounts on Moodle 5.3+.
// The platform redirects /index.php to the personal dashboard when My home is disabled.
set_config('enablemyhome', 1);
// Enable the native My courses page for browser audits on fresh installations.
set_config('enablemycourses', 1);
set_config('defaulthomepage', HOMEPAGE_SITE);
set_user_preference('user_home_page_preference', HOMEPAGE_SITE, $admin->id);

$categoryid = $DB->get_field('course_categories', 'id', ['id' => 1], MUST_EXIST);
$shortname = 'projectn-learner-ci';
if ($DB->record_exists('course', ['shortname' => $shortname])) {
    $course = $DB->get_record('course', ['shortname' => $shortname], '*', MUST_EXIST);
} else {
    $course = create_course((object)[
        'category' => $categoryid,
        'fullname' => 'Project N learner validation',
        'shortname' => $shortname,
        'format' => 'topics',
        'numsections' => 2,
        'visible' => 1,
        'enablecompletion' => 1,
    ]);
}

$username = 'projectnlearner';
$password = 'ProjectN-Learner!2026';
if ($DB->record_exists('user', ['username' => $username, 'mnethostid' => $CFG->mnet_localhost_id])) {
    $learner = $DB->get_record('user', [
        'username' => $username,
        'mnethostid' => $CFG->mnet_localhost_id,
    ], '*', MUST_EXIST);
} else {
    $learner = (object)[
        'auth' => 'manual',
        'confirmed' => 1,
        'mnethostid' => $CFG->mnet_localhost_id,
        'username' => $username,
        'password' => $password,
        'firstname' => 'Project',
        'lastname' => 'Learner',
        'email' => 'projectn-learner@example.invalid',
        'emailstop' => 0,
    ];
    $learner->id = user_create_user($learner);
}
set_user_preference('user_home_page_preference', HOMEPAGE_SITE, $learner->id);

// Iomad requires an explicit tenant membership and company-course assignment
// in addition to Moodle's normal manual enrolment.
$company = null;
if ($DB->get_manager()->table_exists('local_iomad_companies')) {
    $companyid = $DB->get_field('local_iomad_companies', 'id', ['shortname' => 'projectn_ci']);
    if ($companyid) {
        $company = new \local_iomad\company($companyid);
    } else {
        $company = \local_iomad\company::create_company((object)[
            'name' => 'Project N CI',
            'shortname' => 'projectn_ci',
            'city' => 'Test City',
            'country' => 'FR',
            'theme' => 'projectn',
            'lang' => 'en',
            'timezone' => '99',
            'templates' => [],
        ]);
    }
    $company->assign_user_to_company($learner->id);
    $company->add_course($course);
} else if ($DB->get_manager()->table_exists('company') &&
        $DB->get_manager()->table_exists('company_users')) {
    // Iomad 4.5 uses the legacy company schema and global classes.
    require_once($CFG->dirroot . '/local/iomad/lib/company.php');
    require_once($CFG->dirroot . '/local/iomad/lib/user.php');
    $companyid = $DB->get_field('company', 'id', ['shortname' => 'projectn_ci']);
    if (!$companyid) {
        $companyid = $DB->insert_record('company', (object)[
            'name' => 'Project N CI',
            'shortname' => 'projectn_ci',
            'city' => 'Test City',
            'country' => 'FR',
            'theme' => 'projectn',
            'category' => 1,
        ]);
    }
    $company = new \company($companyid);
    $company->assign_user_to_company($learner->id);
    $company->add_course($course);
}

if (!enrol_is_enabled('manual')) {
    throw new moodle_exception('manualenrolnotenabled');
}
$manual = enrol_get_plugin('manual');
$instances = enrol_get_instances($course->id, true);
$instance = null;
foreach ($instances as $candidate) {
    if ($candidate->enrol === 'manual') {
        $instance = $candidate;
        break;
    }
}
if (!$instance) {
    $instanceid = $manual->add_instance($course, ['status' => ENROL_INSTANCE_ENABLED]);
    if (!$instanceid) {
        throw new moodle_exception('cannotcreateinstance', 'enrol_manual');
    }
    $instance = $DB->get_record('enrol', ['id' => $instanceid], '*', MUST_EXIST);
}
$studentrole = $DB->get_record('role', ['shortname' => 'student'], '*', MUST_EXIST);
$manual->enrol_user($instance, $learner->id, $studentrole->id, 0, 0, ENROL_USER_ACTIVE);
if ($company) {
    $companyuserclass = class_exists('local_iomad\\company_user') ? 'local_iomad\\company_user' : 'company_user';
    call_user_func([$companyuserclass, 'enrol'], $learner, $course->id, $company->id, $studentrole->id);
}


// Add real course content so the learner course-view audit exercises native
// section and activity markup rather than an empty course shell.
$pageModuleId = $DB->get_field('modules', 'id', ['name' => 'page'], MUST_EXIST);
$hasPageActivity = $DB->record_exists('course_modules', [
    'course' => $course->id,
    'module' => $pageModuleId,
]);
$visiblepage = (object)[
    'modulename' => 'page',
    'module' => $pageModuleId,
    'course' => $course->id,
    'section' => 1,
    'name' => 'Learner visible resource',
    'intro' => '',
    'introformat' => FORMAT_HTML,
    'content' => '<p>Visible learning content for responsive course-view testing.</p>',
    'contentformat' => FORMAT_HTML,
    'display' => RESOURCELIB_DISPLAY_AUTO,
    'printintro' => 0,
    'printlastmodified' => 1,
    'visible' => 1,
    'visibleoncoursepage' => 1,
    'groupmode' => 0,
    'groupingid' => 0,
    'completion' => COMPLETION_TRACKING_AUTOMATIC,
    'completionview' => 1,
    'completionexpected' => 0,
    'completionpassgrade' => 0,
    'availability' => null,
    'showdescription' => 0,
    'conditiongradegroup' => [],
    'conditionfieldgroup' => [],
    'conditioncompletiongroup' => [],
    'cmidnumber' => '',
];

if (!$hasPageActivity) {
    add_moduleinfo($visiblepage, $course);

    $hiddenpage = clone $visiblepage;
    $hiddenpage->name = 'Hidden learner resource';
    $hiddenpage->visible = 0;
    add_moduleinfo($hiddenpage, $course);
    rebuild_course_cache($course->id, true);
}

// Exercise the native weekly format as a second, genuinely enrolled learner course.
$weeklyshortname = 'projectn-learner-weekly-ci';
if ($DB->record_exists('course', ['shortname' => $weeklyshortname])) {
    $weeklycourse = $DB->get_record('course', ['shortname' => $weeklyshortname], '*', MUST_EXIST);
} else {
    $weeklycourse = create_course((object)[
        'category' => $categoryid,
        'fullname' => 'Project N weekly learner validation',
        'shortname' => $weeklyshortname,
        'format' => 'weeks',
        'numsections' => 2,
        'visible' => 1,
        'enablecompletion' => 1,
    ]);
}
if ($company) {
    $company->add_course($weeklycourse);
}
$weeklyinstanceid = null;
foreach (enrol_get_instances($weeklycourse->id, true) as $candidate) {
    if ($candidate->enrol === 'manual') {
        $weeklyinstanceid = $candidate->id;
        break;
    }
}
if (!$weeklyinstanceid) {
    $weeklyinstanceid = $manual->add_instance($weeklycourse, ['status' => ENROL_INSTANCE_ENABLED]);
}
$weeklyinstance = $DB->get_record('enrol', ['id' => $weeklyinstanceid], '*', MUST_EXIST);
$manual->enrol_user($weeklyinstance, $learner->id, $studentrole->id, 0, 0, ENROL_USER_ACTIVE);
if ($company) {
    if (class_exists('local_iomad\\company_user')) {
        call_user_func([$companyuserclass, 'enrol'], $learner, $weeklycourse->id, $company->id, $studentrole->id);
    } else if (class_exists('company_user')) {
        \company_user::enrol($learner, $weeklycourse->id, $company->id, $studentrole->id);
    }
}
if (!$DB->record_exists('course_modules', ['course' => $weeklycourse->id, 'module' => $pageModuleId])) {
    $weeklypage = (object)[
        'modulename' => 'page',
        'module' => $pageModuleId,
        'course' => $weeklycourse->id,
        'section' => 1,
        'name' => 'Weekly format learner resource',
        'intro' => '',
        'introformat' => FORMAT_HTML,
        'content' => '<p>Visible learning content in the native weekly format.</p>',
        'contentformat' => FORMAT_HTML,
        'display' => RESOURCELIB_DISPLAY_AUTO,
        'printintro' => 0,
        'printlastmodified' => 1,
        'visible' => 1,
        'visibleoncoursepage' => 1,
        'groupmode' => 0,
        'groupingid' => 0,
        'completion' => COMPLETION_TRACKING_AUTOMATIC,
        'completionview' => 1,
        'completionexpected' => 0,
        'completionpassgrade' => 0,
        'availability' => null,
        'showdescription' => 0,
        'conditiongradegroup' => [],
        'conditionfieldgroup' => [],
        'conditioncompletiongroup' => [],
        'cmidnumber' => '',
    ];
    add_moduleinfo($weeklypage, $weeklycourse);
    rebuild_course_cache($weeklycourse->id, true);
}

// Add date-restricted sections to exercise both inaccessible and accessible states.
course_create_sections_if_missing($course->id, [2, 3]);
$restrictedsections = [
    2 => [
        'name' => 'Section hidden by availability',
        'availability' => ['op' => '&', 'c' => [['type' => 'date', 'd' => '>=', 't' => time() + (2 * DAYSECS)]], 'showc' => [false]],
        'activityname' => 'Activity in unavailable section',
    ],
    3 => [
        'name' => 'Section available by date',
        'availability' => ['op' => '&', 'c' => [['type' => 'date', 'd' => '>=', 't' => time() - (2 * DAYSECS)]], 'showc' => [false]],
        'activityname' => 'Activity in available section',
    ],
];
foreach ($restrictedsections as $sectionnum => $definition) {
    $section = $DB->get_record('course_sections', ['course' => $course->id, 'section' => $sectionnum], '*', MUST_EXIST);
    $DB->update_record('course_sections', (object)[
        'id' => $section->id,
        'name' => $definition['name'],
        'availability' => json_encode($definition['availability']),
    ]);
    if (!$DB->record_exists('page', ['course' => $course->id, 'name' => $definition['activityname']])) {
        $restrictedpage = clone $visiblepage;
        $restrictedpage->section = $sectionnum;
        $restrictedpage->name = $definition['activityname'];
        $restrictedpage->content = '<p>Availability-restricted learner content.</p>';
        add_moduleinfo($restrictedpage, $course);
    }
}
rebuild_course_cache($course->id, true);

// Add native assessment and collaboration modules to the standard course.
// Reuse Moodle's test data generators, as Épure does through native Behat fixtures:
// module-specific generators provide required defaults for each supported version.
// The CLI fixture builder uses Moodle's test-data generators. Load Composer's
// development autoloader explicitly so PHPUnit framework classes referenced by
// version-specific generator helpers are available outside the PHPUnit runner.
$composerautoload = $CFG->dirroot . '/vendor/autoload.php';
if (!is_readable($composerautoload)) {
    // Moodle 5.1+ and Iomad 5.2 keep vendor/ above the public webroot.
    $composerautoload = dirname($CFG->dirroot) . '/vendor/autoload.php';
}
if (!is_readable($composerautoload)) {
    fwrite(STDERR, "Composer autoloader not found in the platform root.\n");
    exit(1);
}
require_once($composerautoload);
require_once($CFG->dirroot . '/lib/testing/generator/lib.php');
$datagenerator = new testing_data_generator();
$moduleFixtures = [
    'assign' => 'Learner assignment validation',
    'forum' => 'Learner forum validation',
    'quiz' => 'Learner quiz validation',
];
$moduleCmIds = [];
foreach ($moduleFixtures as $modname => $name) {
    $moduleid = $DB->get_field('modules', 'id', ['name' => $modname]);
    if (!$moduleid) {
        throw new moodle_exception('moduledisabled', 'error', '', $modname);
    }

    // Match the exact fixture name. Moodle courses can already contain a
    // default Announcements forum; reusing the first module of this type would
    // silently point Playwright at that unrelated activity.
    $instanceid = $DB->get_field($modname, 'id', [
        'course' => $course->id,
        'name' => $name,
    ]);
    if ($instanceid) {
        $existing = $DB->get_record('course_modules', [
            'course' => $course->id,
            'module' => $moduleid,
            'instance' => $instanceid,
        ]);
        if ($existing) {
            $moduleCmIds[$modname] = (int)$existing->id;
            continue;
        }
    }

    $moduledata = [
        'course' => $course->id,
        'section' => 1,
        'name' => $name,
        'intro' => '<p>Native learner-facing validation content.</p>',
        'introformat' => FORMAT_HTML,
    ];
    if ($modname === 'assign') {
        // Keep the online-text submission available and submit on save so the
        // browser test exercises the real learner workflow without a draft step.
        $moduledata['submissiondrafts'] = 0;
        $moduledata['requiresubmissionstatement'] = 0;
        $moduledata['assignsubmission_onlinetext_enabled'] = 1;
    } else if ($modname === 'quiz') {
        $moduledata['attempts'] = 1;
        $moduledata['timeopen'] = 0;
        $moduledata['timeclose'] = 0;
    }
    $activity = $datagenerator->create_module($modname, $moduledata);

    // Resolve the course-module ID from Moodle's persisted relation instead of
    // trusting the generator return shape, which differs across supported
    // Moodle/Iomad branches. The activity instance ID is not a course-module ID.
    $createdinstanceid = (int)$activity->id;
    $createdcm = $DB->get_record('course_modules', [
        'course' => $course->id,
        'module' => $moduleid,
        'instance' => $createdinstanceid,
    ], 'id, module, instance', MUST_EXIST);
    $moduleCmIds[$modname] = (int)$createdcm->id;
}

// The testing data generator can leave visibility defaults dependent on the
// module type and platform version. These are explicit learner-facing fixtures:
// make their course-module visibility deterministic before checking permissions.
foreach ($moduleCmIds as $modname => $cmid) {
    $cmrecord = $DB->get_record('course_modules', ['id' => $cmid], '*', MUST_EXIST);
    if ((int)$cmrecord->visible !== 1) {
        $DB->set_field('course_modules', 'visible', 1, ['id' => $cmid]);
    }
    if (property_exists($cmrecord, 'visibleoncoursepage') &&
            (int)$cmrecord->visibleoncoursepage !== 1) {
        $DB->set_field('course_modules', 'visibleoncoursepage', 1, ['id' => $cmid]);
    }
}
rebuild_course_cache($course->id, true);

// Keep fixtures deterministic when the preparation script is re-run.
$assigninstanceid = $DB->get_field('assign', 'id', [
    'course' => $course->id,
    'name' => 'Learner assignment validation',
], MUST_EXIST);
$assignrecord = $DB->get_record('assign', ['id' => $assigninstanceid], '*', MUST_EXIST);
$assignrecord->submissiondrafts = 0;
$assignrecord->requiresubmissionstatement = 0;
$DB->update_record('assign', $assignrecord);
require_once($CFG->dirroot . '/mod/assign/locallib.php');
$assigncm = get_coursemodule_from_id('assign', $moduleCmIds['assign'], 0, false, MUST_EXIST);
$assignment = new assign(context_module::instance($assigncm->id), $assigncm, $course);
$onlinetextplugin = $assignment->get_submission_plugin_by_type('onlinetext');
if (!$onlinetextplugin) {
    throw new moodle_exception('missingplugin', 'error', '', 'assignsubmission_onlinetext');
}
// Use the native API so the plugin's enabled-state cache and per-assignment
// configuration remain consistent. The assign.nosubmissions field is a cache
// used by Moodle to detect offline assignments without loading plugin classes.
$onlinetextplugin->enable();
if (!$assignment->is_any_submission_plugin_enabled()) {
    throw new moodle_exception('invaliddata', 'error', '', 'Online text submission fixture could not be enabled');
}
$DB->set_field('assign', 'nosubmissions', 0, ['id' => $assigninstanceid]);

// Verify the actual learner-facing access path before starting the browser.
// This catches role, enrolment, date and plugin configuration regressions in
// the fixture instead of leaving Playwright with a page that cannot be edited.
\core\session\manager::set_user($learner);
$learnerassignment = new assign(context_module::instance($assigncm->id), $assigncm, $course);
$assignmentaccess = [
    'enrolled' => is_enrolled(context_course::instance($course->id), $learner->id),
    'can_submit' => has_capability('mod/assign:submit', context_module::instance($assigncm->id), $learner),
    'can_view_submission' => $learnerassignment->can_view_submission($learner->id),
    'can_view_own_summary' => has_capability(
        'mod/assign:viewownsubmissionsummary',
        context_module::instance($assigncm->id),
        $learner
    ),
    'submissions_open' => $learnerassignment->submissions_open($learner->id),
    'can_edit_submission' => $learnerassignment->can_edit_submission($learner->id),
    'plugin_enabled' => $learnerassignment->is_any_submission_plugin_enabled(),
    'plugin_visible' => $learnerassignment->get_submission_plugin_by_type('onlinetext')->is_visible(),
];
echo 'Learner assignment access: ' . json_encode($assignmentaccess) . "\\n";
\core\session\manager::set_user($admin);
if (in_array(false, $assignmentaccess, true)) {
    throw new moodle_exception('invaliddata', 'error', '', 'Learner assignment fixture is not editable: ' .
        json_encode($assignmentaccess));
}

// A real quiz attempt needs a question bank entry and a question slot, not only
// an empty quiz shell. Use Moodle's native question generator and quiz API.
require_once($CFG->dirroot . '/mod/quiz/locallib.php');
$quizcm = get_coursemodule_from_id('quiz', $moduleCmIds['quiz'], 0, false, MUST_EXIST);
$quizrecord = $DB->get_record('quiz', ['id' => $quizcm->instance], '*', MUST_EXIST);
$quizrecord->cmid = $quizcm->id;
$quizrecord->attempts = 1;
$DB->update_record('quiz', $quizrecord);
if (!$DB->record_exists('quiz_slots', ['quizid' => $quizrecord->id])) {
    $questiongenerator = $datagenerator->get_plugin_generator('core_question');
    $questioncategory = $questiongenerator->create_question_category([
        'contextid' => context_course::instance($course->id)->id,
    ]);
    $question = $questiongenerator->create_question('multichoice', null, [
        'category' => $questioncategory->id,
        'name' => 'Project N learner interaction validation question',
    ]);
    quiz_add_quiz_question($question->id, $quizrecord);
}

// Seed one native discussion so the learner interaction is a reply, not a new topic.
$foruminstanceid = $DB->get_field('forum', 'id', [
    'course' => $course->id,
    'name' => 'Learner forum validation',
], MUST_EXIST);
$forumdiscussionid = $DB->get_field('forum_discussions', 'id', [
    'forum' => $foruminstanceid,
    'name' => 'Project N interaction discussion',
]);
if (!$forumdiscussionid) {
    $forumgenerator = $datagenerator->get_plugin_generator('mod_forum');
    $discussion = $forumgenerator->create_discussion([
        'course' => $course->id,
        'forum' => $foruminstanceid,
        'userid' => $USER->id,
        'name' => 'Project N interaction discussion',
        'subject' => 'Project N interaction discussion',
        'message' => '<p>Discussion starter for the learner reply validation.</p>',
        'messageformat' => FORMAT_HTML,
        'assessed' => 0,
    ]);
    $forumdiscussionid = $discussion->id;
}
rebuild_course_cache($course->id, true);

// Prepare a separate editing teacher for the native teacher-dashboard browser checks.
$teacherusername = 'projectnteacher';
$teacherpassword = 'ProjectN-Teacher!2026';
if ($DB->record_exists('user', ['username' => $teacherusername, 'mnethostid' => $CFG->mnet_localhost_id])) {
    $teacher = $DB->get_record('user', [
        'username' => $teacherusername,
        'mnethostid' => $CFG->mnet_localhost_id,
    ], '*', MUST_EXIST);
} else {
    $teacher = (object)[
        'auth' => 'manual',
        'confirmed' => 1,
        'mnethostid' => $CFG->mnet_localhost_id,
        'username' => $teacherusername,
        'password' => $teacherpassword,
        'firstname' => 'Project',
        'lastname' => 'Teacher',
        'email' => 'projectn-teacher@example.invalid',
        'emailstop' => 0,
    ];
    $teacher->id = user_create_user($teacher);
}
if ($company) {
    $company->assign_user_to_company($teacher->id);
}
$editingroles = get_archetype_roles('editingteacher');
$editingrole = reset($editingroles);
if (!$editingrole) {
    throw new moodle_exception('missingrole', 'error', '', 'editingteacher');
}
$manualinstanceid = null;
foreach (enrol_get_instances($course->id, true) as $candidate) {
    if ($candidate->enrol === 'manual') {
        $manualinstanceid = $candidate->id;
        break;
    }
}
if (!$manualinstanceid) {
    $manualinstanceid = $manual->add_instance($course, ['status' => ENROL_INSTANCE_ENABLED]);
}
$teacherinstance = $DB->get_record('enrol', ['id' => $manualinstanceid], '*', MUST_EXIST);
$manual->enrol_user($teacherinstance, $teacher->id, $editingrole->id, 0, 0, ENROL_USER_ACTIVE);
if ($company) {
    call_user_func([$companyuserclass, 'enrol'], $teacher, $course->id, $company->id, $editingrole->id);
}

$githubenv = getenv('GITHUB_ENV');
if ($githubenv) {
    file_put_contents($githubenv, "LEARNER_USERNAME={$username}\nLEARNER_PASSWORD={$password}\nLEARNER_COURSE_ID={$course->id}\nLEARNER_WEEKLY_COURSE_ID={$weeklycourse->id}\nLEARNER_ASSIGN_CM_ID={$moduleCmIds['assign']}\nLEARNER_FORUM_CM_ID={$moduleCmIds['forum']}\nLEARNER_FORUM_DISCUSSION_ID={$forumdiscussionid}\nLEARNER_QUIZ_CM_ID={$moduleCmIds['quiz']}\nTEACHER_USERNAME={$teacherusername}\nTEACHER_PASSWORD={$teacherpassword}\nTEACHER_COURSE_ID={$course->id}\n", FILE_APPEND);
}
echo "Prepared learner {$username}, enrolled in course {$course->id}.\n";
