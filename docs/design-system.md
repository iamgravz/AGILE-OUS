# AGILE-OUS design system

The look of the signed-in area (the pages with the sidebar) is an enterprise SaaS one: dense, flat and calm, in the
manner of Linear, Stripe and Vercel. The public site uses the same tokens with its own, roomier layout. Decided by the
project owner on Nov 30, 2026; see the update note at the top of `project-context.md`.

No framework, build step or CDN: plain CSS files, PHP view partials and a little JavaScript, all served from this site
(the Content Security Policy allows nothing else).

## Where things live

| File | What it holds |
|---|---|
| `public/assets/css/tokens.css` | Every colour, font, radius, shadow and spacing value. Change a colour here, nowhere else. |
| `public/assets/css/components.css`, `layout.css` | The base components and page frames. |
| `public/assets/css/modern.css`, `glass.css` | Earlier passes (navy bands, glass), still loaded; most of their look is now overridden. |
| `public/assets/css/clean.css` | The light, minimal look for every page: public header, footer, home bento, account page, credential cards. |
| `public/assets/css/saas.css` | The enterprise look, scoped to `.app-shell` (signed-in pages only). Loaded last. |
| `public/assets/img/icons.svg` | The icon sprite: Lucide v0.469.0 (ISC), under our own names. |
| `app/Views/partials/head.php` | The load order. Removing the `saas.css` or `clean.css` line turns that layer off. |

## Colour tokens

| Token | Value | Use |
|---|---|---|
| `--primary` | `#841c24` | Main action, current page, important indicators. 9.7:1 on white. |
| `--primary-soft` | `#fbeff0` | Maroon tint behind maroon text (8.6:1). |
| `--gold` | `#d5aa45` | Accents only: focus ring, small marks. Never text on white (2.2:1). |
| `--ink` / `--color-text` | `#171c27` | Body text and headings. |
| `--color-page` | `#f5f6f8` | Application background. |
| `--color-surface` | `#ffffff` | Cards, tables, dialogs. |
| `--color-text-muted` | `#667085` | Secondary text. 4.97:1 on white, 4.6:1 on the page background. |
| `--color-border` | `#e4e7ec` | Hairlines between and around things. |
| `--success` / `--warning` / `--danger` | `#16845b` / `#c47a19` / `#c43d45` | Brand status colours: icons, borders, solid buttons. |
| `--success-fg` / `--warning-fg` / `--danger-fg` / `--info-fg` | `#147953` / `#9c6113` / `#c03b43` / `#2f6db5` | Status **text** on its `-bg` tint. Each passes 4.5:1 there; the brand warning `#c47a19` does not (3.1:1), so it is never text. |

Every text and background pair meets WCAG 2.2 AA (4.5:1). Check a new pair before using it.

## Type, spacing, shape

- **Font:** IBM Plex Sans for text, IBM Plex Mono for codes, IDs, numbers and timestamps. Self-hosted in `public/assets/fonts/`.
- **Sizes in the signed-in area:** page title 22px, card titles 14px semibold, body 15px, tables and sidebar 14px, labels 12–13px. Denser than the public site on purpose.
- **Radius:** 8px for cards and tables, 6px for buttons, inputs, badges and sidebar items, 12–16px on public pages.
- **Shadows:** none on signed-in cards (a 1px border instead); soft shadows only on dropdowns and dialogs.
- **Spacing:** the `--space-1` … `--space-7` scale (4, 8, 12, 16, 24, 32, 48 px).
- **Motion:** 150–220 ms colour and opacity changes only. Nothing scales, lifts or bounces. All of it stops under `prefers-reduced-motion`.

## Components

| Component | Where | Notes |
|---|---|---|
| Page header | `layouts/dashboard.php` (`page_eyebrow`, `page_title`, `page_actions`) | Small label above a 22px title; actions on the right. Dashboards put the greeting in the title and the page's job in the label. |
| Sidebar | `config/menu.php`, `layouts/dashboard.php`, `partials/sidebar_group.php`, `partials/sidebar_link.php`, `app.js` | Dark ink. Three sections: the MSW workspace (Overview, Membership, Recruitment and HR, Student Welfare, Academic Eligibility, Organization and Content, Reports and Analytics), System (Administration, set apart by a rule and label, folded by default), and Account at the bottom. Groups fold (remembered; the group with the current page always opens). The current page is a maroon pill, and stays lit on a record's own page (`sidebar_active_url()`, longest match). Each item has its own Lucide icon. Icon rail with tooltips on hover and keyboard focus; a drawer on phones. Items show by permission; the routes check the same permission. |
| KPI cards | `dashboard/_numbers.php` | Four main figures as cards, each with its icon on the right; any more in one "More figures" card. The number is amber with "Waiting for action" when something waits, green with "Nothing waiting" at zero. Real counts only. |
| Action required | `dashboard/_cards.php` | "Needs your action", oldest first, with how long each has waited. |
| Charts | `dashboard/_charts.php` | Applications received (bars) and approved (green line), Chart.js self-hosted, with a 3/6/12-month period switch. Under it: a month-by-month table and "What the numbers say", sentences written from the same counts. |
| Bar lists | `dashboard/_bars.php` | A row per item: name and count, a bar under it. Shares of a whole (statuses, priorities) show a percentage; rankings (committees, welfare categories) go largest first and scroll past six rows. A row with a list behind it links to it. Bars are SVG, since the CSP blocks style attributes. |
| Activity, events, announcements | `dashboard/_feeds.php` | Activity is the person's own notifications only, so no other role's welfare details appear. |
| Quick actions | `dashboard/_actions.php` | Up to three, each shown only with the permission its page needs. |
| Profile card | `partials/profile_hero.php` | My Account, a member's record, a user account. |
| Credential cards | `members/_credential_cards.php` | Preview, Download PDF, Print. |
| Module identity | `app-main--<module>` on `<main>` (layout, from the sidebar group) | Each module's list shows what its work is. **Membership:** a lifecycle bar (All, General, Officers, Role active, Role expired, Not yet registered) and rows with initials and member number. **Recruitment:** a pipeline (Submitted › Under review › For revision › Waitlisted, then Decided) and "Waiting N days". **Student Welfare:** a confidentiality note, four quiet counts, high and urgent as the only coloured priorities, rarer filters folded. **Administration:** Settings in sections with an "On this page" menu. |
| View tabs | `partials/view_tabs.php` | One list, several views, each a link with its count. The counts come from the same service and scope as the list (a committee head counts only what they may review). |
| Status badges | `status_badge()` in `app/helpers.php` | Colour plus text, never colour alone. |
| Tables | `.table`, `.table-wrap`, `.table--stack` | Stack into cards on phones (`app.js`). Codes stay on one line. |
| Dialogs | `partials/overlays.php`, `data-confirm` | Custom confirm dialog for every destructive action. |
| Print | `data-print-url` on any link (`app.js`) | Prints a PDF in a hidden frame; opens it in a tab on phones. |

