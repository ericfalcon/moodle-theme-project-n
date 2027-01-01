const fs = require('node:fs');
const path = require('node:path');
const { chromium } = require('playwright');

const baseUrl = process.env.BASE_URL;
const username = process.env.ADMIN_USERNAME;
const password = process.env.ADMIN_PASSWORD;
const platform = process.env.PLATFORM_NAME || 'platform';
const version = process.env.PLATFORM_VERSION || 'unknown';

if (!baseUrl || !username || !password) {
    throw new Error('BASE_URL, ADMIN_USERNAME and ADMIN_PASSWORD are required.');
}

const outputDirectory = path.join(process.cwd(), 'artifacts', 'axe');
fs.mkdirSync(outputDirectory, { recursive: true });

const tags = ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa', 'best-practice'];
const pagesToAudit = [
    { name: 'site-home', path: '/index.php?redirect=0' },
    { name: 'dashboard', path: '/my/' },
    { name: 'my-courses', path: '/my/courses.php' },
    { name: 'course-index', path: '/course/index.php' },
    { name: 'admin-centre', path: '/theme/projectn/admin.php' },
];

const expectedPageClasses = {
    'site-home': 'pagelayout-frontpage',
    'my-courses': 'page-mycourses',
    'learner-site-home': 'pagelayout-frontpage',
    'learner-my-courses': 'page-mycourses',
};

async function assertExpectedPageClass(page, pageName) {
    if (pageName === 'my-courses' || pageName === 'learner-my-courses') {
        const actualPath = new URL(page.url()).pathname;
        if (actualPath !== '/my/courses.php') {
            throw new Error('My courses was redirected instead of rendering its native page: ' + page.url());
        }
    }
    const expected = expectedPageClasses[pageName];
    if (!expected) {
        return;
    }
    const classes = (await page.locator('body').getAttribute('class') || '').split(/\s+/);
    if (!classes.includes(expected)) {
        throw new Error('Expected body class "' + expected + '" on ' + pageName + ', got: ' + classes.join(' '));
    }
}

async function verifyCourseOverviewEmptyAnnouncement(page) {
    const fixtureId = 'projectn-course-overview-status-fixture';
    // Use an isolated, off-screen fixture: never replace the live block's DOM,
    // which would detach Moodle's event handlers and desynchronise its component.
    await page.evaluate(async id => {
        const landmark = document.querySelector('main, [role="main"]');
        if (!landmark) {
            throw new Error('The main landmark required for the course-status live region is missing.');
        }
        const fixture = document.createElement('div');
        fixture.id = id;
        fixture.className = 'block_myoverview';
        fixture.style.cssText = 'position:fixed;left:-10000px;top:0;width:1px;height:1px;overflow:hidden;';
        fixture.innerHTML = '<div data-region="courses-view"><div class="course-card">Course placeholder</div></div>';
        landmark.append(fixture);

        // Let the document observer discover the fixture and attach the view observer.
        await new Promise(resolve => requestAnimationFrame(() => requestAnimationFrame(resolve)));
        const view = fixture.querySelector('[data-region="courses-view"]');
        const emptyMessage = document.createElement('div');
        emptyMessage.className = 'text-center';
        emptyMessage.setAttribute('data-region', 'empty-message');
        emptyMessage.textContent = 'No courses' + String.fromCharCode(10) + ' match the selected filters.';
        view.replaceChildren(emptyMessage);
    }, fixtureId);

    try {
        await page.waitForFunction(() => {
            const region = document.getElementById('projectn-course-filter-status');
            return region?.getAttribute('role') === 'status' &&
                region.getAttribute('aria-live') === 'polite' &&
                region.getAttribute('aria-atomic') === 'true' &&
                region.textContent.trim() === 'No courses match the selected filters.';
        }, null, {timeout: 5000});
    } finally {
        await page.evaluate(id => {
            document.getElementById(id)?.remove();
            const region = document.getElementById('projectn-course-filter-status');
            if (region) {
                region.textContent = '';
            }
        }, fixtureId);
    }
}


async function verifyEpureAriaRepairs(page) {
    const fixtureId = 'projectn-epure-aria-fixture';
    await page.evaluate(id => {
        const main = document.querySelector('main, [role="main"]');
        if (!main) {
            throw new Error('Cannot create the ARIA repair fixture without a main landmark.');
        }
        const fixture = document.createElement('section');
        fixture.id = id;
        fixture.style.cssText = 'position:fixed;left:-10000px;top:0;width:1px;height:1px;overflow:hidden;';
        fixture.innerHTML = `
            <form class="mform">
                <label class="sr-only" for="projectn-aria-firstname">First name</label>
                <input id="projectn-aria-firstname" name="firstname" type="text">
            </form>
            <a href="/user/profile.php"><img class="userpicture" alt="Example Learner"><span>Example Learner</span></a>
            <table><thead><tr><th><a href="?sort=firstname">Name</a><i class="icon fa fa-sort-asc"></i></th></tr></thead></table>
            <button type="button" data-bs-toggle="collapse" data-bs-target="#projectn-aria-collapse">Details</button>
            <div id="projectn-aria-collapse" class="collapse show">Expanded content</div>
            <iframe class="h5p-iframe" src="/h5p/embed.php?id=1"></iframe>
            <button type="button"><span title="Close panel" aria-hidden="true"></span></button>
        `;
        main.append(fixture);
    }, fixtureId);

    try {
        await page.waitForFunction(id => {
            const fixture = document.getElementById(id);
            if (!fixture) {
                return false;
            }
            const field = fixture.querySelector('#projectn-aria-firstname');
            const picture = fixture.querySelector('img.userpicture');
            const header = fixture.querySelector('th');
            const toggle = fixture.querySelector('[data-bs-toggle="collapse"]');
            const frame = fixture.querySelector('iframe');
            const iconButton = fixture.querySelector('button:last-child');
            const pageHeading = document.querySelector('#region-main h1, .page-header-headings h1, h1');
            const expectedFrameTitle = (pageHeading?.innerText || pageHeading?.textContent || '')
                .replace(/\\s+/g, ' ').trim();
            return field?.title === 'First name' && field.autocomplete === 'given-name' &&
                picture?.alt === '' && header?.getAttribute('aria-sort') === 'ascending' &&
                toggle?.getAttribute('aria-expanded') === 'true' &&
                Boolean(expectedFrameTitle) && frame?.title === expectedFrameTitle &&
                iconButton?.getAttribute('aria-label') === 'Close panel';
        }, fixtureId, {timeout: 10000});
    } finally {
        await page.evaluate(id => document.getElementById(id)?.remove(), fixtureId);
    }
}

