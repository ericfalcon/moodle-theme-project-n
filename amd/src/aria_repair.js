// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * Repairs of the ARIA attributes that Moodle and IOMAD write wrongly on some pages (WCAG 4.1.2), in the page only:
 * aria-hidden="1" becomes "true"; the lists of aria-controls keep the elements that exist (the links to hide the
 * columns of a table name a cell of every row, rows included that the page does not show); the fields of IOMAD
 * known to have an empty label get their name; the two menus of Moodle (the site, the page) get a name each, which
 * tells them apart (RGAA 12.6).
 *
 * The hidden choice « Clear my choice » of the questions with one answer is inert while it is hidden (WCAG 2.1.2,
 * 2.4.3): its button is checked before any answer, so the key Tab stopped on the first answer of the question.
 *
 * The list of the items chosen in an autocomplete field (tags, groups…) is a listbox; empty, it only held the text
 * « No selection », which is not an option (WCAG 1.3.1, 4.1.2). The text stays on the screen; the empty list tells
 * the screen readers that nothing is chosen.
 *
 * The handle that resizes the editor TinyMCE, moved with the arrow keys, has a name but no role in the version of
 * Moodle 5.0 (TinyMCE 7.7): it gets the role separator and its value, the height of the editor, as the later
 * versions of TinyMCE give it (WCAG 4.1.2).
 *
 * @module     theme_projectn/aria_repair
 * @copyright  2026 Project N contributors
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Whether a field has a name for the screen readers.
 *
 * @param {HTMLElement} field The field.
 * @return {boolean}
 */
const named = (field) => field.getAttribute('aria-label')?.trim() || field.getAttribute('aria-labelledby')
    || [...(field.labels || [])].some((label) => label.textContent.trim());

/**
 * Repairs the attributes in a part of the page.
 *
 * @param {ParentNode} root The part of the page.
 * @param {Object<string, string>} names Names of the fields of IOMAD with an empty label, by their name.
 */
const repair = (root, names) => {
    root.querySelectorAll('[aria-hidden="1"]').forEach((element) => element.setAttribute('aria-hidden', 'true'));
    root.querySelectorAll('[aria-controls*=" "]').forEach((element) => {
        const ids = element.getAttribute('aria-controls').split(/\s+/).filter((id) => id && document.getElementById(id));
        if (ids.length) {
            element.setAttribute('aria-controls', ids.join(' '));
        } else {
            element.removeAttribute('aria-controls');
        }
    });
    Object.entries(names).forEach(([name, label]) => {
        root.querySelectorAll(`select[name="${name}"], input[name="${name}"]`).forEach((field) => {
            if (!named(field)) {
                field.setAttribute('aria-label', label);
            }
        });
    });
};

/**
 * Names the menus of Moodle that have none: the menu of the site and the menu of the page are both navigations.
 *
 * @param {{site: string, page: string}} menus Names of the menus.
 */
const nameMenus = (menus) => {
    document.querySelectorAll('nav.moremenu:not([aria-label]):not([aria-labelledby])').forEach((nav) => {
        const name = nav.closest('.primary-navigation') ? menus.site : menus.page;
        if (name) {
            nav.setAttribute('aria-label', name);
        }
    });
};

/**
 * Keeps the hidden choice « Clear my choice » of the questions out of the keyboard while it is hidden.
 */
const clearChoices = () => {
    const containers = document.querySelectorAll('.qtype_multichoice_clearchoice');
    if (!containers.length) {
        return;
    }
    const sync = (container) => {
        container.inert = container.getAttribute('aria-hidden') === 'true';
    };
    const observer = new MutationObserver((mutations) => mutations.forEach((mutation) => sync(mutation.target)));
    containers.forEach((container) => {
        sync(container);
        observer.observe(container, {attributes: true, attributeFilter: ['aria-hidden']});
    });
};

/**
 * Hides the text « No selection » of the empty lists of the autocomplete fields from the screen readers.
 */