## Rules of thumb

1. Maroon means "do this" or "you are here". If everything is maroon, nothing is.
2. A link standing alone (a row, a list item) is dark text that turns maroon on hover. A link inside a sentence keeps its underline.
3. Numbers on a dashboard come from `DashboardService`. Never a sample or a made-up trend.
4. Welfare details stay on welfare screens. Dashboards show counts only, and only to roles with `welfare.view`.
5. New CSS goes in the layer it belongs to, uses tokens, and is scoped (`.app-shell …` for signed-in pages).
6. Signed-in pages use the whole width (Dec 1, 2026): no width caps on forms or sections, two short fields per row on wide screens, number cards stretch, dashboard rows pack at the top and a card left alone takes the whole row. Only paragraph text (80ch) and filter fields (24rem) keep a width.
7. Pages do not cite the Constitution and By-Laws ("Article VI, Section 2"); they state the rule itself. Citations stay in code comments and `config/` for maintainers.

## Public site (Dec 2026)

The public pages have their own look in `public/assets/css/site.css`, loaded last and scoped to `.site-body`, so the signed-in area is unchanged. It reads as a PUP campus organization, not a software product.

| Piece | Where | Notes |
|---|---|---|
| Header | `partials/site_header.php` | A white bar floating over the page with rounded corners and a soft shadow, dark links, the current page in maroon with a maroon underline, "Member log in" with a person icon and a dark rounded "Apply" button (`.btn--cta`). Over the home photo it stays white. On phones the menu opens inside the same card. |
| Masthead | `portal/_masthead.php` | The opening of About, Committees, News, Events and Open Positions: a white rounded card with a faint maroon glow, the page's name in a soft maroon tag, a large dark title, a lead, and one plain status line with a link. No figure boxes. |
| Directory | Committees | A numbered list (01–07), one row per committee; the whole row is the link. |
| Nameplate | Committees | The Source Code, dark with soft white double rules, set like a newspaper's name. |
| Newsroom | News (`portal/list.php`) | Top story, then a list of stories with small photos; search and the notice board on the side. |
| Agenda | Events (`portal/list.php`) | Grouped by month, a day block per event, an Online (blue) or Onsite (gray) label. A venue that is a link or starts with "Online" is online. |
| Roster tables | Open Positions | Positions grouped by committee in one table, slots left and a dark Apply button on each row; vacancies with a deadline in a second table. |
| About | `portal/about.php` | Vision as a large statement, mission numbered, objectives lettered, officers as a roster with initials (the President first and larger), contact as a maroon strip. Officers' photos are not shown: they are private uploads. |
| Cookie notice | `partials/cookie_notice.php`, `app.js` | A dark bar at the bottom, shown once: AGILE uses only essential cookies (`agile_session`, `agile_device`), with a link to the Privacy Notice's Cookies section and an OK button. No accept or reject, because there are no optional cookies. |
| Home sections | `portal/landing/*.php` | A maroon number strip under the photo, numbered join steps, positions and dated events side by side, announcements as a list, a maroon closing strip. |

| Committee page | `portal/committee.php` | Masthead, a table of the positions open in it, and a side panel with who leads it. |
| Post page | `portal/post.php` (public layout) | Masthead with the date, time or byline; the article; a side panel with event details, calendar and registration, or more posts of the same kind. |
| Publications | `portal/list.php` | The Source Code's dark nameplate band, then the newsroom layout. |

Track Status, Ask for Help and the sign-in pages keep Iskobot and their own card. The Privacy Notice keeps the documentation layout with its table of contents. `portal.css` and the `px-` classes are gone.

**No yellow on the public pages (Dec 5, 2026):** backgrounds are white and light gray; maroon is the only accent (numbers, side rules, underlines), and buttons are dark (`.btn--dark`, `.btn--cta`) or white on maroon bands. Gold stays in the logo only.

**Dashboard v3 (MSW Committee, Dec 7, 2026):** recruitment cycle (`dashboard/_cycle.php`), Needs your action beside Coming up, one Figures card with tabs (Applications: period, chart, month table, insights; then bar lists), and the welfare queue card. Styles in `css/dashboard.css`, scoped to dashboards with the cycle. Other dashboards keep `_charts.php`.

**AGILE-OUS Modern Redesign (Dec 7, 2026):** the public header (white, hairline, maroon Apply pill), Inter and Plus Jakarta Sans (self-hosted, OFL), and the Open Positions page (figure tiles, role pills with search, position cards, deadline rows) follow the design file of that name. The other public pages keep their layouts with the new header and fonts.