async function assertFirstImpressionPage(page, pageName) {
    if (pageName === 'site-home') {
        await verifyEpureAriaRepairs(page);
    }

    if (pageName === 'admin-centre') {
        const centre = page.locator('.projectn-admin-centre');
        const centrecentrecount = await centre.count();
        const groupcount = await centre.locator('.projectn-admin-group').count();
        const fallbackcount = await centre.locator('.projectn-admin-centre__native a[href$="/admin/index.php"]').count();
        if (centrecentrecount !== 1 || groupcount === 0 || fallbackcount !== 1) {
            throw new Error('The administration task centre structure is incomplete: ' +
                JSON.stringify({centrecentrecount, groupcount, fallbackcount, html: (await centre.first().innerHTML()).slice(0, 12000)}));
        }

        const search = centre.locator('input[type="search"][name="q"]');
        const firsttitle = (await centre.locator('.projectn-admin-link__title').first().textContent() || '').trim();
        if (await search.count() !== 1 || !firsttitle) {
            throw new Error('The administration task centre must expose a labelled search field and at least one native entry.');
        }
        await search.fill(firsttitle);
        await search.press('Enter');
        await page.waitForURL(url => url.searchParams.has('q'));
        const filteredcentre = page.locator('.projectn-admin-centre');
        if (await filteredcentre.locator('.projectn-admin-link').count() === 0 ||
                await filteredcentre.locator('[role="status"]').count() !== 1) {
            throw new Error('Searching for an exact native administration entry must return announced results.');
        }
        await page.goto(new URL('/theme/projectn/admin.php', baseUrl).toString());
        await page.locator('.projectn-admin-centre').waitFor({state: 'visible'});
    }
    if (pageName === 'site-home' || pageName === 'learner-site-home') {
        const intro = page.locator('.projectn-page-intro--home');
        if (await intro.count() !== 1 ||
                await intro.locator('a[href*="/my/courses.php"], a[href*="/login/index.php"]').count() !== 1) {
            throw new Error('The site home orientation panel or its primary destination is missing.');
        }
    }
    if (pageName === 'my-courses' || pageName === 'learner-my-courses') {
        const intro = page.locator('.projectn-page-intro--courses');
        if (await intro.count() !== 1 || await intro.locator('a[href*="/my/"]').count() !== 1) {
            throw new Error('The My courses orientation panel or dashboard shortcut is missing.');
        }
        if (await page.locator('.projectn-course-dashboard').count() !== 0) {
            throw new Error('The personal dashboard presentation must not be injected into the separate My courses page.');
        }
        if (await page.locator('br[role="listitem"]').count() !== 0) {
            throw new Error('A BR separator must not be assigned the ARIA listitem role.');
        }
        // The ARIA repair is loaded as an AMD module. Moodle and Iomad may finish
        // rendering their native course cards after DOMContentLoaded, so wait for
        // the repair rather than racing the module initialisation in this assertion.
        await page.waitForFunction(() => {
            const unnamed = document.querySelectorAll(
                '.dashboard-card .progress-bar[role="progressbar"]:not([aria-label]):not([aria-labelledby])'
            );
            return unnamed.length === 0;
        }, null, {timeout: 10000}).catch(() => {
            throw new Error('The native course progress indicators did not receive accessible names after ARIA repair.');
        });
        const unnamedProgress = page.locator(
            '.dashboard-card .progress-bar[role="progressbar"]:not([aria-label]):not([aria-labelledby])'
        );
        if (await unnamedProgress.count() !== 0) {
            throw new Error('Every native course progress indicator must have an accessible name.');
        }
    }
    if (pageName === 'dashboard' || pageName === 'learner-dashboard') {
        const projectnDashboard = page.locator('.projectn-course-dashboard');
        if (await projectnDashboard.count() < 1) {
            // An account without learner or teaching courses must not receive a
            // second, theme-generated empty panel. The presence and visibility
            // of block_myoverview remain controlled by the user's native
            // dashboard configuration, so do not make them a theme assertion.
            const customEmptyPanels = page.locator('.projectn-learner-dashboard__empty');
            if (await customEmptyPanels.count() !== 0) {
                throw new Error(
                    'A dashboard without course assignments must not render a duplicate Project N empty panel.'
                );
            }
        }
        if (pageName === 'learner-dashboard') {
            const hasNativeOverview = await page.locator('.block_myoverview').count() > 0;
            const learnerPanel = page.locator('.projectn-course-dashboard--learner');
            if (hasNativeOverview && await learnerPanel.count() !== 0) {
                throw new Error('Project N must not duplicate learner courses when the native overview is present.');
            }
            if (!hasNativeOverview && await learnerPanel.count() !== 1) {
                throw new Error('Project N must provide the learner course fallback when the native overview is absent.');
            }
        }
        const cards = page.locator('.projectn-course-card');
        for (const card of await cards.all()) {
            const title = card.locator('.projectn-course-card__title a');
            const duplicateCourseLink = card.locator('.projectn-course-card__action');
            if (await title.count() !== 1 || await duplicateCourseLink.count() !== 0) {
                throw new Error('A teacher course card must use its title as the only course-access link.');
            }
            const courseUrl = await title.getAttribute('href');
            const managementUrls = await card.locator('.projectn-teacher-course-actions a').evaluateAll(
                links => links.map(link => link.getAttribute('href'))
            );
            if (managementUrls.includes(courseUrl)) {
                throw new Error('A teacher management action must not duplicate the course-access destination.');
            }
        }
        const dropdowns = page.locator('#groupingdropdown, #sortingdropdown, #displaydropdown');
        await page.waitForFunction(() => [...document.querySelectorAll(
            '#groupingdropdown, #sortingdropdown, #displaydropdown'
        )].every(control => {
            const visibleText = (control.innerText || control.textContent || '').replace(/\s+/g, ' ').trim();
            const accessibleName = control.getAttribute('aria-label') || '';
            return !visibleText || accessibleName.toLocaleLowerCase().includes(visibleText.toLocaleLowerCase());
        }), null, {timeout: 5000}).catch(() => {
            throw new Error('Native course-overview filters must include their visible labels in their accessible names.');
        });
        const mismatchedDropdowns = await dropdowns.evaluateAll(controls => controls.filter(control => {
            const visibleText = (control.innerText || control.textContent || '').replace(/\s+/g, ' ').trim();
            const accessibleName = control.getAttribute('aria-label') || '';
            return visibleText && !accessibleName.toLocaleLowerCase().includes(visibleText.toLocaleLowerCase());
        }).map(control => control.outerHTML));
        if (mismatchedDropdowns.length) {
            throw new Error('Course-overview filter accessible names omit visible text: ' + JSON.stringify(mismatchedDropdowns));
        }
    }
}

/**
 * Save deterministic review captures for the three first-impression pages.
 * Captures are stored beside the axe report so reviewers can compare the
 * administrator and learner views across supported platform versions.
 */
