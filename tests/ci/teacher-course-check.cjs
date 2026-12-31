const { chromium } = require('playwright');

const required = ['BASE_URL', 'TEACHER_USERNAME', 'TEACHER_PASSWORD', 'TEACHER_COURSE_ID'];
for (const name of required) {
    if (!process.env[name]) {
        throw new Error(name + ' is required for the teacher course checks.');
    }
}

async function main() {
    const browser = await chromium.launch({headless: true});
    try {
        const page = await browser.newPage();
        await page.goto(new URL('/login/index.php', process.env.BASE_URL).toString(), {
            waitUntil: 'domcontentloaded',
        });
        await page.locator('#username').fill(process.env.TEACHER_USERNAME);
        await page.locator('#password').fill(process.env.TEACHER_PASSWORD);
        await Promise.all([
            page.waitForURL(url => !url.pathname.endsWith('/login/index.php'), {timeout: 30000}).catch(() => null),
            page.locator('#loginbtn').click(),
        ]);
        if (new URL(page.url()).pathname.endsWith('/login/index.php')) {
            throw new Error('The dedicated teacher account could not log in.');
        }

        await page.goto(new URL('/my/', process.env.BASE_URL).toString(), {waitUntil: 'domcontentloaded'});
        const dashboard = page.locator('.projectn-teacher-dashboard');
        if (await dashboard.count() !== 1 || !(await dashboard.isVisible())) {
            throw new Error('The teacher dashboard is not rendered for a user with effective teaching capabilities.');
        }
        if (await page.locator('.projectn-course-dashboard--learner').count() !== 0) {
            throw new Error('A teacher-only account must not receive an empty learner course panel.');
        }

        const courseCard = dashboard.locator('.projectn-course-card').filter({
            has: page.getByRole('heading', {name: 'Project N learner validation'}),
        });
        if (await courseCard.count() !== 1) {
            throw new Error('The enrolled editing teacher course is missing from the teacher dashboard.');
        }
        if (await courseCard.locator('.projectn-course-card__title a').count() !== 1 ||
                await courseCard.locator('.projectn-course-card__action').count() !== 0) {
            throw new Error('The teacher course title must be the only link to the course itself.');
        }

        const expected = [
            {name: 'Participants', path: '/user/index.php'},
            {name: 'Gradebook', path: '/grade/report/index.php'},
            {name: 'Course settings', path: '/course/edit.php'},
        ];
        const links = [];
        const analysislink = courseCard.getByRole('link', {name: 'Pedagogical analysis', exact: true});
        if (await analysislink.count() !== 1) {
            throw new Error('The pedagogical analysis action is missing from the editing teacher course card.');
        }
        const analysisurl = await analysislink.getAttribute('href');
        for (const action of expected) {
            const link = courseCard.getByRole('link', {name: action.name, exact: true});
            if (await link.count() !== 1) {
                throw new Error('Expected native teacher action is missing: ' + action.name);
            }
            const href = await link.getAttribute('href');
            const url = new URL(href, process.env.BASE_URL);
            if (url.pathname !== action.path || url.searchParams.get('id') !== String(process.env.TEACHER_COURSE_ID)) {
                throw new Error('Unexpected native destination for ' + action.name + ': ' + href);
            }
            links.push({name: action.name, href});
        }

        // Load axe once, then audit the same dashboard at each responsive viewport.
        await page.addScriptTag({path: require.resolve('axe-core/axe.min.js')});
        const auditedWidths = [];
        for (const width of [320, 390, 768, 1280]) {
            await page.setViewportSize({width, height: 844});
            await page.waitForTimeout(100);

            const dimensions = await page.evaluate(() => ({
                viewport: document.documentElement.clientWidth,
                document: document.documentElement.scrollWidth,
            }));
            if (dimensions.document > dimensions.viewport + 1) {
                throw new Error('Horizontal overflow in teacher dashboard at ' + width + 'px: ' +
                    JSON.stringify(dimensions));
            }

            const accessibility = await page.evaluate(async () => window.axe.run(
                document.querySelector('.projectn-teacher-dashboard'),
                {runOnly: {type: 'tag', values: ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa']}},
            ));
            if (accessibility.violations.length) {
                throw new Error('Teacher dashboard accessibility violations at ' + width + 'px: ' +
                    JSON.stringify(accessibility.violations.map(item => ({
                        id: item.id,
                        impact: item.impact,
                        targets: item.nodes.map(node => node.target),
                    }))));
            }
            auditedWidths.push(width);
        }

        // Verify that the native destinations accept the editing teacher session.
        for (const link of links) {
            await page.goto(new URL(link.href, process.env.BASE_URL).toString(), {
                waitUntil: 'domcontentloaded',
            });
            const current = new URL(page.url());
            if (current.pathname.endsWith('/login/index.php') || current.pathname === '/error/index.php') {
                throw new Error('Native destination rejected the editing teacher: ' + link.name + ' (' + current.href + ')');
            }
            if (await page.getByText('You do not have permission to view this page', {exact: false}).count()) {
                throw new Error('Native destination denied the editing teacher: ' + link.name);
            }
        }

        // Open the new native structural report and audit it independently.
        await page.goto(new URL(analysisurl, process.env.BASE_URL).toString(), {
            waitUntil: 'domcontentloaded',
        });
        if (new URL(page.url()).pathname !== '/theme/projectn/analysis.php') {
            throw new Error('The pedagogical analysis route did not open for the editing teacher.');
        }
        await page.addScriptTag({path: require.resolve('axe-core/axe.min.js')});
        if (await page.getByRole('heading', {name: 'Pedagogical course analysis'}).count() !== 1 ||
                await page.getByRole('heading', {name: 'Observed course structure'}).count() !== 1) {
            throw new Error('The native pedagogical analysis report is missing its expected headings.');
        }
        // Restrict the inventory check to the direct activity links in the observed
        // structure. getByText() also matches ancestor containers containing the
        // same text, which produced false duplicate counts on Moodle 4.5.
        const activitylinks = page.locator('.projectn-analysis__section > ul > li > a');
        const assignmentcount = await activitylinks.filter({hasText: 'Learner assignment validation'}).count();
        const forumcount = await activitylinks.filter({hasText: 'Learner forum validation'}).count();
        if (assignmentcount !== 1 || forumcount !== 1) {
            const reporttext = await page.locator('.projectn-analysis').innerText();
            throw new Error('The pedagogical report did not inventory the expected course activities. ' +
                JSON.stringify({assignmentcount, forumcount, reporttext}));
        }
        const reportWidths = [];
        for (const width of [320, 390, 768, 1280]) {
            await page.setViewportSize({width, height: 844});
            await page.waitForTimeout(100);
            const dimensions = await page.evaluate(() => ({
                viewport: document.documentElement.clientWidth,
                document: document.documentElement.scrollWidth,
            }));
            if (dimensions.document > dimensions.viewport + 1) {
                throw new Error('Horizontal overflow in pedagogical report at ' + width + 'px: ' +
                    JSON.stringify(dimensions));
            }
            const accessibility = await page.evaluate(async () => window.axe.run(
                document.querySelector('.projectn-analysis'),
                {runOnly: {type: 'tag', values: ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa']}},
            ));
            if (accessibility.violations.length) {
                throw new Error('Pedagogical report accessibility violations at ' + width + 'px: ' +
                    JSON.stringify(accessibility.violations.map(item => ({
                        id: item.id,
                        impact: item.impact,
                        targets: item.nodes.map(node => node.target),
                    }))));
            }
            reportWidths.push(width);
        }

        console.log('Teacher dashboard, native course actions and pedagogical analysis passed. ' +
            'Dashboard axe viewports: ' + auditedWidths.join(', ') +
            'px; report axe viewports: ' + reportWidths.join(', ') + 'px. ' + JSON.stringify(links));
    } finally {
        await browser.close();
    }
}

main().catch(error => {
    console.error(error);
    process.exitCode = 1;
});
