const { chromium } = require('playwright');

const required = [
    'BASE_URL',
    'LEARNER_USERNAME',
    'LEARNER_PASSWORD',
    'LEARNER_ASSIGN_CM_ID',
    'LEARNER_FORUM_CM_ID',
    'LEARNER_FORUM_DISCUSSION_ID',
    'LEARNER_QUIZ_CM_ID',
];
for (const name of required) {
    if (!process.env[name]) {
        throw new Error(name + ' is required for native activity interaction checks.');
    }
}

const baseUrl = process.env.BASE_URL;
const viewportWidths = [320, 390, 768, 1280];

async function login(page) {
    await page.goto(new URL('/login/index.php', baseUrl).toString(), {
        waitUntil: 'domcontentloaded',
    });
    await page.locator('#username').fill(process.env.LEARNER_USERNAME);
    await page.locator('#password').fill(process.env.LEARNER_PASSWORD);
    await Promise.all([
        page.waitForURL(url => !url.pathname.endsWith('/login/index.php'), {timeout: 30000}).catch(() => null),
        page.locator('#loginbtn').click(),
    ]);
    if (new URL(page.url()).pathname.endsWith('/login/index.php')) {
        throw new Error('The dedicated learner account could not log in.');
    }
}

async function checkResponsive(page, label) {
    for (const width of viewportWidths) {
        await page.setViewportSize({width, height: 844});
        await page.waitForTimeout(100);
        const dimensions = await page.evaluate(() => {
            const viewport = document.documentElement.clientWidth;
            const offenders = [...document.querySelectorAll('body *')]
                .map(element => {
                    const rect = element.getBoundingClientRect();
                    const drawer = element.closest('.drawer');
                    const drawerRect = drawer ? drawer.getBoundingClientRect() : null;
                    // Boost keeps closed drawers in the DOM. Their bounding boxes can
                    // overlap the viewport edge without being open or interactive.
                    const drawerOpenClasses = {
                        'theme_boost-drawers-blocks': 'drawer-open-blocks',
                        'theme_boost-drawers-courseindex': 'drawer-open-index',
                        'nav-drawer': 'drawer-open-left',
                    };
                    const openClass = drawer ? drawerOpenClasses[drawer.id] : null;
                    const explicitlyHidden = Boolean(drawer && (
                        drawer.getAttribute('aria-hidden') === 'true' ||
                        drawer.classList.contains('hidden') ||
                        drawer.classList.contains('d-none')
                    ));
                    const outsideViewport = Boolean(drawer && drawerRect &&
                        (drawerRect.left >= viewport || drawerRect.right <= 0));
                    const inClosedDrawer = Boolean(drawer && (
                        outsideViewport ||
                        (openClass && !document.body.classList.contains(openClass)) ||
                        (!openClass && explicitlyHidden)
                    ));
                    // Native Moodle tables may be wider than a phone, provided they
                    // remain inside an intentional horizontal scroll region. Their
                    // descendants must not be reported as page-level overflow.
                    let horizontalScroller = element.parentElement;
                    let inHorizontalScroller = false;
                    while (horizontalScroller && horizontalScroller !== document.body) {
                        const scrollerStyle = window.getComputedStyle(horizontalScroller);
                        const scrollerRect = horizontalScroller.getBoundingClientRect();
                        if (
                            ['auto', 'scroll', 'overlay'].includes(scrollerStyle.overflowX) &&
                            horizontalScroller.scrollWidth > horizontalScroller.clientWidth &&
                            scrollerRect.left >= -1 &&
                            scrollerRect.right <= viewport + 1
                        ) {
                            inHorizontalScroller = true;
                            break;
                        }
                        horizontalScroller = horizontalScroller.parentElement;
                    }
                    const style = window.getComputedStyle(element);
                    const ancestors = [];
                    let node = element;
                    while (node && ancestors.length < 8) {
                        const parentRect = node.getBoundingClientRect();
                        const parentStyle = window.getComputedStyle(node);
                        ancestors.push({
                            tag: node.tagName.toLowerCase(),
                            id: node.id || '',
                            className: typeof node.className === 'string' ? node.className : '',
                            left: Math.round(parentRect.left),
                            right: Math.round(parentRect.right),
                            width: Math.round(parentRect.width),
                            clientWidth: node.clientWidth,
                            scrollWidth: node.scrollWidth,
                            boxSizing: parentStyle.boxSizing,
                            display: parentStyle.display,
                            position: parentStyle.position,
                            overflowX: parentStyle.overflowX,
                            paddingLeft: parentStyle.paddingLeft,
                            paddingRight: parentStyle.paddingRight,
                            marginLeft: parentStyle.marginLeft,
                            marginRight: parentStyle.marginRight,
                        });
                        node = node.parentElement;
                    }
                    return {
                        tag: element.tagName.toLowerCase(),
                        id: element.id || '',
                        className: typeof element.className === 'string' ? element.className : '',
                        left: Math.round(rect.left),
                        right: Math.round(rect.right),
                        width: Math.round(rect.width),
                        position: style.position,
                        overflowX: style.overflowX,
                        scrollWidth: element.scrollWidth,
                        inClosedDrawer,
                        inHorizontalScroller,
                        text: (element.innerText || '').replace(/\s+/g, ' ').slice(0, 100),
                        ancestors,
                    };
                })
                .filter(element => element.width > 0 && !element.inClosedDrawer &&
                    !element.inHorizontalScroller &&
                    (element.right > viewport + 1 || element.left < -1))
                .sort((left, right) => Math.max(right.right - viewport, -right.left) -
                    Math.max(left.right - viewport, -left.left))
                .slice(0, 8);
            return {
                viewport,
                document: document.documentElement.scrollWidth,
                visibleOverflow: offenders.length > 0,
                offenders,
            };
        });
        if (dimensions.visibleOverflow) {
            throw new Error(
                'Horizontal overflow on ' + label + ' at ' + width + ' CSS px: ' +
                JSON.stringify(dimensions),
            );
        }
    }
    await page.setViewportSize({width: 390, height: 844});
}