async function captureFirstImpressionReview(page, pageName, width, mode = 'light') {
    const safeName = pageName.replace(/[^a-z0-9-]/gi, '-');
    const filename = 'review-' + safeName + '-' + width + '-' + mode + '.png';

    const previousTheme = mode === 'dark' ? await page.evaluate(() => {
        const root = document.documentElement;
        const previous = root.getAttribute('data-bs-theme');
        root.setAttribute('data-bs-theme', 'dark');
        return previous;
    }) : null;

    try {
        // The preceding navigation check opens and closes the native user menu.
        // Blur its toggle and move the pointer away so the capture represents the
        // resting interface, not a keyboard-focus or hover state.
        await page.evaluate(async () => {
            if (document.activeElement instanceof HTMLElement) {
                document.activeElement.blur();
            }
            window.scrollTo(0, 0);
            if (document.fonts?.ready) {
                await document.fonts.ready;
            }
        });
        await page.mouse.move(1, 1);

        // Close transient Bootstrap tooltips left by menu and navigation checks.
        await page.evaluate(() => {
            document.querySelectorAll('[data-bs-toggle="tooltip"], [data-toggle="tooltip"]').forEach(trigger => {
                window.bootstrap?.Tooltip?.getInstance(trigger)?.hide();
                if (window.jQuery?.fn?.tooltip && window.jQuery(trigger).data('bs.tooltip')) {
                    window.jQuery(trigger).tooltip('hide');
                }
            });
        });
        await page.waitForFunction(() => [...document.querySelectorAll('.tooltip')].every(tooltip => {
            const style = window.getComputedStyle(tooltip);
            return style.display === 'none' || style.visibility === 'hidden' || Number(style.opacity) === 0;
        }), null, {timeout: 5000});

        if (mode === 'dark') {
            const canvas = await page.evaluate(() =>
                getComputedStyle(document.documentElement)
                    .getPropertyValue('--projectn-color-canvas').trim()
            );
            if (canvas !== '#171a1f') {
                throw new Error('Moodle 5.3 dark-mode token was not applied on ' + pageName +
                    ': expected #171a1f, got ' + canvas);
            }
        }

        // At mobile widths capture the actual viewport so the fixed bottom
        // navigation stays at the bottom of the image. Full-page captures made
        // that fixed element appear halfway down the document and were misleading.
        await page.screenshot({
            path: path.join(outputDirectory, filename),
            fullPage: width > 575,
            animations: 'disabled',
        });
    } finally {
        if (mode === 'dark') {
            await page.evaluate(previous => {
                const root = document.documentElement;
                if (previous === null) {
                    root.removeAttribute('data-bs-theme');
                } else {
                    root.setAttribute('data-bs-theme', previous);
                }
            }, previousTheme);
        }
    }
}

