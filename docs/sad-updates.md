# Updates to carry into the SAD

These are the changes from the project's updates that the SAD document (v1.2, October 2026) should say. The newest are first. Each names the SAD section it changes; `project-context.md` already has them.

## §5 Roles and §6 Permissions: the Administrator (December 1, 2026)

**What changed.** A new role, **Administrator** (`admin`), runs the system itself. The MSW Committee Head is no longer the system administrator; they keep every decision about the organization's work.

| Role | Before | Now |
|---|---|---|
| MSW Committee Head | "System administrator. Only role that sees all data." Final decisions, plus users, roles, settings, elections, archive and system health. | Final decisions on applications, HR requests, vacancies, appointments, welfare, eligibility and content. Approves new accounts (BR-21). Reads the audit log. Chooses the positions open for application and manages member records (second committees, registration instructions). |
| Administrator *(new)* | — | Users and roles, settings, committees and positions, elections (candidacies, elected officers), the document archive, system health and the audit log. Has no member record and **no access to welfare cases, member records or applications**. |

**Why.** Separation of duties: the person who decides on members and welfare cases should not also control who has access to the system. It also lets the organization give system upkeep to someone technical (for example, a BSIT officer or the adviser's IT contact) without giving them welfare data.

**New permission codes** (section 6), both held by the MSW Committee Head:
- `member.manage`: add or remove a member's second committee; resend the registration instructions.
- `recruitment.open_positions`: choose which positions are open for application.

Before this, both used `admin.users` or `admin.settings`. They got their own codes so the MSW Committee Head keeps them after the admin codes moved.

**New safeguards** (add to BR-10):
- The last active Administrator cannot be disabled or given another role.
- Nobody can remove their own admin access; another Administrator must do it.
- An Administrator's own admin permissions cannot be turned off in the role matrix.

**Diagrams to update:**
- **Use-case diagram:** add the Administrator actor. Move Manage users and roles, Manage settings, Manage committees and positions, Record elected officers, Decide candidacies, Archive documents and View system health from the MSW Committee Head to the Administrator. Both actors keep View audit log.
- **Context diagram and DFD level 0:** add the Administrator as an external entity for the administration processes.
- **ERD:** no table changes. The role is a new row in `roles`; its grants are rows in `role_permissions`.

**Going live:** after the migration, create the first Administrator with `php jobs/create_user.php email First Last admin` (see `deployment.md`, step 5).

## §4.7 UI design: enterprise look and navigation (December 1, 2026)

This replaces the "UI G1" note below.

- **Look:** a clean, dense "enterprise SaaS" style (in the manner of Linear, Stripe and Vercel): flat white cards with a thin border, the maroon kept for the main action and the current page, gold only for accents. All values are tokens in `public/assets/css/tokens.css`; the rules are in `docs/design-system.md`.
- **Sidebar (information architecture):**
  - Three sections: the MSW workspace, System, and Account at the bottom.
  - The workspace groups are Overview, Membership, Recruitment and HR, Student Welfare, Academic Eligibility, Organization and Content, and Reports and Analytics.
  - System holds Administration, set apart and folded by default.
  - Groups fold, the current page is highlighted, and on phones the sidebar becomes a drawer.
  - Each person sees only the items their permissions allow, and every route checks the same permission.
- **Dashboards:** a greeting, an "action center" of what waits for the person (oldest first), four main figures with icons, labelled bar lists, a monthly line chart with a "View as table" option, and up to three quick actions. Each role has its own dashboard; the Administrator's shows accounts, late scheduled jobs and failed emails, never welfare details.
- **Accessibility:** every text and background pair meets WCAG 2.2 AA (4.5:1), status is shown with text as well as colour, and motion stops for reduced-motion users.

The technology stack does not change: PHP 8 views, plain CSS, vanilla JavaScript and self-hosted Chart.js and fonts, with no build step and nothing loaded from another site.

## §3 Functional requirements: additions (December 1, 2026)

- **ID and certificate:** a member downloads either as a PDF or prints it, from My Account, which is now arranged in tabs. Staff can do the same from a member's record.
- **Member records export:** Download CSV, Download PDF and Print, with the list's current filters. It needs `report.export`, and every export is written to the audit log.
- **Applications:** opening an application goes straight to its full page, and **Next application** moves to the next one waiting for this reviewer.
- **General Membership asks no written questions.** The applicant gives their personal and academic details and the current COR; the MSW Committee verifies the COR and the MSW Committee Head decides. The wizard goes from Membership type straight to Documents. There is no interview for General Membership (Dec 8, 2026): an interview cannot be scheduled for it and the application page shows no Interviews tab. Positions keep their questions and interviews. Older General Membership applications still show the answers they gave.

## §11 Security: emailed sign-in code (December 1, 2026)

- **Who:** every account except General Member (Administrator, MSW Committee Head, MSW Committee members, President, Executive Committee, committee heads). These accounts reach member records, decisions and confidential welfare cases.
- **How:** after the right password, a 6-digit code is emailed to the account. It is stored only as a hash, works once, expires in 10 minutes and allows 5 tries; a new code can be asked for once a minute. Nobody is logged in until the code is entered.
- **Trusted browser:** the person may trust a browser for 30 days. Any new password, including a forced reset by the Administrator, forgets every trusted browser.
- **Recorded:** every code sent, every wrong code, lockouts and trusted browsers go to the audit log.
- **Depends on email:** the live site needs working SMTP. `LOGIN_CODE=false` turns the step off, and the go-live check warns when it is off.

## §4.7 UI design (UI G1, October 31, 2026) *(replaced on December 1, 2026; see above)*

The interface follows a modern admin-dashboard layout, inspired by Gentelella v4 and implemented in custom CSS. It has a collapsible dark sidebar, a top bar with search and notifications, cards and status pills, in AGILE's maroon and gold with IBM Plex fonts.

The technology stack does not change: PHP 8 views, custom CSS, vanilla JavaScript and self-hosted Chart.js, with no build step. No Gentelella code is used.