async function fillEditor(page, editorId, value) {
    // TinyMCE and Atto expose different editable surfaces. Interact with the
    // actual editor, not only Moodle's synchronised hidden textarea.
    const atto = page.locator('#' + editorId + '_editable');
    if (await atto.count()) {
        await atto.fill(value);
        return;
    }

    const iframe = page.locator('#' + editorId + '_ifr');
    if (await iframe.count()) {
        await page.frameLocator('#' + editorId + '_ifr').locator('body').fill(value);
        return;
    }

    const editable = page.locator(
        '#' + editorId + '_editable[contenteditable="true"], #' + editorId + ' [contenteditable="true"]',
    ).first();
    if (await editable.count()) {
        await editable.fill(value);
        return;
    }

    // Moodle can render the native online-text editor as a plain, visible
    // textarea when no rich-text editor is active (for example in CI defaults).
    const textarea = page.locator('textarea#' + editorId);
    if (await textarea.isVisible().catch(() => false)) {
        await textarea.fill(value);
        return;
    }

    const surfaces = await page.locator('iframe, [contenteditable="true"], textarea').evaluateAll(elements =>
        elements.map(element => ({
            tag: element.tagName.toLowerCase(),
            id: element.id || '',
            className: typeof element.className === 'string' ? element.className : '',
            title: element.getAttribute('title') || '',
            ariaLabel: element.getAttribute('aria-label') || '',
            visible: element.getBoundingClientRect().width > 0 && element.getBoundingClientRect().height > 0,
        })).slice(0, 40),
    );
    throw new Error('The native Moodle editor surface #' + editorId +
        ' was not found. Available editor surfaces: ' + JSON.stringify(surfaces));
}