const emptySelections = () => document.querySelectorAll(
    '.form-autocomplete-selection[role="listbox"] > :not([role]):not([aria-hidden])'
).forEach((element) => element.setAttribute('aria-hidden', 'true'));

/**
 * Gives the handles that resize the editors their role and their value, the height of the editor.
 */
const resizeHandles = () => document.querySelectorAll('.tox-statusbar__resize-handle:not([role])').forEach((handle) => {
    const value = () => {
        const editor = handle.closest('.tox-tinymce');
        if (editor) {
            handle.setAttribute('aria-valuenow', String(Math.round(editor.offsetHeight)));
        }
    };
    handle.setAttribute('role', 'separator');
    value();
    handle.addEventListener('keyup', value);
    handle.addEventListener('pointerup', value);
});

/**
 * Includes the visible user identity in the accessible name of Moodle's user-menu trigger.
 *
 * Moodle supplies a generic aria-label while the visible trigger may show the user's initials or name.
 * The accessible name must retain that visible text (WCAG 2.5.3).
 */
const repairUserMenuName = () => {
    const toggle = document.querySelector('#user-menu-toggle');
    const visibleText = [
        toggle?.querySelector('.userbutton')?.innerText,
        toggle?.querySelector('.userfirstname')?.innerText,
    ].filter(Boolean).join(' ').replace(/\s+/g, ' ').trim();
    if (!toggle || !visibleText) {
        return;
    }

    const currentName = toggle.getAttribute('aria-label') || '';
    if (!currentName.toLocaleLowerCase().includes(visibleText.toLocaleLowerCase())) {
        toggle.setAttribute('aria-label', (visibleText + ' ' + currentName).trim());
    }
};

/**
 * Explains that Moodle's native filters update their lists or the page immediately.
 * Adapted from Épure's contextChanges repair.
 *
 * @param {string} list Note for filters that update a list.
 * @param {string} page Note for filters that update the page.
 */
const contextChanges = (list, page) => {
    // Keep the visually hidden descriptions inside the main landmark. Otherwise axe-core
    // correctly reports the explanatory text as content outside any landmark.
    const landmark = document.querySelector('main, [role="main"]');
    if (!landmark) {
        return;
    }
    const note = (id, text) => {
        if (!text || document.getElementById(id)) {
            return;
        }
        const element = document.createElement('span');
        element.id = id;
        element.className = 'sr-only visually-hidden';
        element.textContent = text;
        landmark.append(element);
    };
    note('projectn-note-updates', list);
    note('projectn-note-changes', page);
    const describe = (selector, id) => document.querySelectorAll(selector).forEach((control) => {
        const ids = (control.getAttribute('aria-describedby') || '').split(/\s+/).filter(Boolean);
        if (document.getElementById(id) && !ids.includes(id)) {
            control.setAttribute('aria-describedby', [...ids, id].join(' '));
        }
    });
    // Moodle 5.3 mounts Timeline as a React region; unlike the legacy block
    // wrapper, its controls must be selected from [data-region="timeline"].
    // Keep the legacy selector for Moodle/Iomad releases using the Mustache block.
    describe('.block_myoverview [data-region="filter"] .dropdown-toggle, '
        + '#groupingdropdown, #sortingdropdown, #displaydropdown, '
        + '.block_timeline .dropdown-toggle, [data-region="timeline"] .dropdown-toggle, select.cal_courses_flt', 'projectn-note-updates');
    // Moodle 5.3 places `urlselect` on the select itself; older releases may use a wrapper.
    describe('.singleselect select, select.singleselect, .urlselect select, select.urlselect', 'projectn-note-changes');
};

/**
 * Announces the native empty state when Moodle's course overview is filtered to no results.
 *
 * This is deliberately separate from Boost's global toast region: it reports a change
 * inside block_myoverview and never creates or replaces the block's visible empty state.
 *
 * @return {Function} Watch for course-view regions mounted after initialisation.
 */
