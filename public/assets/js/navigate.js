/*
 * Signed-in pages without full reloads. A link or a search/filter form (GET) inside the dashboard fetches the next page
 * and puts its <main>, breadcrumbs and sidebar state in place; the sidebar, top bar and scroll position of the shell stay.
 * Back and Forward work through the browser history. Saving forms (POST), downloads, other layouts and pages that need
 * their own scripts or styles (charts, the editor) still load in full, so nothing depends on this file: without it, or
 * without JavaScript, every page works as an ordinary page load.
 * For screen readers, focus moves to the new page's heading and its title is announced.
 */
(() => {
    'use strict';

    const shell = document.querySelector('.app-shell');

    if (shell === null || !('fetch' in window) || !('DOMParser' in window) || !window.history.pushState) {
        return;
    }

    const SHARED_SCRIPTS = ['/sidebar-state.js', '/app.js', '/navigate.js'];
    // Files, exports and photos are downloads, not pages: the browser opens them itself.
    const NOT_A_PAGE = /(^\/(files|apply\/files)\/)|(\/(export|photo|pdf)$)|(\/files\/)|(^\/logout$)/;

    const scriptsOf = (doc) => [...doc.querySelectorAll('script[src]')]
        .map((script) => new URL(script.getAttribute('src'), window.location.href).pathname);
    const stylesOf = (doc) => new Set([...doc.querySelectorAll('link[rel="stylesheet"]')]
        .map((link) => new URL(link.getAttribute('href'), window.location.href).href));
    const usesOnlySharedScripts = (doc) => scriptsOf(doc).every((path) => SHARED_SCRIPTS.some((name) => path.endsWith(name)));

    // A page that came with its own scripts (charts, editor) keeps working as it is: links from it load in full.
    if (!usesOnlySharedScripts(document)) {
        return;
    }

    const status = document.createElement('p');
    status.className = 'sr-only';
    status.setAttribute('aria-live', 'polite');
    status.setAttribute('data-navigate-status', '');
    document.body.append(status);

    let latest = 0;

    function isPageUrl(url) {
        return url.origin === window.location.origin && !NOT_A_PAGE.test(url.pathname);
    }

    function fullLoad(url) {
        window.location.assign(url);
    }

    function updateSidebar(doc) {
        document.querySelectorAll('.sidebar .sidebar__link').forEach((link) => {
            const twin = doc.querySelector(`.sidebar .sidebar__link[href="${CSS.escape(link.getAttribute('href'))}"]`);

            if (twin === null) {
                return;
            }

            link.innerHTML = twin.innerHTML;

            if (twin.hasAttribute('aria-current')) {
                link.setAttribute('aria-current', 'page');
            } else {
                link.removeAttribute('aria-current');
            }
        });
    }

    function closePhoneSidebar() {
        const backdrop = document.querySelector('[data-sidebar-backdrop]');

        if (backdrop !== null && !backdrop.hidden) {
            backdrop.click();
        }
    }

    function focusNewPage(main, hash) {
        const target = hash !== '' ? document.getElementById(decodeURIComponent(hash.slice(1))) : null;

        if (target !== null) {
            target.scrollIntoView();
        } else {
            window.scrollTo(0, 0);
        }

        const mistake = main.querySelector('form [aria-invalid="true"]');
        const heading = main.querySelector('h1');
        const focusTarget = mistake || heading || main;

        if (focusTarget === heading && !heading.hasAttribute('tabindex')) {
            heading.setAttribute('tabindex', '-1');
        }
        focusTarget.focus({ preventScroll: true });
    }

    async function visit(href, addToHistory) {
        const url = new URL(href, window.location.href);
        const ticket = ++latest;
        const oldMain = document.getElementById('main');

        oldMain.setAttribute('aria-busy', 'true');
        document.documentElement.classList.add('is-navigating');

        try {
            const response = await fetch(url.href, { credentials: 'same-origin', headers: { Accept: 'text/html' } });
            const type = response.headers.get('content-type') || '';

            if (ticket !== latest) {
                return;
            }

            if (!type.includes('text/html')) {
                fullLoad(url.href);

                return;
            }

            const doc = new DOMParser().parseFromString(await response.text(), 'text/html');
            const newMain = doc.getElementById('main');
            const currentStyles = stylesOf(document);
            const sameLook = [...stylesOf(doc)].every((href) => currentStyles.has(href));
            const finalUrl = new URL(response.url || url.href);

            if (ticket !== latest) {
                return;
            }

            // Another layout (the login page after a timeout), a page with its own scripts or styles: load it in full.
            if (doc.querySelector('.app-shell') === null || newMain === null || !usesOnlySharedScripts(doc) || !sameLook) {
                fullLoad(finalUrl.href + url.hash);

                return;
            }

            const main = document.importNode(newMain, true);
            oldMain.replaceWith(main);

            const path = document.querySelector('.topbar__path');
            const newPath = doc.querySelector('.topbar__path');

            if (path !== null && newPath !== null) {
                path.innerHTML = newPath.innerHTML;
            }

            const token = doc.querySelector('meta[name="csrf-token"]')?.content;

            if (token) {
                document.querySelector('meta[name="csrf-token"]')?.setAttribute('content', token);
            }

            const search = document.getElementById('topbar-search');
            const newSearch = doc.getElementById('topbar-search');

            if (search !== null && newSearch !== null && document.activeElement !== search) {
                search.value = newSearch.value;
            }

            updateSidebar(doc);
            document.title = doc.title;

            if (addToHistory) {
                window.history.pushState({ agileNavigate: true }, '', finalUrl.pathname + finalUrl.search + url.hash);
            }

            window.AGILE?.initContent?.();
            closePhoneSidebar();
            focusNewPage(main, url.hash);
            status.textContent = doc.title;
            document.dispatchEvent(new CustomEvent('agile:navigated'));
        } catch {
            if (ticket === latest) {
                fullLoad(url.href);
            }
        } finally {
            if (ticket === latest) {
                document.getElementById('main')?.removeAttribute('aria-busy');
                document.documentElement.classList.remove('is-navigating');
            }
        }
    }

    window.history.replaceState({ agileNavigate: true }, '', window.location.href);

    document.addEventListener('click', (event) => {
        if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
            return;
        }

        const link = event.target.closest('a[href]');

        if (link === null || !shell.contains(link) || link.hasAttribute('download') || 'noNavigate' in link.dataset
            || (link.target !== '' && link.target !== '_self')) {
            return;
        }

        const url = new URL(link.href, window.location.href);
        const samePage = url.pathname === window.location.pathname && url.search === window.location.search;

        if (!isPageUrl(url) || (samePage && url.hash !== '')) {
            return;
        }

        event.preventDefault();
        visit(url.href, !samePage);
    });

    document.addEventListener('submit', (event) => {
        const form = event.target;
        const method = (event.submitter?.getAttribute('formmethod') || form.getAttribute('method') || 'get').toLowerCase();

        if (event.defaultPrevented || method !== 'get' || !shell.contains(form) || 'noNavigate' in form.dataset
            || (form.target !== '' && form.target !== '_self')) {
            return;
        }

        const url = new URL(event.submitter?.getAttribute('formaction') || form.getAttribute('action') || window.location.href, window.location.href);

        if (!isPageUrl(url)) {
            return;
        }

        const query = new URLSearchParams();

        new FormData(form, event.submitter).forEach((value, name) => {
            if (typeof value === 'string') {
                query.append(name, value);
            }
        });
        url.search = query.toString();

        event.preventDefault();
        visit(url.href, true);
    });

    window.addEventListener('popstate', (event) => {
        if (event.state?.agileNavigate) {
            visit(window.location.href, false);
        }
    });
})();