async function verifyAssignment(page) {
    const url = new URL('/mod/assign/view.php', baseUrl);
    url.searchParams.set('id', process.env.LEARNER_ASSIGN_CM_ID);
    await page.goto(url.toString(), {waitUntil: 'domcontentloaded'});
    await checkResponsive(page, 'native assignment view');

    const addSubmissionLink = page.getByRole('link', {name: /add submission/i});
    const addSubmissionButton = page.getByRole('button', {name: /add submission/i});
    let addSubmission;
    if (await addSubmissionLink.count() === 1) {
        addSubmission = addSubmissionLink;
    } else if (await addSubmissionButton.count() === 1) {
        // Moodle versions can render the native action as either a link or a button.
        addSubmission = addSubmissionButton;
    } else {
        const pageState = await page.evaluate(() => ({
            title: document.title,
            body: (document.body.innerText || '').replace(/\s+/g, ' ').slice(0, 1800),
            actions: [...document.querySelectorAll('a, button, input[type="submit"]')]
                .filter(element => {
                    const rect = element.getBoundingClientRect();
                    const style = getComputedStyle(element);
                    return rect.width > 0 && rect.height > 0 &&
                        style.visibility !== 'hidden' && style.display !== 'none';
                })
                .map(element => ({
                    tag: element.tagName.toLowerCase(),
                    text: (element.innerText || element.value || '').replace(/\s+/g, ' ').slice(0, 120),
                    ariaLabel: element.getAttribute('aria-label') || '',
                    href: element.getAttribute('href') || '',
                    id: element.id || '',
                    className: typeof element.className === 'string' ? element.className : '',
                }))
                .slice(0, 40),
        }));
        throw new Error('The learner cannot find the native Add submission action. Page state: ' +
            JSON.stringify(pageState));
    }
    await addSubmission.click();

    await page.locator('#id_submitbutton').waitFor({state: 'visible', timeout: 15000});
    await fillEditor(
        page,
        'id_onlinetext_editor',
        'Project N learner submission interaction validation.',
    );
    await page.locator('#id_submitbutton').click();
    await page.waitForLoadState('domcontentloaded');

    const body = await page.locator('body').innerText();
    if (!/submitted for grading/i.test(body) ||
            !body.includes('Project N learner submission interaction validation.')) {
        throw new Error(
            'The native assignment submission was not confirmed as submitted. Page excerpt: ' +
            body.replace(/\s+/g, ' ').slice(0, 1800),
        );
    }
    console.log('Native assignment submission completed by the learner.');
}