const statusMessages = () => {
    const watched = new WeakSet();
    const announce = (text) => {
        const message = (text || '').replace(/\s+/g, ' ').trim();
        const landmark = document.querySelector('main, [role="main"]');
        if (!message || !landmark) {
            return;
        }
        let region = document.getElementById('projectn-course-filter-status');
        if (!region) {
            region = document.createElement('div');
            region.id = 'projectn-course-filter-status';
            region.className = 'sr-only visually-hidden';
            region.setAttribute('role', 'status');
            region.setAttribute('aria-live', 'polite');
            region.setAttribute('aria-atomic', 'true');
            landmark.append(region);
        }
        region.textContent = '';
        window.setTimeout(() => {
            if (region.isConnected) {
                region.textContent = message;
            }
        }, 150);
    };
    const watch = (view) => {
        if (watched.has(view)) {
            return;
        }
        watched.add(view);
        new MutationObserver(() => {
            const empty = view.querySelector(
                '.text-center, [data-region="empty-message"], .empty-placeholder'
            );
            const courses = view.querySelector(
                '[data-region="course-content"], .course-listitem, .course-card'
            );
            if (empty && !courses) {
                announce(empty.textContent);
            }
        }).observe(view, {childList: true, characterData: true, subtree: true});
    };
    const run = () => document.querySelectorAll(
        '.block_myoverview [data-region="courses-view"]'
    ).forEach(watch);
    run();
    return run;
};

/**
 * Gives native Bootstrap tab lists their required presentation wrappers.
 * This also covers Iomad company-administration tabs on the dashboard.
 */
const repairTabLists = () => {
    document.querySelectorAll('.nav-tabs[role="tablist"] > li.nav-item').forEach((item) => {
        if (item.querySelector('[role="tab"]')) {
            item.setAttribute('role', 'presentation');
        }
    });
};

/**
 * Includes visible filter labels in the accessible names of Moodle Timeline buttons.
 * Moodle 5.3 supplies generic aria-label values that omit the selected visible text.
 */
const repairTimelineButtonNames = () => {
    document.querySelectorAll('[data-region="timeline"] button[aria-label]').forEach((button) => {
        const visibleText = (button.innerText || button.textContent || '').replace(/\s+/g, ' ').trim();
        const accessibleName = button.getAttribute('aria-label') || '';
        if (visibleText && !accessibleName.toLocaleLowerCase().includes(visibleText.toLocaleLowerCase())) {
            button.setAttribute('aria-label', (visibleText + ' ' + accessibleName).trim());
        }
    });
};

/**
 * Includes visible labels in the accessible names of Moodle's native course-overview filters.
 * Moodle 5.3's block_myoverview template supplies generic aria-label values that omit
 * the visible text of the grouping, sorting and display dropdowns (WCAG 2.5.3).
 */
const repairOverviewDropdownNames = () => {
    ['#groupingdropdown', '#sortingdropdown', '#displaydropdown'].forEach((selector) => {
        document.querySelectorAll(selector).forEach((control) => {
            const visibleText = (control.innerText || control.textContent || '').replace(/\s+/g, ' ').trim();
            const accessibleName = control.getAttribute('aria-label') || '';
            if (visibleText && !accessibleName.toLocaleLowerCase().includes(visibleText.toLocaleLowerCase())) {
                control.setAttribute('aria-label', (visibleText + ' ' + accessibleName).trim());
            }
        });
    });
};

/**
 * Repairs known ARIA defects in Moodle's native My courses overview.
 *
 * The page remains core-rendered; these narrowly scoped changes repair its
 * card list, progress names, decorative-image role and filter names.
 *
 * @param {string} progresslabel Accessible fallback name for course progress.
 */