async function main() {
    const browser = await chromium.launch({ headless: true });
    const results = [];
    const blockingViolations = [];
    const platformCoreExclusions = [];

    try {
        const context = await browser.newContext();
        const page = await context.newPage();

        await page.goto(new URL('/login/index.php', baseUrl).toString(), { waitUntil: 'domcontentloaded' });
        for (const width of [320, 390, 768, 1280]) {
            await page.setViewportSize({ width: width, height: 844 });
            await auditPage(page, 'login', width, results, blockingViolations, platformCoreExclusions);
        }

        await page.locator('#username').fill(username);
        await page.locator('#password').fill(password);
        // Wait for the navigation triggered by the click: waiting for the DOM of the
        // current login page can return before the form is submitted, which reads as a
        // failed login.
        await Promise.all([
            page.waitForURL((url) => !url.pathname.endsWith('/login/index.php'), { timeout: 30000 }).catch(() => null),
            page.locator('#loginbtn').click(),
        ]);
        await page.waitForLoadState('domcontentloaded');

        if (new URL(page.url()).pathname.endsWith('/login/index.php')) {
            throw new Error('Moodle/Iomad administrator login failed.');
        }

        for (const target of pagesToAudit) {
            await page.goto(new URL(target.path, baseUrl).toString(), { waitUntil: 'domcontentloaded' });
            await assertExpectedPageClass(page, target.name);
            await assertFirstImpressionPage(page, target.name);
            if (target.name === 'dashboard' && platform === 'Moodle' && version === '5.3') {
                await waitForMoodle53TimelineReady(page);
            }
            for (const width of [320, 390, 768, 1280]) {
                await page.setViewportSize({ width: width, height: 844 });
                await verifyNavigationAndUserMenu(page, width, target.name);
                if (target.name === 'dashboard' && platform === 'Moodle' && version === '5.3') {
                    await waitForMoodle53TimelineReady(page);
                }
                if (['site-home', 'dashboard', 'my-courses'].includes(target.name) &&
                        [390, 1280].includes(width)) {
                    await captureFirstImpressionReview(page, target.name, width);
                    if (platform === 'Moodle' && version === '5.3') {
                        await captureFirstImpressionReview(page, target.name, width, 'dark');
                    }
                }
                await auditPage(page, target.name, width, results, blockingViolations, platformCoreExclusions);
            }
        }

        // Repeat learner-facing pages in a separate browser context.
        // This is a real student enrolled in a dedicated course, not an administrator.
        const learnerContext = await browser.newContext();
        try {
            const learnerPage = await learnerContext.newPage();
            await learnerPage.goto(new URL('/login/index.php', baseUrl).toString(), { waitUntil: 'domcontentloaded' });
            await learnerPage.locator('#username').fill(process.env.LEARNER_USERNAME);
            await learnerPage.locator('#password').fill(process.env.LEARNER_PASSWORD);
            await Promise.all([
                learnerPage.waitForURL((url) => !url.pathname.endsWith('/login/index.php'), { timeout: 30000 }).catch(() => null),
                learnerPage.locator('#loginbtn').click(),
            ]);
            await learnerPage.waitForLoadState('domcontentloaded');
            if (new URL(learnerPage.url()).pathname.endsWith('/login/index.php')) {
                throw new Error('Dedicated learner login failed.');
            }

            // The Project N task centre is platform administration, not an Iomad company-manager shortcut.
            await learnerPage.goto(new URL('/theme/projectn/admin.php', baseUrl).toString(), {
                waitUntil: 'domcontentloaded',
            });
            if (await learnerPage.locator('.projectn-admin-centre').count() !== 0) {
                throw new Error('A learner without moodle/site:config must not receive the administration task centre.');
            }

            // Boost already renders its native notification live region in the page template.
            // Project N must not create a second region or proxy announcements.
            await learnerPage.goto(new URL('/my/', baseUrl).toString(), { waitUntil: 'domcontentloaded' });
            await learnerPage.waitForSelector('.toast-wrapper', {
                state: 'attached',
                timeout: 5000,
            });
            const nativeToastRegion = await learnerPage.locator('.toast-wrapper').first().evaluate(element => ({
                ariaLive: element.getAttribute('aria-live'),
                ariaAtomic: element.getAttribute('aria-atomic'),
            }));
            if (nativeToastRegion.ariaLive !== 'polite') {
                throw new Error('Boost native notification wrapper must expose aria-live="polite": ' +
                    JSON.stringify(nativeToastRegion));
            }
            if (await learnerPage.locator('#projectn-status-repair').count()) {
                throw new Error('Project N must not create a duplicate notification live region.');
            }

            const learnerPages = [
                { name: 'learner-site-home', path: '/index.php?redirect=0' },
                { name: 'learner-dashboard', path: '/my/' },
                { name: 'learner-my-courses', path: '/my/courses.php' },
                { name: 'learner-course-index', path: '/course/index.php' },
                { name: 'learner-course-view', path: '/course/view.php?id=' + encodeURIComponent(process.env.LEARNER_COURSE_ID) },
                { name: 'learner-weekly-course-view', path: '/course/view.php?id=' + encodeURIComponent(process.env.LEARNER_WEEKLY_COURSE_ID) },
                { name: 'learner-assignment-view', path: '/mod/assign/view.php?id=' + encodeURIComponent(process.env.LEARNER_ASSIGN_CM_ID) },
                { name: 'learner-forum-view', path: '/mod/forum/view.php?id=' + encodeURIComponent(process.env.LEARNER_FORUM_CM_ID) },
                { name: 'learner-quiz-view', path: '/mod/quiz/view.php?id=' + encodeURIComponent(process.env.LEARNER_QUIZ_CM_ID) },

            ];
            for (const target of learnerPages) {
                await learnerPage.goto(new URL(target.path, baseUrl).toString(), { waitUntil: 'domcontentloaded' });
                await assertExpectedPageClass(learnerPage, target.name);
                await assertFirstImpressionPage(learnerPage, target.name);
                const expectedModuleNames = {
                    'learner-assignment-view': 'Learner assignment validation',
                    'learner-forum-view': 'Learner forum validation',
                    'learner-quiz-view': 'Learner quiz validation',
                };
                if (expectedModuleNames[target.name]) {
                    const currentUrl = new URL(learnerPage.url());
                    const expectedPath = target.name === 'learner-assignment-view' ? '/mod/assign/view.php' :
                        target.name === 'learner-forum-view' ? '/mod/forum/view.php' : '/mod/quiz/view.php';
                    if (currentUrl.pathname !== expectedPath ||
                            !(await learnerPage.getByRole('heading', {name: expectedModuleNames[target.name]}).count())) {
                        throw new Error('The native module page did not load for ' + target.name + '.');
                    }
                }
                if (target.name === 'learner-course-view') {
                    const currentUrl = new URL(learnerPage.url());
                    const courseContent = learnerPage.locator('.course-content');
                    if (!currentUrl.pathname.endsWith('/course/view.php') || !(await courseContent.count())) {
                        throw new Error('Learner course view did not load the enrolled course page.');
                    }
                    const activityLink = courseContent.locator('a[href*="/mod/page/view.php?id="]')
                        .filter({ hasText: 'Learner visible resource' }).first();
                    const activityPath = await activityLink.getAttribute('href');
                    if (!activityPath) {
                        throw new Error('The visible Page module link is missing from the standard course.');
                    }
                    learnerPages.push({ name: 'learner-activity-page-view', path: activityPath });
                }
                if (target.name === 'learner-activity-page-view') {
                    const currentUrl = new URL(learnerPage.url());
                    const activityContent = learnerPage.getByText(
                        'Visible learning content for responsive course-view testing.',
                        { exact: false },
                    );
                    if (currentUrl.pathname !== '/mod/page/view.php' || !(await activityContent.isVisible())) {
                        throw new Error('The learner did not open the native Page module from a standard course.');
                    }
                }
                if (target.name === 'learner-activity-page-view') {
                    const currentUrl = new URL(learnerPage.url());
                    const activityContent = learnerPage.getByText(
                        'Visible learning content for responsive course-view testing.',
                        { exact: false },
                    );
                    if (currentUrl.pathname !== '/mod/page/view.php' || !(await activityContent.isVisible())) {
                        throw new Error(
                            'The learner did not open the native Page module from a standard course.',
                        );
                    }
                }
                for (const width of [320, 390, 768, 1280]) {
                    await learnerPage.setViewportSize({ width: width, height: 844 });
                    // Moodle 5.3 mounts Timeline in React and resolves its accessible
                    // labels asynchronously. Wait before assertions inspect its controls.
                    if (target.name === 'learner-dashboard' && platform === 'Moodle' && version === '5.3') {
                        await waitForMoodle53TimelineReady(learnerPage);
                    }
                    await verifyNavigationAndUserMenu(learnerPage, width, target.name);
                    if (target.name === 'learner-dashboard' && width === 320) {
                        await verifyCourseOverviewEmptyAnnouncement(learnerPage);
                    }
                    if (['learner-site-home', 'learner-dashboard', 'learner-my-courses'].includes(target.name) &&
                            [390, 1280].includes(width)) {
                        await captureFirstImpressionReview(learnerPage, target.name, width);
                        if (platform === 'Moodle' && version === '5.3') {
                            await captureFirstImpressionReview(learnerPage, target.name, width, 'dark');
                        }
                    }
                    await auditPage(learnerPage, target.name, width, results, blockingViolations, platformCoreExclusions);
                }
            }
        } finally {
            await learnerContext.close();
        }

        const report = {
            platform: platform,
            version: version,
            baseUrl: baseUrl,
            generatedAt: new Date().toISOString(),
            viewportWidths: [320, 390, 768, 1280],
            tags: tags,
            results: results,
            blockingViolations: blockingViolations,
            platformCoreExclusions: platformCoreExclusions,
        };

        fs.writeFileSync(
            path.join(outputDirectory, 'axe-' + platform.toLowerCase() + '-' + version + '.json'),
            JSON.stringify(report, null, 2),
        );

        if (blockingViolations.length > 0) {
            console.error('axe-core found ' + blockingViolations.length + ' violation(s) across the audited states.');
            for (const violation of blockingViolations) {
                const targets = violation.nodes.slice(0, 3).map(node => node.target.join(' ')).join(' | ');
                console.error(
                    '- ' + violation.id + ' (' + violation.impact + ') on ' + violation.page +
                    ' at ' + violation.width + ' px, ' + violation.nodes.length + ' node(s): ' + targets,
                );
                violation.nodes.forEach((node) => console.error('  axe node: ' + JSON.stringify({
                    html: node.html,
                    failureSummary: node.failureSummary,
                })));
            }
            process.exitCode = 1;
        } else {
            console.log('axe-core: no Project N/theme violations. ' + platformCoreExclusions.length + ' known platform-core violation instance(s) are reported separately.');
        }
    } catch (error) {
        // Preserve the partial axe report when a browser interaction aborts the run.
        // Without this, only screenshots survive and the violations already collected
        // before the failing interaction cannot be inspected.
        const partialReport = {
            platform: platform,
            version: version,
            baseUrl: baseUrl,
            generatedAt: new Date().toISOString(),
            viewportWidths: [320, 390, 768, 1280],
            tags: tags,
            results: results,
            blockingViolations: blockingViolations,
            platformCoreExclusions: platformCoreExclusions,
            fatalError: error.message,
        };
        fs.writeFileSync(
            path.join(outputDirectory, 'axe-' + platform.toLowerCase() + '-' + version + '-partial.json'),
            JSON.stringify(partialReport, null, 2),
        );
        throw error;
    } finally {
        await browser.close();
    }
}