async function verifyForumReply(page) {
    const forumUrl = new URL('/mod/forum/view.php', baseUrl);
    forumUrl.searchParams.set('id', process.env.LEARNER_FORUM_CM_ID);
    await page.goto(forumUrl.toString(), {waitUntil: 'domcontentloaded'});
    await checkResponsive(page, 'native forum view');

    const discussionLink = page.getByRole('link', {name: /Project N interaction discussion/i});
    if (await discussionLink.count() !== 1) {
        throw new Error('The prepared native discussion is missing from the learner forum.');
    }
    await discussionLink.click();
    await page.waitForURL(url =>
        url.pathname.endsWith('/discuss.php') &&
        url.searchParams.get('d') === String(process.env.LEARNER_FORUM_DISCUSSION_ID),
    {timeout: 15000});
    await checkResponsive(page, 'native forum discussion');

    // Moodle versions render the native reply action as either a link or a
    // button. Keep the interaction semantic and do not bypass the native control.
    const replyLink = page.getByRole('link', {name: /reply/i});
    const replyButton = page.getByRole('button', {name: /reply/i});
    const replyMenuItem = page.getByRole('menuitem', {name: /reply/i});
    // Prefer the actual native post.php action. Some Moodle versions expose
    // an auxiliary "Reply" menu item before the actionable link in the DOM.
    const nativeReplyLink = page.locator('a[href*="post.php"][href*="reply="]');
    let reply;
    let usedNativeReplyLink = false;
    if (await nativeReplyLink.count()) {
        reply = nativeReplyLink.first();
        usedNativeReplyLink = true;
    } else if (await replyLink.count()) {
        reply = replyLink.first();
    } else if (await replyButton.count()) {
        reply = replyButton.first();
    } else if (await replyMenuItem.count()) {
        reply = replyMenuItem.first();
    } else {
        const pageState = await page.evaluate(() => ({
            title: document.title,
            body: (document.body.innerText || '').replace(/\\s+/g, ' ').slice(0, 1800),
            actions: [...document.querySelectorAll('a, button, [role="button"]')]
                .filter(element => {
                    const rect = element.getBoundingClientRect();
                    const style = getComputedStyle(element);
                    return rect.width > 0 && rect.height > 0 &&
                        style.visibility !== 'hidden' && style.display !== 'none';
                })
                .map(element => ({
                    tag: element.tagName.toLowerCase(),
                    role: element.getAttribute('role') || '',
                    text: (element.innerText || '').replace(/\\s+/g, ' ').slice(0, 100),
                    ariaLabel: element.getAttribute('aria-label') || '',
                    href: element.getAttribute('href') || '',
                    id: element.id || '',
                    className: typeof element.className === 'string' ? element.className : '',
                }))
                .slice(0, 50),
        }));
        throw new Error('The learner cannot find the native Reply action in the discussion. Page state: ' +
            JSON.stringify(pageState));
    }
    await reply.click();

    // Moodle may navigate to post.php or expand the reply form in the
    // discussion itself. Both are native behaviours; require the actual
    // reply editor and submit control rather than assuming a full navigation.
    try {
        await page.waitForFunction(() => {
            const path = window.location.pathname;
            const replyPage = path.endsWith('/post.php') &&
                new URLSearchParams(window.location.search).has('reply');
            const editor = document.querySelector('#id_message_editor');
            const submit = document.querySelector('#id_submitbutton');
            const visible = element => {
                if (!element) {
                    return false;
                }
                const rect = element.getBoundingClientRect();
                const style = window.getComputedStyle(element);
                return rect.width > 0 && rect.height > 0 &&
                    style.visibility !== 'hidden' && style.display !== 'none';
            };
            return replyPage || (visible(editor) && visible(submit));
        }, {timeout: 20000});
        if (usedNativeReplyLink && !new URL(page.url()).pathname.endsWith('/post.php')) {
            console.log('Native forum reply form expanded in the discussion without a page navigation.');
        }
    } catch (error) {
        const formState = await page.evaluate(() => ({
            url: location.href,
            title: document.title,
            replyLinks: [...document.querySelectorAll('a[href*="reply="]')].map(link => ({
                href: link.href,
                text: (link.innerText || '').trim(),
                target: link.target,
            })),
            editorPresent: !!document.querySelector('#id_message_editor'),
            submitPresent: !!document.querySelector('#id_submitbutton'),
            forms: [...document.forms].map(form => ({
                id: form.id,
                action: form.action,
                visible: (() => {
                    const rect = form.getBoundingClientRect();
                    const style = getComputedStyle(form);
                    return rect.width > 0 && rect.height > 0 &&
                        style.visibility !== 'hidden' && style.display !== 'none';
                })(),
                fields: [...form.querySelectorAll('input, textarea, button, iframe, [contenteditable="true"]')]
                    .map(field => ({
                        tag: field.tagName.toLowerCase(),
                        id: field.id || '',
                        name: field.name || '',
                        type: field.type || '',
                        text: (field.innerText || field.value || '').trim().slice(0, 100),
                        visible: (() => {
                            const rect = field.getBoundingClientRect();
                            const style = getComputedStyle(field);
                            return rect.width > 0 && rect.height > 0 &&
                                style.visibility !== 'hidden' && style.display !== 'none';
                        })(),
                    })).slice(0, 30),
            })).slice(0, 10),
            editorSurfaces: [...document.querySelectorAll('iframe, textarea, [contenteditable="true"]')]
                .map(field => ({
                    tag: field.tagName.toLowerCase(),
                    id: field.id || '',
                    className: typeof field.className === 'string' ? field.className : '',
                    visible: field.getBoundingClientRect().width > 0 && field.getBoundingClientRect().height > 0,
                })).slice(0, 40),
            submitControls: [...document.querySelectorAll('button, input[type="submit"], [role="button"]')]
                .map(field => ({
                    tag: field.tagName.toLowerCase(),
                    id: field.id || '',
                    text: (field.innerText || field.value || '').trim().slice(0, 100),
                    visible: field.getBoundingClientRect().width > 0 && field.getBoundingClientRect().height > 0,
                })).filter(field => field.visible).slice(0, 40),
            body: (document.body.innerText || '').replace(/\\s+/g, ' ').slice(0, 1600),
        }));
        throw new Error('The native forum reply action did not expose a reply form: ' +
            JSON.stringify(formState) + '. Original error: ' + error.message);
    }

    try {
        await page.locator('#id_submitbutton').waitFor({state: 'visible', timeout: 15000});
    } catch (error) {
        const formState = await page.evaluate(() => ({
            url: location.href,
            title: document.title,
            forms: [...document.forms].map(form => ({
                id: form.id,
                action: form.action,
                fields: [...form.querySelectorAll('input, textarea, button')].map(field => ({
                    id: field.id,
                    name: field.name,
                    type: field.type,
                    value: field.value,
                    text: (field.innerText || '').trim().slice(0, 100),
                    visible: !!(field.offsetWidth || field.offsetHeight || field.getClientRects().length),
                })),
            })),
            editorPresent: !!document.querySelector('#id_message_editor'),
            body: (document.body.innerText || '').replace(/\\s+/g, ' ').slice(0, 1600),
        }));
        throw new Error('The native forum reply form did not expose its submit control: ' +
            JSON.stringify(formState) + '. Original error: ' + error.message);
    }
    await fillEditor(
        page,
        'id_message_editor',
        'Project N learner forum reply interaction validation.',
    );
    await page.locator('#id_submitbutton').click();
    await page.waitForLoadState('domcontentloaded');

    const replyText = page.getByText('Project N learner forum reply interaction validation.', {exact: false});
    if (await replyText.count() !== 1 || !(await replyText.first().isVisible())) {
        const body = await page.locator('body').innerText();
        throw new Error(
            'The native forum reply was not found after posting. Page excerpt: ' +
            body.replace(/\s+/g, ' ').slice(0, 1800),
        );
    }
    console.log('Native forum reply published by the learner.');
}