const repairMyCourses = (progresslabel) => {
    if (!document.body.classList.contains('page-mycourses')) {
        return;
    }

    document.querySelectorAll('[data-region="card-deck"][role="list"]').forEach((deck) => {
        const wrappers = [...deck.children];
        if (!wrappers.length) {
            deck.removeAttribute('role');
            return;
        }
        wrappers.forEach((wrapper) => {
            // Moodle/Iomad may insert BR separators between cards. They are not
            // list items and must never receive an ARIA listitem role.
            if (wrapper.tagName === 'BR') {
                wrapper.removeAttribute('role');
                return;
            }
            wrapper.setAttribute('role', 'listitem');
            // The column wrapper is the list item; the nested card is not.
            wrapper.querySelectorAll('.dashboard-card[role="listitem"], .course-card[role="listitem"]')
                .forEach((card) => card.removeAttribute('role'));
        });
    });

    document.querySelectorAll('.dashboard-card .progress-bar[role="progressbar"]').forEach((bar) => {
        const card = bar.closest('.dashboard-card');
        const title = card && [...card.querySelectorAll(
            '.coursename a, .coursename, a[href*="/course/view.php"]'
        )].find((element) => (element.textContent || '').trim());
        if (title) {
            if (!title.id) {
                const nextId = document.querySelectorAll('[id^="projectn-course-progress-label-"]').length + 1;
                title.id = 'projectn-course-progress-label-' + nextId;
            }
            bar.setAttribute('aria-labelledby', title.id);
        } else if (progresslabel) {
            // Iomad 4.5 uses a different course-card title structure.
            bar.setAttribute('aria-label', progresslabel);
        }
    });

    document.querySelectorAll('img[role="presentation"][alt]:not([alt=""])').forEach((image) => {
        image.removeAttribute('role');
    });


};

/**
 * Adds a title to fields whose only label is visually hidden, or whose name is
 * supplied through ARIA. This preserves the accessible name and provides a
 * visible tooltip without replacing a visible label.
 */
const fieldTitles = () => document.querySelectorAll(
    'input:not([type="hidden"]):not([type="submit"]):not([type="button"]):not([type="image"]):not([title]), '
        + 'select:not([title]), textarea:not([title])'
).forEach((field) => {
    const labels = [...(field.labels || [])];
    let name = '';
    if (labels.length && labels.every((label) => label.matches('.sr-only, .visually-hidden, .accesshide'))) {
        name = labels.map((label) => label.textContent.trim()).join(' ');
    } else if (!labels.length) {
        name = field.getAttribute('aria-label')?.trim() || '';
        const ids = field.getAttribute('aria-labelledby');
        if (!name && ids) {
            name = ids.split(/\s+/).map((id) => document.getElementById(id)?.textContent.trim() || '').join(' ').trim();
        }
    }
    if (name) {
        field.setAttribute('title', name.replace(/\s+/g, ' '));
    }
});

/** Adds standard autocomplete purposes to known personal-data fields only. */
const purposes = () => {
    const values = {
        firstname: 'given-name', lastname: 'family-name', middlename: 'additional-name',
        email: 'email', city: 'address-level2', country: 'country-name',
        phone1: 'tel', phone2: 'tel', address: 'street-address',
        institution: 'organization', url: 'url',
    };
    document.querySelectorAll('form.mform input:not([autocomplete]), form.mform select:not([autocomplete])')
        .forEach((field) => {
            const purpose = values[field.name];
            if (purpose && field.type !== 'password') {
                field.setAttribute('autocomplete', purpose);
            }
        });
};

/** Avoids announcing a user's name twice when the picture and adjacent text share it. */
const userPictures = () => document.querySelectorAll('img.userpicture[alt]:not([alt=""])').forEach((picture) => {
    const holder = picture.closest('a, td, th, li') || picture.parentElement;
    const alt = picture.alt.trim().toLocaleLowerCase();
    if (holder && alt && (holder.innerText || holder.textContent || '').toLocaleLowerCase().includes(alt)) {
        picture.alt = '';
    }
});