async function verifyNavigationAndUserMenu(page, width, pageName) {
    const navigation = page.locator('.projectn-global-navigation');
    if (await navigation.count() !== 1) {
        throw new Error('Project N global navigation is missing or duplicated on ' + pageName + '.');
    }

    const navigationLinks = navigation.locator('.projectn-global-navigation__link');
    if (await navigationLinks.count() !== 4) {
        throw new Error('Project N mobile toolbar must expose four destinations on ' + pageName + '.');
    }

    const destinationKeys = await navigationLinks.evaluateAll(links =>
        links.map(link => link.getAttribute('data-destination'))
    );
    if (JSON.stringify(destinationKeys) !== JSON.stringify(['home', 'dashboard', 'courses', 'calendar'])) {
        throw new Error('Project N primary navigation destinations are incomplete or out of order: ' +
            JSON.stringify(destinationKeys));
    }

    const expectedCurrent = {
        'site-home': 'home',
        'learner-site-home': 'home',
        'dashboard': 'dashboard',
        'learner-dashboard': 'dashboard',
        'my-courses': 'courses',
        'learner-my-courses': 'courses',
    }[pageName];
    if (expectedCurrent) {
        const currentKeys = await navigationLinks.evaluateAll(links =>
            links.filter(link => link.getAttribute('aria-current') === 'page')
                .map(link => link.getAttribute('data-destination'))
        );
        if (currentKeys.length !== 1 || currentKeys[0] !== expectedCurrent) {
            throw new Error('Incorrect current destination on ' + pageName + ': ' + JSON.stringify(currentKeys));
        }
    }

    const bounds = await navigation.boundingBox();
    if (!bounds || bounds.x < 0 || bounds.x + bounds.width > width + 1) {
        throw new Error('Project N navigation exceeds the viewport on ' + pageName + ' at ' + width + ' px.');
    }

    if (width < 768 && (await navigation.evaluate(element => getComputedStyle(element).position)) !== 'fixed') {
        throw new Error('Project N mobile navigation is not fixed to the viewport bottom.');
    }
    if (width >= 768) {
        const desktopStacking = await page.evaluate(() => {
            const navigation = document.querySelector('.projectn-global-navigation');
            const boostBar = document.querySelector('.navbar.fixed-top');
            if (!navigation || !boostBar) {
                return null;
            }
            const navigationBounds = navigation.getBoundingClientRect();
            const boostBounds = boostBar.getBoundingClientRect();
            return {
                navigationTop: navigationBounds.top,
                boostBarBottom: boostBounds.bottom,
                boostBarPosition: getComputedStyle(boostBar).position,
            };
        });
        if (!desktopStacking || (desktopStacking.boostBarPosition === 'fixed' &&
                desktopStacking.navigationTop < desktopStacking.boostBarBottom - 1)) {
            throw new Error('Project N desktop navigation is missing or covered by Boost fixed navbar at ' +
                width + ' px: ' + JSON.stringify(desktopStacking));
        }
    }

    await page.waitForFunction(() => {
        const menus = [...document.querySelectorAll('nav.moremenu')];
        return menus.every(menu => menu.getAttribute('aria-label')?.trim() || menu.getAttribute('aria-labelledby'));
    }, null, { timeout: 5000 });

    // The native core/moremenu template must use the Bootstrap data attribute
    // matching the platform generation (4.5: Bootstrap 4; 5.x: Bootstrap 5).
    const expectedDropdownAttribute = Number.parseFloat(version) >= 5 ? 'data-bs-toggle' : 'data-toggle';
    const moreMenuToggles = await page.locator('nav.moremenu a.dropdown-toggle').evaluateAll(
        (controls, attribute) => controls.map(control => ({
            html: control.outerHTML,
            hasExpectedAttribute: control.getAttribute(attribute) === 'dropdown',
        })),
        expectedDropdownAttribute
    );
    // The core template's overflow toggle is conditional: Moodle removes its
    // initially hidden "more" item when the navigation fits. Validate rendered
    // dropdown toggles when present; do not fail pages with no overflow menu.
    if (moreMenuToggles.some(control => !control.hasExpectedAttribute)) {
        throw new Error('Native core/moremenu uses an unexpected Bootstrap dropdown attribute for ' +
            platform + ' ' + version + ': ' + JSON.stringify(moreMenuToggles));
    }

    // The ARIA repair runs asynchronously with the theme AMD module. Wait for
    // its contextual description when a native page-changing select is present.
    // Moodle 5.3 puts urlselect on the select element; older versions may wrap it.
    await page.waitForFunction(() => {
        const changes = document.querySelectorAll('.singleselect select, .urlselect select, select.urlselect');
        return changes.length === 0 || [...changes].every(control =>
            (control.getAttribute('aria-describedby') || '').split(/\s+/).includes('projectn-note-changes')
        );
    }, null, { timeout: 5000 });

    const filterContext = await page.evaluate(() => {
        const updates = document.querySelectorAll(
            '.block_myoverview [data-region="filter"] .dropdown-toggle, ' +
            '#groupingdropdown, #sortingdropdown, #displaydropdown, ' +
            '.block_timeline .dropdown-toggle, [data-region="timeline"] .dropdown-toggle, select.cal_courses_flt'
        );
        const changes = document.querySelectorAll('.singleselect select, .urlselect select, select.urlselect');
        return [
            ...[...updates].map(control => ({
                control: control.outerHTML,
                expected: 'projectn-note-updates',
                describedby: (control.getAttribute('aria-describedby') || '').split(/\s+/).filter(Boolean),
            })),
            ...[...changes].map(control => ({
                control: control.outerHTML,
                expected: 'projectn-note-changes',
                describedby: (control.getAttribute('aria-describedby') || '').split(/\s+/).filter(Boolean),
            })),
        ];
    });
    const missingFilterContext = filterContext.filter(item => !item.describedby.includes(item.expected));
    if (missingFilterContext.length) {
        throw new Error('Native Moodle filters are missing their specific contextual descriptions adapted from Épure: ' +
            JSON.stringify(missingFilterContext));
    }

    // The Timeline implementation differs by platform generation: Moodle 5.3 renders React controls,
    // while Moodle/Iomad 4.5 and Iomad 5.2 use their native Mustache templates. All four must expose
    // both controls and receive the list-update description from the shared ARIA repair.
    if (pageName === 'learner-dashboard') {
        const timelineControls = await page.locator(
            '.block_timeline [data-region="day-filter"] .dropdown-toggle, ' +
            '.block_timeline [data-region="view-selector"] .dropdown-toggle, ' +
            '[data-region="timeline"] [data-region="day-filter"] .dropdown-toggle, ' +
            '[data-region="timeline"] [data-region="view-selector"] .dropdown-toggle'
        ).evaluateAll(controls => controls.map(control => ({
            region: control.closest('[data-region="day-filter"], [data-region="view-selector"]')?.getAttribute('data-region'),
            describedby: (control.getAttribute('aria-describedby') || '').split(/\s+/).filter(Boolean),
            html: control.outerHTML,
        })));
        const regions = [...new Set(timelineControls.map(control => control.region))];
        if (!regions.includes('day-filter') || !regions.includes('view-selector') ||
                timelineControls.some(control => !control.describedby.includes('projectn-note-updates'))) {
            throw new Error('Timeline native/React filters are missing their expected contextual descriptions: ' +
                JSON.stringify(timelineControls));
        }
    }

    const ariaRepairs = await page.evaluate(() => {
        const brokenAriaControls = [...document.querySelectorAll('[aria-controls]')]
            // TinyMCE creates split-menu panels lazily, only when the parent toolbar
            // control is activated. Its chevron buttons are permanently removed from
            // the tab order (tabindex="-1") and may temporarily reference a menu
            // that does not exist yet. Do not treat these transient editor internals
            // as broken Project N repairs; all other IDREFs must resolve.
            .filter(element => !(
                element.matches('.tox-tbtn.tox-split-button__chevron[tabindex="-1"]') &&
                element.closest('.tox-tinymce')
            ))
            .flatMap(element => {
                const controls = element.getAttribute('aria-controls') || '';
                return controls.split(/\s+/).filter(id => id && !document.getElementById(id)).map(missingId => ({
                    tagName: element.tagName.toLowerCase(),
                    id: element.id || '',
                    className: String(element.className || ''),
                    ariaControls: controls,
                    missingId,
                    html: element.outerHTML.slice(0, 500),
                }));
            });
        return {
            unnamedMoremenus: [...document.querySelectorAll('nav.moremenu')]
                .filter(menu => !menu.getAttribute('aria-label')?.trim() && !menu.getAttribute('aria-labelledby'))
                .length,
            invalidAriaHidden: document.querySelectorAll('[aria-hidden="1"]').length,
            brokenAriaControls,
        };
    });
    if (ariaRepairs.unnamedMoremenus || ariaRepairs.invalidAriaHidden || ariaRepairs.brokenAriaControls.length) {
        throw new Error('Project N ARIA repairs are incomplete on ' + pageName + ': ' + JSON.stringify(ariaRepairs));
    }

    const userMenuToggle = page.locator('#user-menu-toggle').first();
    if (await userMenuToggle.count() !== 1) {
        throw new Error('Native Moodle user-menu toggle is missing on ' + pageName + '.');
    }
    await page.waitForFunction(() => {
        const toggle = document.querySelector('#user-menu-toggle');
        const visibleText = toggle?.querySelector('.userbutton')?.innerText?.replace(/\s+/g, ' ').trim();
        const accessibleName = toggle?.getAttribute('aria-label') || '';
        return !visibleText || accessibleName.toLocaleLowerCase().includes(visibleText.toLocaleLowerCase());
    }, null, { timeout: 5000 });

    const userMenuName = await userMenuToggle.evaluate(element => ({
        visibleText: [element.querySelector('.userbutton')?.innerText, element.querySelector('.userfirstname')?.innerText]
            .filter(Boolean).join(' ').replace(/\s+/g, ' ').trim(),
        accessibleName: element.getAttribute('aria-label') || '',
    }));
    if (userMenuName.visibleText &&
        !userMenuName.accessibleName.toLocaleLowerCase().includes(userMenuName.visibleText.toLocaleLowerCase())) {
        throw new Error('User-menu accessible name omits its visible label on ' + pageName +
            ' at ' + width + ' px: ' + JSON.stringify(userMenuName));
    }

    // Ensure the native Boost loader and user-menu modules have actually executed.
    // requirejs.defined() only tells us that a module definition exists; it does not
    // guarantee that the factory (and Bootstrap's delegated dropdown handlers) ran.
    await page.evaluate(() => new Promise((resolve, reject) => {
        if (!window.requirejs) {
            reject(new Error('RequireJS is not available.'));
            return;
        }
        const timeout = window.setTimeout(() => reject(new Error('Boost modules did not initialise.')), 15000);
        window.requirejs(['theme_boost/loader', 'core/usermenu'], () => {
            window.clearTimeout(timeout);
            resolve(true);
        }, error => {
            window.clearTimeout(timeout);
            reject(error);
        });
    }));

    const runtime = await page.evaluate(() => ({
        bootstrapGlobal: typeof window.bootstrap,
        bootstrapDropdownVersion: window.bootstrap?.Dropdown?.VERSION || null,
        jqueryVersion: window.jQuery?.fn?.jquery || null,
        jqueryDropdown: typeof window.jQuery?.fn?.dropdown,
        requirejs: typeof window.requirejs,
        userMenuModuleDefined: window.requirejs?.defined?.('core/usermenu') ?? null,
        boostLoaderDefined: window.requirejs?.defined?.('theme_boost/loader') ?? null,
        bootstrapModuleDefined: window.requirejs?.defined?.('bootstrap') ?? null,
        scripts: [...document.scripts].map(script => script.src).filter(Boolean),
    }));
    const dropdownEvents = [];
    await page.evaluate(() => {
        const toggle = document.querySelector('#user-menu-toggle');
        const parent = toggle?.closest('.dropdown');
        if (!parent) {
            return;
        }
        parent.addEventListener('show.bs.dropdown', () => {
            window.__projectnDropdownEvents = (window.__projectnDropdownEvents || []).concat('native-show');
        });
        parent.addEventListener('shown.bs.dropdown', () => {
            window.__projectnDropdownEvents = (window.__projectnDropdownEvents || []).concat('native-shown');
        });
        if (window.jQuery) {
            window.jQuery(parent).on('show.bs.dropdown shown.bs.dropdown', event => {
                window.__projectnDropdownEvents = (window.__projectnDropdownEvents || []).concat('jquery-' + event.type);
            });
        }
    });
    // Moodle/Iomad may keep the course-index drawer open on dashboard and course pages.
    // Close it before clicking the user menu so the drawer's overlay cannot intercept the pointer.
    const courseIndexDrawer = page.locator('#theme_boost-drawers-courseindex');
    if (await courseIndexDrawer.count() && await courseIndexDrawer.evaluate(element => element.classList.contains('show'))) {
        const closeDrawer = courseIndexDrawer.locator('[data-action="closedrawer"]').first();
        if (await closeDrawer.count()) {
            await closeDrawer.click();
            await page.waitForFunction(() => {
                const drawer = document.querySelector('#theme_boost-drawers-courseindex');
                return !drawer || !drawer.classList.contains('show');
            });
        }
    }


    await userMenuToggle.click();
    await page.waitForFunction(() => {
        const menu = document.querySelector('#user-action-menu');
        if (!menu) {
            return false;
        }
        const style = getComputedStyle(menu);
        const rect = menu.getBoundingClientRect();
        return menu.classList.contains('show') && style.display !== 'none' && rect.width > 0 && rect.height > 0;
    }, null, { timeout: 5000 }).catch(async () => {
        const diagnostic = await page.locator('#user-menu-toggle').evaluate(element => ({
            html: element.outerHTML,
            expanded: element.getAttribute('aria-expanded'),
            menu: document.querySelector('#user-action-menu')?.outerHTML || null,
            menuDisplay: document.querySelector('#user-action-menu') ? getComputedStyle(document.querySelector('#user-action-menu')).display : null,
            dropdown: element.closest('.dropdown')?.outerHTML || null,
            dropdownEvents: window.__projectnDropdownEvents || [],
        }));
        throw new Error('Native Moodle user menu did not open on ' + pageName + ' at ' + width +
            ' px. Runtime: ' + JSON.stringify(runtime) + '. Diagnostic: ' + JSON.stringify(diagnostic));
    });

    // Close the menu again so the accessibility audit starts from a stable page state.
    await userMenuToggle.click();
}

