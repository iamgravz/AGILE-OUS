# AGILE-OUS System Updates, December 10 to 13, 2026

AGILE Membership and Student Welfare Management System. Live at agileous.online.

This report lists every change made to the system from December 10 to 13, 2026: new features, security fixes, the response to an outside code review, the documents brought up to date, and what is left for future work. Each change was tested, checked with static analysis, and deployed through the automated pipeline.

## Summary

| Item | Result |
|---|---|
| Automated tests | 456 tests, 5,429 assertions, all passed (1 skipped when no position is open in that run) |
| Static analysis | PHPStan level 5, no errors |
| Deployment | Every change went live through GitHub Actions: tests first, then a backup, then the deploy |
| New features | Why join AGILE on the home page; officer photos on the About page; trusted browsers on My account |
| Security fixes | Keyed hashes for six-digit codes; one consistent snapshot for database backups |
| Accessibility fixes | Contrast of the recruitment cycle labels; 24-pixel minimum height for stand-alone links |

## 1. New features

### 1.1 Why join AGILE (home page)

A new home page section, between the Numbers band and How to join, that tells a student what membership gives them.

- **Benefits:** three to six cards. The default wording names only what AGILE or the system really gives: tutorials and workshops from the Academics and Training committee, committee work, officer positions, the digital ID and Certificate of Membership that anyone can check online, help from the Membership and Student Welfare committee, and other BSIT students to work with.
- **IT skills you can build:** a list of skills shown as small labels.
- **Recent seminars and events:** the three latest published events whose date has passed, with their cover photos. The list stays hidden until events have taken place. No attendance or success figures are shown, because the system does not record them.
- **Not fixed in the code:** the Admin edits the benefits and the skills in Administration, Settings, Landing page. The default wording is used only until something is saved. The section can be turned off under Sections to show.
- **Accessibility:** the benefits are a real numbered list, so a screen reader says how many there are. The decorative numbers on screen are hidden from screen readers, so the numbering is read once. The section fades in like the others and stays still for people who ask for reduced motion.

### 1.2 Officer photos on the About page

- A profile photo stays private unless its owner turns on "Photo on the About page" on My account. Only officers that the About page lists can do this.
- The photo is served only while the choice is on and the person is still listed; otherwise the About page shows their initials.
- The switch is a real checkbox announced as a switch. It saves at once without reloading the page, shows a preview, and announces the result to screen readers. Without JavaScript, a Save button sends the form.
- Every change of the choice is recorded in the audit log.

### 1.3 Trusted browsers on My account

Staff and officers enter an emailed sign-in code after their password. They may tick "Trust this browser" so that browser skips the code for 30 days. These browsers can now be managed.

- **The list:** My account, Password and browsers, Trusted browsers. Each browser is shown as its browser and system (for example, Chrome on Windows), with when it was trusted, when it was last used, and until when. The browser in use is marked "This browser".
- **Remove and Remove all:** each asks for confirmation. A removed browser asks for the code at its next sign-in.
- **Only the owner can remove a browser.** The server checks that the browser belongs to the person signed in. A test proves another account cannot remove it.
- **Email when a browser is trusted:** the owner gets an email and a bell notice naming the browser and the time, with a link to the list and what to do if it was not them. Notification preferences cannot turn it off, because it is a security notice.
- Removals are recorded in the audit log.

## 2. Security fixes

### 2.1 Keyed hashes for six-digit codes

- **Before:** the sign-in code and the guest email codes were stored as a plain SHA-256 hash. A six-digit code has only a million possible values, so anyone holding a copy of the database could try them all and learn a code that was still waiting to be used.
- **Now:** these codes are stored as an HMAC with a key derived from the server's encryption key. Without that key, the stored value says nothing about the code.
- Long random tokens (password reset links and trusted-browser cookies) keep SHA-256, because 32 random bytes cannot be guessed.

### 2.2 One consistent snapshot for database backups

