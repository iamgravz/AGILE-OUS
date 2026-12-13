// End-to-end tests: a real Chrome, with JavaScript and CSS, clicking and typing through AGILE-OUS the way a person does.
// It builds its own database (tests/e2e/prepare.php), starts the PHP server on a spare port and drives headless Chrome
// over the DevTools protocol. No npm packages: Node 22 or newer and Chrome are enough.
//
// Usage: node tests/e2e/run.mjs            all tests
//        node tests/e2e/run.mjs keyboard   only tests whose name contains "keyboard"
// Chrome is found in the usual places; set CHROME_PATH to use another one.

import { spawn, execFileSync } from 'node:child_process';
import { existsSync, mkdtempSync, rmSync, writeFileSync } from 'node:fs';
import { connect, createServer } from 'node:net';
import { tmpdir } from 'node:os';
import { dirname, join, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';

const root = resolve(dirname(fileURLToPath(import.meta.url)), '..', '..');
const php = process.env.PHP_BINARY || 'php';
const only = process.argv[2]?.toLowerCase() ?? '';
const sleep = (ms) => new Promise((done) => setTimeout(done, ms));

const MEMBER = 'member@agile.test';
const OFFICER = 'head@agile.test';
const PASSWORD = 'Password123!';
const EVENT = 'git-github-workshop';

/* ---------- Setup: database, PHP server, Chrome ---------- */

function freePort() {
    return new Promise((done, fail) => {
        const server = createServer();
        server.once('error', fail);
        server.listen(0, '127.0.0.1', () => {
            const { port } = server.address();
            server.close(() => done(port));
        });
    });
}

function findChrome() {
    const places = [
        process.env.CHROME_PATH,
        'C:/Program Files/Google/Chrome/Application/chrome.exe',
        'C:/Program Files (x86)/Google/Chrome/Application/chrome.exe',
        '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome',
        '/usr/bin/google-chrome',
        '/usr/bin/google-chrome-stable',
        '/usr/bin/chromium',
        '/usr/bin/chromium-browser',
    ];
    const found = places.find((place) => place && existsSync(place));

    if (!found) {
        throw new Error('Chrome was not found. Set CHROME_PATH to the Chrome or Chromium program.');
    }

    return found;
}

async function waitFor(check, what, ms = 15000) {
    const until = Date.now() + ms;

    while (Date.now() < until) {
        try {
            const value = await check();

            if (value) {
                return value;
            }
        } catch {
            // Not ready yet.
        }
        await sleep(150);
    }

    throw new Error(`Timed out waiting for ${what}.`);
}

/* ---------- A small DevTools protocol client ---------- */

class Browser {
    constructor(socket) {
        this.socket = socket;
        this.nextId = 0;
        this.waiting = new Map();
        this.listeners = new Set();
        socket.addEventListener('message', (event) => {
            const message = JSON.parse(event.data);

            if (message.id && this.waiting.has(message.id)) {
                const { done, fail } = this.waiting.get(message.id);
                this.waiting.delete(message.id);
                message.error ? fail(new Error(message.error.message)) : done(message.result);
            } else if (message.method) {
                this.listeners.forEach((listener) => listener(message));
            }
        });
    }

    static async connect(url) {
        const socket = new WebSocket(url);
        await new Promise((done, fail) => {
            socket.addEventListener('open', done, { once: true });
            socket.addEventListener('error', fail, { once: true });
        });

        return new Browser(socket);
    }

    send(method, params = {}, sessionId) {
        const id = ++this.nextId;
        this.socket.send(JSON.stringify({ id, method, params, ...(sessionId ? { sessionId } : {}) }));

        return new Promise((done, fail) => this.waiting.set(id, { done, fail }));
    }

    /** A new, empty browser profile: its own cookies, as if a different person opened the site. */
    async newPage({ width = 1366, height = 900, javascript = true } = {}) {
        const { browserContextId } = await this.send('Target.createBrowserContext');
        const { targetId } = await this.send('Target.createTarget', { url: 'about:blank', browserContextId });
        const { sessionId } = await this.send('Target.attachToTarget', { targetId, flatten: true });
        const page = new Page(this, sessionId, async () => {
            await this.send('Target.closeTarget', { targetId });
            await this.send('Target.disposeBrowserContext', { browserContextId });
        });
        await page.start(width, height, javascript);
        this.lastPage = page;

        return page;
    }
}

class Page {
    constructor(browser, sessionId, close) {
        this.browser = browser;
        this.sessionId = sessionId;
        this.close = close;
        this.problems = [];       // script errors and blocked content
        this.dialogs = [];        // alert(), confirm() and prompt() calls
        this.status = 0;          // HTTP status of the last page
        this.headers = {};        // its response headers
        this.loads = 0;
        browser.listeners.add((message) => message.sessionId === sessionId && this.handle(message));
    }

    send(method, params) {
        return this.browser.send(method, params, this.sessionId);
    }

    handle({ method, params }) {
        if (method === 'Page.loadEventFired') {
            this.loads++;
        } else if (method === 'Network.responseReceived' && params.type === 'Document') {
            this.status = params.response.status;
            this.headers = Object.fromEntries(Object.entries(params.response.headers).map(([name, value]) => [name.toLowerCase(), value]));
        } else if (method === 'Runtime.exceptionThrown') {
            this.problems.push(`Script error: ${params.exceptionDetails.exception?.description ?? params.exceptionDetails.text}`);
        } else if (method === 'Log.entryAdded' && params.entry.level === 'error') {
            // An error page's own status (403, 404, 419) is reported here too; the tests check those through status.
            if (!/the server responded with a status of (403|404|419)/.test(params.entry.text)) {
                this.problems.push(`${params.entry.source}: ${params.entry.text}${params.entry.url ? ` (${params.entry.url})` : ''}`);
            }
        } else if (method === 'Page.javascriptDialogOpening') {
            this.dialogs.push(params.message);
            this.send('Page.handleJavaScriptDialog', { accept: false });
        }
    }

    async start(width, height, javascript) {
        await Promise.all([this.send('Page.enable'), this.send('Runtime.enable'), this.send('Log.enable'), this.send('Network.enable')]);
        await this.send('Emulation.setDeviceMetricsOverride', { width, height, deviceScaleFactor: 1, mobile: width < 600 });

        if (!javascript) {
            await this.send('Emulation.setScriptExecutionDisabled', { value: true });
        }
    }

    async waitForLoad(before, ms = 20000) {
        await waitFor(() => this.loads > before, 'the page to load', ms);
        await sleep(120);
    }

    async goto(path) {
        const before = this.loads;
        await this.send('Page.navigate', { url: base + path });
        await this.waitForLoad(before);
    }

    async eval(expression) {
        const { result, exceptionDetails } = await this.send('Runtime.evaluate', { expression, returnByValue: true, awaitPromise: true });

        if (exceptionDetails) {
            throw new Error(`In the page: ${exceptionDetails.exception?.description ?? exceptionDetails.text}`);
        }

        return result.value;
    }

    path() {
        return this.eval('location.pathname + location.search + location.hash');
    }

    text(selector = 'body') {
        return this.eval(`document.querySelector(${JSON.stringify(selector)})?.innerText ?? ''`);
    }

    async has(selector) {
        return this.eval(`!!document.querySelector(${JSON.stringify(selector)})`);
    }

    /** A real mouse click in the middle of the element, as a person would. */
    async click(selector) {
        const box = await this.eval(`(() => {
            const element = document.querySelector(${JSON.stringify(selector)});
            if (!element) return null;
            element.scrollIntoView({ block: 'center' });
            const r = element.getBoundingClientRect();
            return { x: r.x + r.width / 2, y: r.y + r.height / 2, w: r.width, h: r.height };
        })()`);

        if (!box) {
            throw new Error(`Nothing on ${await this.path()} matches ${selector}.`);
        }
        if (box.w === 0 || box.h === 0) {
            throw new Error(`${selector} is on the page but not visible.`);
        }

        for (const type of ['mouseMoved', 'mousePressed', 'mouseReleased']) {
            await this.send('Input.dispatchMouseEvent', { type, x: box.x, y: box.y, button: 'left', clickCount: 1 });
        }
    }

    async clickAndWait(selector) {
        const before = this.loads;
        await this.click(selector);
        await this.waitForLoad(before);
    }

    /** Focuses the field and types into it, one key at a time. */
    async type(selector, text) {
        await this.eval(`(() => { const f = document.querySelector(${JSON.stringify(selector)}); f.focus(); f.select?.(); })()`);

        for (const character of text) {
            await this.send('Input.dispatchKeyEvent', { type: 'keyDown', text: character, key: character });
            await this.send('Input.dispatchKeyEvent', { type: 'keyUp', key: character });
        }
    }

    async press(key, { shift = false } = {}) {
        const keys = { Tab: 9, Enter: 13, Escape: 27, Space: 32 };
        const common = { key: key === 'Space' ? ' ' : key, code: key, windowsVirtualKeyCode: keys[key], modifiers: shift ? 8 : 0 };
        await this.send('Input.dispatchKeyEvent', { type: 'rawKeyDown', ...common });

        if (key === 'Enter' || key === 'Space') {
            await this.send('Input.dispatchKeyEvent', { type: 'char', ...common, text: key === 'Enter' ? '\r' : ' ' });
        }

        await this.send('Input.dispatchKeyEvent', { type: 'keyUp', ...common });
    }

    async screenshot(file) {
        const { data } = await this.send('Page.captureScreenshot', { format: 'png', captureBeyondViewport: false });
        writeFileSync(file, Buffer.from(data, 'base64'));
    }
}

/* ---------- Checks ---------- */

function check(condition, message) {
    if (!condition) {
        throw new Error(message);
    }
}

function helper(...args) {
    return execFileSync(php, ['-d', 'variables_order=EGPCS', join(root, 'tests/e2e/helper.php'), ...args], {
        cwd: root, env: serverEnv, encoding: 'utf8',
    }).trim();
}

async function logIn(page, email, password = PASSWORD) {
    await page.goto('/login');
    await page.type('#email', email);
    await page.type('#password', password);
    await page.clickAndWait('button[type=submit]');

    if ((await page.path()).startsWith('/login/code')) {
        const code = helper('login-code', email);
        check(/^\d{6}$/.test(code), `No sign-in code was emailed to ${email}.`);
        await page.type('#code', code);
        await page.clickAndWait('form[action$="/login/code"] button[type=submit]');
    }

    check((await page.path()).startsWith('/dashboard'), `Expected the dashboard after logging in as ${email}, got ${await page.path()}.`);
}

function noProblems(page, where) {
    check(page.problems.length === 0, `${where}: ${page.problems.join(' | ')}`);
}

/** Landmarks, headings, labels and alt text: the structure a screen reader relies on. */
async function pageStructure(page) {
    return page.eval(`(() => {
        const visible = (el) => el.offsetParent !== null || getComputedStyle(el).position === 'fixed';
        const fields = [...document.querySelectorAll('input, select, textarea')]
            .filter((f) => !['hidden', 'submit', 'button'].includes(f.type) && visible(f));
        return {
            lang: document.documentElement.lang,
            title: document.title,
            h1: document.querySelectorAll('h1').length,
            main: document.querySelectorAll('main').length,
            imagesWithoutAlt: [...document.images].filter((i) => !i.hasAttribute('alt')).map((i) => i.src),
            unlabelled: fields.filter((f) => !(f.labels?.length || f.getAttribute('aria-label') || f.getAttribute('aria-labelledby'))).map((f) => f.name || f.id),
            buttonsWithoutName: [...document.querySelectorAll('button, a[href]')].filter(visible)
                .filter((b) => !(b.textContent.trim() || b.getAttribute('aria-label') || b.getAttribute('title') || b.querySelector('img[alt]:not([alt=""])')))
                .map((b) => b.outerHTML.slice(0, 80)),
        };
    })()`);
}

/* ---------- The tests ---------- */

const PUBLIC_PAGES = ['/', '/about', '/committees', '/events', '/news', '/positions', '/ask-for-help', '/track', '/privacy', '/login'];

const tests = {
    async 'Public pages load with no errors and a structure screen readers can follow'(browser) {
        const page = await browser.newPage();

        for (const path of PUBLIC_PAGES) {
            await page.goto(path);
            check(page.status === 200, `${path} answered ${page.status}.`);
            const s = await pageStructure(page);
            check(s.lang === 'en', `${path}: <html lang> is "${s.lang}".`);
            check(s.title.trim() !== '', `${path}: no <title>.`);
            check(s.h1 === 1, `${path}: ${s.h1} h1 headings instead of 1.`);
            check(s.main === 1, `${path}: ${s.main} <main> landmarks instead of 1.`);
            check(s.imagesWithoutAlt.length === 0, `${path}: images without alt: ${s.imagesWithoutAlt.join(', ')}`);
            check(s.unlabelled.length === 0, `${path}: fields without a label: ${s.unlabelled.join(', ')}`);
            check(s.buttonsWithoutName.length === 0, `${path}: buttons or links with no name: ${s.buttonsWithoutName.join(' ')}`);
            noProblems(page, path);
        }
        await page.close();
    },

    async 'Every page is sent with the security headers'(browser) {
        const page = await browser.newPage();
        await page.goto('/');
        const csp = page.headers['content-security-policy'] ?? '';
        check(csp.includes("default-src 'self'") || csp.includes('script-src'), `Content-Security-Policy is "${csp}".`);
        check(!/script-src[^;]*'unsafe-inline'/.test(csp), 'The CSP allows inline scripts.');
        check(page.headers['x-content-type-options'] === 'nosniff', 'X-Content-Type-Options is missing.');
        check(/frame-ancestors 'none'|frame-ancestors 'self'/.test(csp) || page.headers['x-frame-options'], 'The page can be framed (clickjacking).');
        check((page.headers['referrer-policy'] ?? '') !== '', 'Referrer-Policy is missing.');
        await page.close();
    },

    async 'Keyboard: the first Tab reaches the skip link, and Enter moves to the main content'(browser) {
        const page = await browser.newPage();
        await page.goto('/');
        await page.press('Tab');
        const first = await page.eval('document.activeElement.className + "|" + document.activeElement.innerText');
        check(first.startsWith('skip-link') && first.includes('Skip to main content'), `The first Tab focused "${first}".`);
        const shown = await page.eval('document.activeElement.getBoundingClientRect().height > 0');
        check(shown, 'The skip link is focused but cannot be seen.');
        await page.press('Enter');
        await sleep(200);
        check((await page.path()).endsWith('#main'), 'Enter on the skip link did not move to #main.');
        const inMain = await page.eval('!!document.activeElement.closest("main") || document.activeElement.id === "main"');
        check(inMain, 'After the skip link, focus is not in the main content.');
        await page.close();
    },

    async 'Keyboard: every link and button shows a focus outline'(browser) {
        const page = await browser.newPage();
        await page.goto('/');
        const missing = [];

        for (let i = 0; i < 25; i++) {
            await page.press('Tab');
            const outline = await page.eval(`(() => {
                const el = document.activeElement, s = getComputedStyle(el);
                const visible = (s.outlineStyle !== 'none' && parseFloat(s.outlineWidth) > 0) || s.boxShadow !== 'none';
                return visible ? '' : (el.innerText || el.getAttribute('aria-label') || el.tagName).trim().slice(0, 40);
            })()`);
            if (outline) missing.push(outline);
        }
        check(missing.length === 0, `No visible focus on: ${missing.join(', ')}`);
        await page.close();
    },

    async 'Responsive: no sideways scrolling on a 360 px phone, and the menu button opens the menu'(browser) {
        const page = await browser.newPage({ width: 360, height: 740 });

        for (const path of PUBLIC_PAGES) {
            await page.goto(path);
            const overflow = await page.eval('document.documentElement.scrollWidth - window.innerWidth');
            check(overflow <= 1, `${path} is ${overflow}px wider than the phone screen.`);
        }

        await page.goto('/');
        check(await page.eval('document.querySelector("[data-nav-toggle]").getAttribute("aria-expanded")') === 'false', 'The menu starts open.');
        await page.click('[data-nav-toggle]');
        await sleep(300);
        check(await page.eval('document.querySelector("[data-nav-toggle]").getAttribute("aria-expanded")') === 'true', 'aria-expanded did not change to true.');
        check(await page.eval('document.getElementById("site-nav").getBoundingClientRect().height > 0'), 'The menu did not appear.');
        noProblems(page, 'Phone view');
        await page.close();
    },

    async 'Log in: a wrong password is refused with one message that does not say which part was wrong'(browser) {
        const page = await browser.newPage();
        const attempt = async (email) => {
            await page.goto('/login');
            await page.type('#email', email);
            await page.type('#password', 'not-the-password');
            await page.clickAndWait('button[type=submit]');
            check((await page.path()).startsWith('/login'), 'A wrong password logged in.');
            return page.eval('document.querySelector("[role=alert]")?.innerText.trim() ?? ""');
        };
        const knownAccount = await attempt(MEMBER);
        check(/could not log you in/i.test(knownAccount), `No error message announced with role=alert (got "${knownAccount}").`);
        check(await page.eval('document.querySelector("#email").value') === MEMBER, 'The email was not kept.');
        const noAccount = await attempt('nobody-here@agile.test');
        check(knownAccount === noAccount, 'The message differs for an email with no account, so it reveals who has one.');
        await page.close();
    },

    async 'Log in: an officer enters the emailed 6-digit code, then reaches the dashboard'(browser) {
        const page = await browser.newPage();
        await page.goto('/login');
        await page.type('#email', OFFICER);
        await page.type('#password', PASSWORD);
        await page.clickAndWait('button[type=submit]');
        check((await page.path()).startsWith('/login/code'), `An officer skipped the code step (${await page.path()}).`);
        await page.type('#code', '000000');
        await page.clickAndWait('form[action$="/login/code"] button[type=submit]');
        check((await page.path()).startsWith('/login/code'), 'A wrong code was accepted.');
        await page.type('#code', helper('login-code', OFFICER));
        await page.clickAndWait('form[action$="/login/code"] button[type=submit]');
        check((await page.path()).startsWith('/dashboard'), `The right code did not open the dashboard (${await page.path()}).`);
        noProblems(page, 'Officer dashboard');
        await page.close();
    },

    async 'Member registers for an event, then cancels through the confirm dialog'(browser) {
        const page = await browser.newPage();
        await logIn(page, MEMBER);
        await page.goto(`/posts/${EVENT}`);
        check(helper('registration', MEMBER, EVENT) !== 'registered', 'The member was registered before the test.');
        await page.clickAndWait('form[action*="/register"] button[type=submit]');
        check((await page.text('main')).includes('You are registered'), 'No "You are registered" message after registering.');
        check(helper('registration', MEMBER, EVENT) === 'registered', 'The database has no registration.');

        await page.click('form[action*="/cancel"] button[type=submit]');
        await waitFor(() => page.eval('document.getElementById("confirm-modal")?.open'), 'the confirm dialog');
        check(await page.eval('document.getElementById("confirm-modal").contains(document.activeElement)'), 'Focus did not move into the dialog.');
        check(helper('registration', MEMBER, EVENT) === 'registered', 'Cancelled before the person confirmed.');
        await page.clickAndWait('#confirm-modal [data-modal-confirm]');
        check(/cancelled/i.test(await page.text('main')), 'No message after cancelling.');
        check(helper('registration', MEMBER, EVENT) === 'cancelled', 'The database still shows the registration.');
        noProblems(page, 'Event page');
        await page.close();
    },

    async 'Access control: a member who opens an officer page gets 403, a guest is sent to log in'(browser) {
        const guest = await browser.newPage();
        await guest.goto('/dashboard');
        check((await guest.path()).startsWith('/login'), `A guest saw ${await guest.path()} instead of the login page.`);
        await guest.close();

        const page = await browser.newPage();
        await logIn(page, MEMBER);

        for (const path of ['/applications', '/admin/users', '/welfare', '/reports']) {
            await page.goto(path);
            check(page.status === 403, `${path} answered ${page.status} to a general member.`);
            check((await page.text('main')).includes('Access denied'), `${path} did not say Access denied.`);
        }
        await page.close();
    },

    async 'XSS: script typed into search is shown as text and never runs'(browser) {
        const page = await browser.newPage();
        await logIn(page, OFFICER);
        const payload = '<img src=x onerror=alert(1)><script>alert(2)</script>';
        await page.goto('/search');
        await page.type('#search-page-q', payload);
        await page.press('Enter');
        await page.waitForLoad(page.loads - 1).catch(() => {});
        await waitFor(async () => (await page.path()).includes('q='), 'the search results');
        check(page.dialogs.length === 0, `The payload ran: alert("${page.dialogs.join('", "')}").`);
        check(!(await page.has('img[src="x"]')), 'The <img> from the payload became part of the page.');
        check(await page.eval('document.querySelector("#search-page-q").value') === payload, 'The search box does not show what was typed.');
        await page.close();
    },

    async 'CSP: an injected inline script is blocked by the browser'(browser) {
        const page = await browser.newPage();
        await page.goto('/');
        const ran = await page.eval(`(() => {
            const s = document.createElement('script');
            s.textContent = 'window.__injected = true';
            document.head.appendChild(s);
            return window.__injected === true;
        })()`);
        check(!ran, 'An inline script injected into the page ran.');
        check(page.problems.some((p) => /Content Security Policy/i.test(p)), 'The browser did not report a CSP violation.');
        await page.close();
    },

    async 'CSRF: a form sent without its token is refused with 419'(browser) {
        const page = await browser.newPage();
        await logIn(page, MEMBER);
        await page.goto(`/posts/${EVENT}`);
        await page.eval('document.querySelector(\'form[action*="/register"] input[name=_token]\').remove()');
        await page.clickAndWait('form[action*="/register"] button[type=submit]');
        check(page.status === 419, `Without the token the server answered ${page.status}.`);
        check((await page.text('main')).includes('Page expired'), 'The 419 page was not shown.');
        check(helper('registration', MEMBER, EVENT) !== 'registered', 'The registration went through without a token.');
        await page.close();
    },

    async 'Log out: the session ends, and Back cannot reopen the dashboard'(browser) {
        const page = await browser.newPage();
        await logIn(page, MEMBER);
        await page.click('.user-menu__button');
        await sleep(200);
        await page.clickAndWait('form[action="/logout"] button[type=submit]');
        await page.goto('/dashboard');
        check((await page.path()).startsWith('/login'), `After logging out, /dashboard showed ${await page.path()}.`);
        await page.close();
    },

    async 'Without JavaScript: the site still works, and a member can log in'(browser) {
        const page = await browser.newPage({ javascript: false });
        await page.goto('/');
        check(page.status === 200 && (await page.text('main')).length > 200, 'The home page is empty without JavaScript.');
        await logIn(page, MEMBER);
        await page.goto(`/posts/${EVENT}`);
        check(await page.has('form[action*="/register"] button[type=submit]'), 'The Register button needs JavaScript.');
        await page.close();
    },
};

/* ---------- Run ---------- */

let base = '';
let serverEnv = {};

async function main() {
    const port = await freePort();
    process.stdout.write('Building the end-to-end test database... ');
    const settings = JSON.parse(execFileSync(php, [join(root, 'tests/e2e/prepare.php'), String(port)], { cwd: root, encoding: 'utf8' }));
    console.log('done.');
    serverEnv = { ...process.env, ...settings };
    base = `http://127.0.0.1:${port}`;

    const server = spawn(php, ['-d', 'variables_order=EGPCS', '-d', 'opcache.jit=disable', '-S', `127.0.0.1:${port}`, '-t', 'public'], {
        cwd: root, env: serverEnv, stdio: 'ignore',
    });
    const profile = mkdtempSync(join(tmpdir(), 'agile-e2e-chrome-'));
    const debugPort = await freePort();
    const chrome = spawn(findChrome(), [
        // CI machines block the sandbox Chrome normally runs in; on a person's own computer it stays on.
        ...(process.env.CI ? ['--no-sandbox'] : []),
        '--headless=new', '--disable-gpu', '--no-first-run', '--no-default-browser-check', '--hide-scrollbars',
        `--remote-debugging-port=${debugPort}`, `--user-data-dir=${profile}`, 'about:blank',
    ], { stdio: 'ignore' });

    const results = [];
    let browser;

    try {
        // A plain connection check: Node's fetch and PHP's built-in server do not always agree on when a reply ends.
        await waitFor(() => new Promise((done) => {
            const socket = connect(port, '127.0.0.1', () => { socket.end(); done(true); });
            socket.on('error', () => done(false));
        }), 'the PHP server');
        const { webSocketDebuggerUrl } = await waitFor(() => fetch(`http://127.0.0.1:${debugPort}/json/version`).then((r) => r.json()), 'Chrome');
        browser = await Browser.connect(webSocketDebuggerUrl);
        const chosen = Object.entries(tests).filter(([name]) => name.toLowerCase().includes(only));
        console.log(`Running ${chosen.length} end-to-end tests in headless Chrome against ${base}\n`);

        for (const [name, test] of chosen) {
            const started = Date.now();

            try {
                await test(browser);
                results.push({ name, ok: true });
                console.log(`  PASS  ${name}  (${((Date.now() - started) / 1000).toFixed(1)} s)`);
            } catch (error) {
                results.push({ name, ok: false });
                console.log(`  FAIL  ${name}\n        ${error.message}`);

                // What the page looked like when the test failed, kept after the run.
                try {
                    const file = join(tmpdir(), `agile-e2e-fail-${results.length}.png`);
                    await browser.lastPage.screenshot(file);
                    console.log(`        Screenshot: ${file}`);
                } catch {
                    // The page had already closed.
                }
            }
        }
    } finally {
        chrome.kill();
        server.kill();
        await sleep(300);
        rmSync(profile, { recursive: true, force: true, maxRetries: 5 });

        if (settings.STORAGE_DIR?.includes('agile_e2e_storage_')) {
            rmSync(settings.STORAGE_DIR, { recursive: true, force: true, maxRetries: 5 });
        }
    }

    const failed = results.filter((result) => !result.ok).length;
    console.log(`\n${results.length - failed} passed, ${failed} failed.`);
    process.exitCode = failed === 0 && results.length > 0 ? 0 : 1;
}

main().catch((error) => {
    console.error(`\n${error.stack || error.message}`);
    process.exitCode = 1;
});