/** Exposes the current sort direction when Moodle marks it with a sort icon. */
const sortedColumns = () => document.querySelectorAll('th:not([aria-sort])').forEach((header) => {
    if (!header.querySelector('a[data-sortable], a[href*="tsort="], a[href*="sort="]')) {
        return;
    }
    const icon = header.querySelector('.icon[class*="fa-arrow-"], .icon[class*="fa-sort-"], i[class*="fa-sort-"]');
    if (!icon) {
        return;
    }
    const down = /(arrow-down|sort-desc|sort-down|amount-desc)/.test(icon.className);
    const up = /(arrow-up|sort-asc|sort-up|amount-asc)/.test(icon.className);
    if (down || up) {
        header.setAttribute('aria-sort', down ? 'descending' : 'ascending');
    }
});

/** Synchronises the initial expanded state of Bootstrap dropdown and collapse controls. */
const toggles = () => document.querySelectorAll(
    '[data-toggle="dropdown"]:not([aria-expanded]), [data-bs-toggle="dropdown"]:not([aria-expanded]), '
        + '[data-toggle="collapse"]:not([aria-expanded]), [data-bs-toggle="collapse"]:not([aria-expanded])'
).forEach((toggle) => {
    const type = toggle.dataset.toggle || toggle.dataset.bsToggle || '';
    let open = false;
    if (type === 'dropdown') {
        open = toggle.classList.contains('show') || !!toggle.closest('.dropdown')?.classList.contains('show');
    } else {
        const target = toggle.dataset.target || toggle.dataset.bsTarget || toggle.getAttribute('href') || '';
        try {
            const part = (target.startsWith('#') || target.startsWith('.')) ? document.querySelector(target) : null;
            open = !!part?.classList.contains('show');
        } catch (e) {
            open = false;
        }
    }
    toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
});

/** Names embedded H5P frames from the activity heading when the provider omitted a title. */
const h5pFrames = () => document.querySelectorAll(
    'iframe.h5p-player:not([title]), iframe[src*="/h5p/embed.php"]:not([title]), iframe.h5p-iframe:not([title])'
).forEach((frame) => {
    const heading = document.querySelector('#region-main h1, .page-header-headings h1, h1');
    const name = heading ? (heading.innerText || heading.textContent || '').replace(/\s+/g, ' ').trim() : '';
    if (name) {
        frame.setAttribute('title', name);
    }
});

/** Names otherwise empty icon-only controls from their own title or a titled child. */
const iconControls = () => document.querySelectorAll('a[href], button, [role="button"]').forEach((control) => {
    if (control.hasAttribute('aria-label') || control.hasAttribute('aria-labelledby')
            || (control.innerText || control.textContent || '').trim()
            || control.querySelector('img[alt]:not([alt=""])')) {
        return;
    }
    const titled = control.title ? control : control.querySelector('[title]');
    const name = titled?.title?.trim();
    if (name) {
        control.setAttribute('aria-label', name);
    }
});

const later = (texts) => {
    const watchCourseStatus = statusMessages();
    const run = () => {
        watchCourseStatus();
        repairUserMenuName();
        repairTabLists();
        repairTimelineButtonNames();
        repairOverviewDropdownNames();
        repairMyCourses(texts.progress);
        contextChanges(texts.updates, texts.changes);
        emptySelections();
        resizeHandles();
        fieldTitles();
        purposes();
        userPictures();
        sortedColumns();
        toggles();
        h5pFrames();
        iconControls();
    };
    run();
    new MutationObserver((mutations) => {
        if (mutations.some((mutation) => mutation.addedNodes.length)) {
            run();
        }
    }).observe(document.body, {childList: true, subtree: true});
};

/**
 * Repairs the page, and again once it is loaded.
 *
 * @param {Object<string, string>} names Names of the fields of IOMAD with an empty label, by their name.
 * @param {{site: string, page: string}} menus Names of the menu of the site and of the menu of the page.
 */
export export const init = (names = {}, menus = {site: '', page: ''}, texts = {}) => {
    repair(document, names);
    nameMenus(menus);
    repairUserMenuName();
    clearChoices();
    later(texts);
    window.addEventListener('load', () => {
        repair(document, names);
        nameMenus(menus);
        repairUserMenuName();
        repairTabLists();
        repairTimelineButtonNames();
        repairOverviewDropdownNames();
        repairMyCourses(texts.progress);
    });
};
