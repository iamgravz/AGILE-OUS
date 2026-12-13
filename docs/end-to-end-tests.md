# End-to-end tests

The PHPUnit suite tests the code and sends real HTTP requests, but it never runs the browser side: JavaScript, CSS, the keyboard, screen widths and what the browser itself enforces, such as the Content Security Policy. The end-to-end tests do. A real Chrome, in headless mode, clicks and types through AGILE-OUS the way a person does.

## Running them

```
composer e2e
```

Or `node tests/e2e/run.mjs`. To run only some tests, add part of their name: `node tests/e2e/run.mjs csrf`.

You need Node 22 or newer and Chrome or Chromium. Chrome is looked for in the usual places on Windows, macOS and Linux; set `CHROME_PATH` to use another. No npm packages are installed: the runner speaks Chrome's DevTools protocol directly.

They also run on every push in GitHub Actions, after PHPUnit. A push to main is deployed only if they pass.

## What happens in a run

1. `tests/e2e/prepare.php` rebuilds a separate database, `agile_ams_e2e_test`, with `database/setup.php --fresh` and the test people in `tests/Fixtures/`. It also opens registration for one event. It refuses to rebuild the database named in `.env`.
2. The runner starts PHP's built-in server on a spare port. The server uses that database, a temporary storage folder, a test encryption key and `MAIL_DRIVER=log`, so no email is sent.
3. Each test opens a new, empty browser profile, with its own cookies, as a different person would.
4. `tests/e2e/helper.php` reads what a person would see outside the browser. It reads the sign-in code from the queued email and the registration row in the database. It works only on the `_e2e_test` database.
5. When a test fails, a screenshot of the page is saved and its path is printed. Afterwards the server, Chrome, the browser profile and the storage folder are removed.

A run takes about 30 seconds.

## The tests

| Test | What it proves |
|---|---|
| Public pages load with no errors and a structure screen readers can follow | Ten public pages answer 200 and each has `lang="en"`, a title, exactly one `h1` and one `main`. Every image has alt text, every field has a label, and every link and button has a name. There are no script errors and nothing is blocked by the CSP. |
| Every page is sent with the security headers | The CSP has no inline scripts, framing is blocked, and `nosniff` and a Referrer-Policy are set. |
| Keyboard: skip link | The first Tab reaches a visible "Skip to main content", and Enter moves focus into `main`. |
| Keyboard: focus outline | The first 25 Tab stops on the home page all show a visible focus outline. |
| Responsive: 360 px phone | No public page scrolls sideways at 360 px. The menu button opens the menu and sets `aria-expanded="true"`. |
| Log in: wrong password | The person is refused with one message announced by `role="alert"`. The email they typed is kept. The message is the same whether or not the email has an account. |
| Log in: officer with the emailed code | An officer must enter the 6-digit code. A wrong code is refused, and the right one opens the dashboard. |
| Member registers for an event, then cancels | Register shows "You are registered", and the row is in the database. Cancel opens the confirm dialog with focus inside it, and nothing changes until the person confirms. |
| Access control | A guest who opens `/dashboard` is sent to log in. A general member gets 403 Access denied on four officer pages. |
| XSS in search | `<img onerror>` and `<script>` typed into search are shown as text: no alert runs, and no image is added to the page. |
| CSP blocks an injected script | A `<script>` added to the page does not run, and Chrome reports the CSP violation. |
| CSRF | A form sent without its token gets the 419 Page expired page, and nothing is saved. |
| Log out | After logging out, `/dashboard` goes back to the login page. |
| Without JavaScript | The home page, logging in and the Register button all work with JavaScript turned off. |

## Not covered here

These stay with PHPUnit's HTTP tests (`HttpWholeFlowsTest`, `HttpFlowsTest`) and the manual steps in [test-cases.md](test-cases.md):

- Applying for membership with uploaded documents.
- The officer decisions that follow an application.
- Screen reader speech, which is checked by hand with NVDA.
- Colour contrast.