async function verifyQuizAttempt(page) {
    const url = new URL('/mod/quiz/view.php', baseUrl);
    url.searchParams.set('id', process.env.LEARNER_QUIZ_CM_ID);
    await page.goto(url.toString(), {waitUntil: 'domcontentloaded'});
    await checkResponsive(page, 'native quiz view');

    const attemptButton = page.getByRole('button', {name: /attempt quiz now/i});
    const attemptLink = page.getByRole('link', {name: /attempt quiz now/i});
    if (await attemptButton.count()) {
        await attemptButton.first().click();
    } else if (await attemptLink.count()) {
        await attemptLink.first().click();
    } else {
        throw new Error('The learner cannot find the native Attempt quiz now action.');
    }

    if (new URL(page.url()).pathname.endsWith('/startattempt.php')) {
        const startButton = page.getByRole('button', {name: /start attempt/i});
        const startLink = page.getByRole('link', {name: /start attempt/i});
        if (await startButton.count()) {
            await startButton.first().click();
        } else if (await startLink.count()) {
            await startLink.first().click();
        }
    }
    await page.waitForURL(url => url.pathname.endsWith('/attempt.php'), {timeout: 30000});

    const answers = page.locator('.que.multichoice input[type="radio"]');
    if (await answers.count() < 2) {
        throw new Error('The native quiz attempt did not render the expected multiple-choice answers.');
    }
    await answers.first().check();

    const finishButton = page.getByRole('button', {name: /finish attempt/i});
    const finishLink = page.getByRole('link', {name: /finish attempt/i});
    if (await finishButton.count()) {
        await finishButton.first().click();
    } else if (await finishLink.count()) {
        await finishLink.first().click();
    } else {
        const summaryLink = page.locator('a[href*="/mod/quiz/summary.php"]').first();
        if (!(await summaryLink.count())) {
            throw new Error('The native quiz attempt has no Finish attempt navigation action.');
        }
        await summaryLink.click();
    }

    await page.waitForURL(
        url => url.pathname.endsWith('/summary.php') || url.pathname.endsWith('/review.php'),
        {timeout: 30000},
    );

    if (new URL(page.url()).pathname.endsWith('/summary.php')) {
        page.on('dialog', dialog => dialog.accept());
        const submitButton = page.getByRole('button', {name: /submit all and finish/i});
        const submitLink = page.getByRole('link', {name: /submit all and finish/i});
        if (await submitButton.count()) {
            await submitButton.last().click();
        } else if (await submitLink.count()) {
            await submitLink.last().click();
        } else {
            throw new Error('The quiz summary page has no Submit all and finish action.');
        }

        const confirmation = page.locator('.modal.show').getByRole('button', {
            name: /submit all and finish/i,
        });
        if (await confirmation.count()) {
            await confirmation.last().click();
        }
        await page.waitForURL(url => url.pathname.endsWith('/review.php'), {timeout: 30000});
    }

    const review = await page.locator('body').innerText();
    if (!/finished/i.test(review)) {
        throw new Error(
            'The native quiz attempt did not reach its finished review state. Page excerpt: ' +
            review.replace(/\s+/g, ' ').slice(0, 1800),
        );
    }
    console.log('Native quiz attempt completed and submitted by the learner.');
}

async function main() {
    const browser = await chromium.launch({headless: true});
    try {
        const context = await browser.newContext();
        const page = await context.newPage();
        await login(page);

        await verifyAssignment(page);
        await verifyForumReply(page);
        await verifyQuizAttempt(page);

        console.log('All native learner activity interactions passed.');
    } finally {
        await browser.close();
    }
}

main().catch(error => {
    console.error(error);
    process.exitCode = 1;
});