async function waitForMoodle53TimelineReady(page) {
    // Moodle 5.3 mounts the Timeline block as a React component. Its accessible
    // labels are fetched asynchronously, so domcontentloaded alone is not a
    // reliable signal that the component is ready for an accessibility audit.
    await page.waitForSelector('[data-region="timeline"]', { state: 'visible', timeout: 15000 });
    await page.waitForFunction(() => {
        const timeline = document.querySelector('[data-region="timeline"]');
        if (!timeline) {
            return false;
        }

        const dayFilter = timeline.querySelector('button[aria-controls="menudayfilter"]');
        const viewSelector = timeline.querySelector('button[aria-controls="menusortby"]');
        const searchInput = timeline.querySelector('input[data-action="search"]');
        const searchLabel = searchInput && [...timeline.querySelectorAll('label')]
            .find(label => label.htmlFor === searchInput.id);

        return Boolean(
            dayFilter?.getAttribute('aria-label')?.trim() &&
            viewSelector?.getAttribute('aria-label')?.trim() &&
            searchInput?.getAttribute('placeholder')?.trim() &&
            searchLabel?.textContent?.trim()
        );
    }, null, { timeout: 15000 });
}

async function auditPage(page, pageName, width, results, blockingViolations, platformCoreExclusions) {
    // Audit the stable page, not a transient Bootstrap tooltip opened by the preceding
    // menu interaction. Clear hover/focus and wait for Bootstrap to dispose its fading
    // tooltip node; visible tooltip states need their own interaction audit.
    await page.evaluate(() => {
        if (document.activeElement instanceof HTMLElement) {
            document.activeElement.blur();
        }
    });
    const viewport = page.viewportSize();
    // Keep away from Boost's top-left course-index drawer trigger.
    await page.mouse.move(viewport.width + 20, viewport.height + 20);
    // Explicitly hide Bootstrap tooltips left open by the preceding navigation/menu
    // assertions. Bootstrap 5 exposes instances through its namespace; Bootstrap 4
    // exposes the jQuery plugin. Moving the pointer alone does not reliably dispose
    // a tooltip when focus and hover changed in the same interaction.
    // Leave the last hovered/focused control before hiding tooltips; otherwise
    // Bootstrap can immediately show the same tooltip again during the audit.
    await page.evaluate(() => {
        if (document.activeElement && typeof document.activeElement.blur === 'function') {
            document.activeElement.blur();
        }
        document.querySelectorAll('[data-bs-toggle="tooltip"], [data-toggle="tooltip"]').forEach(trigger => {
            window.bootstrap?.Tooltip?.getInstance(trigger)?.hide();
            if (window.jQuery?.fn?.tooltip && window.jQuery(trigger).data('bs.tooltip')) {
                window.jQuery(trigger).tooltip('hide');
            }
        });
        // Some Moodle/Boost triggers retain a generated tooltip node after hide().
        // Force those transient presentation nodes out of the accessibility tree.
        document.querySelectorAll('.tooltip').forEach(tooltip => {
            tooltip.hidden = true;
            tooltip.setAttribute('aria-hidden', 'true');
            tooltip.style.display = 'none';
            tooltip.style.visibility = 'hidden';
            tooltip.style.opacity = '0';
        });
    });
    // Same settling criterion as Épure's wait_for_animations(): let jQuery and Web Animations finish
    // before auditing the stable, closed-tooltip state.
    await page.waitForFunction(() => {
        const jqueryIdle = !(window.jQuery && window.jQuery(':animated').length);
        const animationsIdle = !document.getAnimations().some(animation =>
            animation.playState === 'running' && animation.effect
            && Number.isFinite(animation.effect.getComputedTiming().endTime)
        );
        return jqueryIdle && animationsIdle;
    }, null, {timeout: 10000});
    // Bootstrap may retain a hidden tooltip node in the DOM after hide(). Wait for
    // visible tooltips to close, not for the implementation to destroy every node.
    try {
        await page.waitForFunction(() => [...document.querySelectorAll('.tooltip')].every(tooltip => {
            const style = window.getComputedStyle(tooltip);
            return style.display === 'none' || style.visibility === 'hidden' || Number(style.opacity) === 0;
        }), null, {timeout: 10000});
    } catch (error) {
        const visibletooltips = await page.locator('.tooltip').evaluateAll(tooltips => tooltips.map(tooltip => ({
            id: tooltip.id,
            className: tooltip.className,
            text: (tooltip.innerText || '').slice(0, 120),
            visibility: getComputedStyle(tooltip).visibility,
            display: getComputedStyle(tooltip).display,
            opacity: getComputedStyle(tooltip).opacity,
        })));
        throw new Error('Bootstrap tooltip remained visible before axe audit: ' +
            JSON.stringify(visibletooltips) + '; ' + error.message);
    }
    // Remove only the now-hidden transient nodes from this isolated audit snapshot.
    await page.evaluate(() => document.querySelectorAll('.tooltip').forEach(tooltip => tooltip.remove()));
    await page.addScriptTag({ path: require.resolve('axe-core/axe.min.js') });
    // Loading the audit bundle can give pending Bootstrap events another turn to
    // finish. Recheck the stable state immediately before axe scans the document:
    // transient tooltip nodes are not page content and must not leak into landmarks.
    await page.evaluate(() => {
        if (document.activeElement && typeof document.activeElement.blur === 'function') {
            document.activeElement.blur();
        }
        document.querySelectorAll('.tooltip').forEach(tooltip => tooltip.remove());
    });
    const report = await page.evaluate(async selectedTags => {
        return window.axe.run(document, {
            runOnly: { type: 'tag', values: selectedTags },
        });
    }, tags);

    const summary = {
        page: pageName,
        width: width,
        url: page.url(),
        passes: report.passes.length,
        incomplete: report.incomplete.length,
        violations: report.violations.map(violation => ({
            id: violation.id,
            impact: violation.impact,
            description: violation.description,
            help: violation.help,
            helpUrl: violation.helpUrl,
            nodes: violation.nodes.map(node => ({
                target: node.target,
                html: node.html,
                failureSummary: node.failureSummary,
                any: node.any,
                all: node.all,
                none: node.none,
            })),
        })),
        diagnostics: await page.evaluate(() => {
            const describe = element => {
                const style = window.getComputedStyle(element);
                const rect = element.getBoundingClientRect();
                return {
                    html: element.outerHTML,
                    rect: {
                        x: rect.x,
                        y: rect.y,
                        width: rect.width,
                        height: rect.height,
                    },
                    display: style.display,
                    position: style.position,
                    minWidth: style.minWidth,
                    minHeight: style.minHeight,
                    width: style.width,
                    height: style.height,
                    padding: style.padding,
                    margin: style.margin,
                    lineHeight: style.lineHeight,
                    fontSize: style.fontSize,
                };
            };
            return {
                projectnNavigation: [...document.querySelectorAll('.projectn-global-navigation')].map(describe),
                projectnLinks: [...document.querySelectorAll('.projectn-global-navigation__link')].map(describe),
                timelineButtons: [...document.querySelectorAll(
                    'button[aria-label="Filter timeline by date"], button[aria-label="Sort timeline items"]'
                )].map(describe),
                moremenus: [...document.querySelectorAll('nav.moremenu.navigation')].map(element => ({
                    html: element.outerHTML,
                    ariaLabel: element.getAttribute('aria-label'),
                    listRole: element.querySelector('ul')?.getAttribute('role') || null,
                    listClass: element.querySelector('ul')?.className || null,
                })),
                tooltips: [...document.querySelectorAll('.tooltip')].map(tooltip => {
                    const id = tooltip.id;
                    const triggers = id ? [...document.querySelectorAll('[aria-describedby]')]
                        .filter(element => (element.getAttribute('aria-describedby') || '').split(/\s+/).includes(id))
                        .map(element => element.outerHTML) : [];
                    const rect = tooltip.getBoundingClientRect();
                    return {
                        html: tooltip.outerHTML,
                        visible: getComputedStyle(tooltip).display !== 'none' && rect.width > 0 && rect.height > 0,
                        rect: {x: rect.x, y: rect.y, width: rect.width, height: rect.height},
                        triggers: triggers,
                    };
                }),
                stylesheets: [...document.styleSheets].map(sheet => sheet.href).filter(Boolean),
            };
        }),
    };
    results.push(summary);

    for (const violation of summary.violations) {
        const exclusion = getPlatformCoreExclusion(pageName, violation);
        if (exclusion) {
            platformCoreExclusions.push({
                page: pageName,
                width: width,
                id: violation.id,
                impact: violation.impact,
                rationale: exclusion,
                nodes: violation.nodes,
            });
            continue;
        }

        blockingViolations.push({
            page: pageName,
            width: width,
            id: violation.id,
            impact: violation.impact,
            description: violation.description,
            nodes: violation.nodes,
        });
        const safeName = pageName.replace(/[^a-z0-9-]/gi, '-');
        await page.screenshot({
            path: path.join(outputDirectory, 'failure-' + safeName + '-' + width + '-' + violation.id + '.png'),
            fullPage: true,
        });
    }
}