- **Before:** the hosting provider does not allow the standard backup tool (mysqldump), so the system writes the backup itself. It read the tables one after another, so a change saved during the backup could appear in one table but not in a related one.
- **Now:** the backup reads every table from one snapshot of the database, as mysqldump does with its single-transaction option. Related rows always match.
- Tested on the live database: the backup completed and restores the same way as before.

### 2.3 Private files checked on the live site

The rule that keeps the application's private files off the web was checked on the live site: the configuration file gives 403 (forbidden), and the backups, source code and package files give 404 (not found).

## 3. Accessibility fixes

| Fix | Standard |
|---|---|
| The labels in the highlighted step of the dashboard's recruitment cycle were 4.43 to 1 against their background; they are now above 4.5 to 1. | WCAG 2.2, 1.4.3 Contrast (Minimum) |
| Links that stand on their own (Forgot password, Track it, table links, sort links, card footers) are at least 24 pixels tall. | WCAG 2.2, 2.5.8 Target Size (Minimum) |

## 4. Response to an outside code review

An outside review of the source code and documents raised these points.

| Finding | Status |
|---|---|
| Six-digit codes stored with an unkeyed hash | Fixed (section 2.1) |
| Backups read without one consistent snapshot | Fixed (section 2.2) |
| Production file protection not yet tested | Checked on the live site (section 2.3) |
| No page to manage trusted browsers, no way to remove all, no notice for a new browser | Added (section 1.3) |
| Backups are compressed but not encrypted | Future work (section 6) |
| The encryption key cannot be rotated | Future work (section 6) |
| A spreadsheet from before November 23 is still in the private repository's history | Removed from the files on November 23; still in the history. To be reviewed by the system owner. |
| Large service classes | Known; to be split after the defense |
| Proof that the system improves on the old process | To be measured with users (section 6) |

## 5. Documents brought up to date

| Document | Change |
|---|---|
| README | Feature list: Why join AGILE, officer photos, trusted browsers |
| database.md | Tables for sign-in codes and trusted browsers; the photo choice column |
| project-context.md | New Settings keys; the photo choice; keyed code hashes |
| test-cases.md | New test cases TC-36 to TC-39 |
| iso-25010.md | 456 tests, 5,429 assertions, 55 test files |
| security-review.md | Follow-up review; the unsalted code finding marked fixed; private files checked on live |
| key-management.md | The encryption key also keys the code hashes |
| scheduling.md | Backups read one snapshot |
| development-log.md | An entry for each change |
| Word copies | Every changed document regenerated |

### New test cases

| ID | Scenario | Expected result |
|---|---|---|
| TC-36 | Why join AGILE | Benefits, IT skills and past events show; the wording from Settings replaces the defaults; only 3 to 6 benefits are accepted. |
| TC-37 | Officer photo on the About page | The photo shows only while the switch is on; others see initials, and the photo address gives 404. |
| TC-38 | Trusted browsers | An email and a bell notice for a new browser; it is listed as This browser; after Remove, the next sign-in asks for a code; another account cannot remove it. |
| TC-39 | Codes and backups | Codes are stored as a keyed hash, not plain SHA-256; the backup reads one snapshot and does not commit a transaction already open. |

## 6. Future work

| Item | Why |
|---|---|
| Encrypted backups, with a weekly copy kept off the server | Today the backups sit on the same server as the site, and personal details other than welfare text are readable in them. |
| Encryption key rotation | Changing the key today would need every welfare record decrypted and encrypted again. |
| Authenticator app codes (TOTP) or passkeys for the Admin and MSW Committee Head | The emailed code depends on the security of the mailbox. |
| Asking for the code again before the most sensitive actions | A stolen open session could otherwise approve or change records. |
| A second Admin account, for example the adviser | Removes a single point of failure. |
| User acceptance testing and a System Usability Scale survey | To show, with measured results, that the system improves on the old forms and spreadsheets. |
| Splitting the largest service classes | Easier maintenance for the next developer. |