function getPlatformCoreExclusion(pageName, violation) {
    const targets = violation.nodes.flatMap(node => node.target);
    if ((pageName === 'course-index' || pageName === 'learner-course-index') &&
            violation.id === 'heading-order' && targets.some(target => target.endsWith('.coursename'))) {
        return 'Moodle/Iomad core course-index template uses an h3 course title without the preceding heading level; this page is not rendered or templated by Project N.';
    }

    if (platform === 'Iomad' && pageName === 'learner-course-index' &&
            violation.id === 'landmark-one-main' && targets.includes('html')) {
        return 'Iomad core course-index response lacks the single main landmark; this is outside the theme-owned course dashboard and course view.';
    }

    if (platform === 'Iomad' && pageName === 'learner-course-index' &&
            violation.id === 'region' && targets.includes('#page')) {
        return 'Iomad core course-index response has page content outside a landmark; this is outside the theme-owned course dashboard and course view.';
    }

    if (platform === 'Iomad' && pageName === 'course-index' &&
            violation.id === 'heading-order' &&
            targets.includes('div[data-categoryid="2"] > .info > .categoryname.aabtn')) {
        return 'Iomad core course-index category heading skips a heading level; Project N does not render this native category listing.';
    }

    if (platform === 'Iomad' && pageName === 'learner-course-index' &&
            violation.id === 'heading-order' &&
            targets.includes('div[data-categoryid="2"] > .info > .categoryname.aabtn')) {
        return 'Iomad core course-index category heading skips a heading level; Project N does not render this native category listing.';
    }

    if (platform === 'Iomad' && pageName === 'dashboard' &&
            violation.id === 'aria-allowed-role' &&
            violation.nodes.every(node => node.html.includes('role="combobox"') &&
                node.target.some(target => target.startsWith('#form_autocomplete_input-')))) {
        return 'Iomad core company-administration search autocomplete exposes a role combination flagged by axe-core; it is outside Project N.';
    }

    if (platform === 'Iomad' && pageName === 'dashboard' &&
            violation.id === 'color-contrast' &&
            violation.nodes.every(node => node.target.includes('a[href$="#CompanyAdmin"]') &&
                node.html.includes('data-bs-toggle="tab"'))) {
        return 'Iomad core company-administration tab colour contrast is outside the Project N learner interface.';
    }

    // The native Boost columns2 layout renders #region-main as a plain div,
    // not as a main landmark or a named region. Its activity heading (and, on
    // Moodle 4.5, the native activity header) therefore triggers axe's region
    // rule. Project N inherits this layout and does not replace its structure;
    // keep the finding visible as platform-core debt rather than adding a
    // theme-specific landmark repair without a cross-layout contract.
    const nativeActivityPages = [
        'learner-activity-page-view',
        'learner-assignment-view',
        'learner-forum-view',
        'learner-quiz-view',
    ];
    if (nativeActivityPages.includes(pageName) && violation.id === 'region' &&
            targets.length > 0 && targets.every(target =>
                target === '#region-main > h2' || target === '.activity-header')) {
        return 'The native Boost columns2 layout exposes #region-main as an unlandmarked div; the activity heading/header is outside a landmark. Project N inherits this Moodle/Iomad core layout and does not override it.';
    }

    return null;
}

main().catch(error => {
    console.error(error);
    process.exitCode = 1;
});
