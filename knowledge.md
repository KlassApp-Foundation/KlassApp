# KlassApp Project Knowledge

> **What this file is.** The live, public record of the current state, the decisions and the last ~30 days of work. It is read first in every session (AGENTS.md rules 19 and 20). It is **not** a history dump: older months live in [`docs/archive/knowledge/`](docs/archive/knowledge/) (index at the bottom). If this file and AGENTS.md disagree on hosting or ops, this file wins.
> **What never goes in this file.** Secrets, credentials or test passwords; real names, phone numbers, emails or school data; private audits, vulnerability catalogues or unfixed-bug details (AGENTS.md rules 29, 37, 38 and 50). Those go in the private repo `KlassApp-Foundation/internal`.
> **Canonical copy.** `knowledge.md` at the repo root of the up-to-date `main` checkout. Worktrees and clones do not keep their own copy: fetch and fast-forward from `origin/main` (rule 19) instead of syncing files between paths.
> **Last changed**: 2026-12-12 — Current Status through #1524 (Approvals inbox merged `2aa27741`).

## Current Status (2026-12-10)

- **Production** runs `a827fa3` (#1509), deployed by Mucu on PHP 8.5. Merging to `main` does not ship; Mucu deploys.
- **Done, shipped through `a827fa3` (merged 2026-12-09 and 2026-12-10, each confirmed `merged: true`)**:
  - #1504 Laravel Excel 4 and PhpSpreadsheet 5 (`ac94f612`)
  - #1505 one rule for whether a learner has a parent (`85f5e3fd`)
  - #1506 "What's set up" lists only finished steps (`7e4f1e08`)
  - #1507 log-in header and labels match the account board (`ad6bc01a`)
  - #1508 PHP 8.5: platform, CI, Dockerfile, deprecations (`31c2a1d2`)
  - #1509 request early access on the account layout, with the PhoneField; each request emailed to the team (`a827fa3b`)
  - #1510 design coverage inventory, 9 December (`62bf1bc7`)
  - #1511 "No parent" count and filter use the rows' rule (`56c01273`)
  - #1512 public CSS and JS versioned by content (`593c7ba8`)
  - #1513 student profile header from boards C1 to C3 (`5e2d77c2`)
  - #1514 one Laravel Cloud environment, no staging (`80188687`)
  - #1468 report card release redesign, Ledger PR 3 (`1373bcc4`)
  - #1493 parent Marks: each earlier sitting opens to its full table (`34f15b34`)
  - #1494 exam sets from boards X1 and X2, Ledger PR 10 (`c5b268c3`)
  - #1495 the top-bar year switch changes only what that person views (`35041dba`)
  - #1502 Toshi closed state, board T4: one Ask Toshi launcher (`fa61ea89`)
  - Earlier in the same run: #1461 dashboards (PR 5), #1450 account access screens (PR 7 part one), #1475 to #1503 (promotion, released sittings, KLS numbers, terms).
- **Merged after `a827fa3`, waiting for Mucu's deploy** (each confirmed `merged: true`): #1515 Ask Toshi strip, release approvals spacing, Ledger year select (`a81f1775`); #1516 knowledge.md status (`07b02cf9`); #1517 parents list counts WhatsApp parents (`afaa9ee7`); #1518 empty people lists, Ledger style (`3992a9eb`); #1519 exam sets Dates/Status one line (`6314dd3c`); #1520 student profile tabs at 390 (`a10b072e`); #1521 dashboard setup bar keeps its × (`e005b330`); #1522 design/system refreshed to the 10 December pack and coverage repointed to `screens/` (`25ea0aea`); #1523 admin and head-teacher pages in the Ledger shell with `wire:navigate` (`6575c7fb`); #1524 Approvals inbox from the board (`2aa27741`).
- **Open PRs**: 95 on 2026-12-10 (11 from one external contributor, which need genuine human review before merge under rule 25). Run the rule 28 scan at the start of each session rather than trusting this count.
- **Ledger queue**: all six draft screen PRs from 9 December merged, and #1523 merged (`6575c7fb`) — every admin and head-teacher (subadmin) page now runs in the Ledger shell with `wire:navigate`; the 1440/1024/390 click-through covers all 32 sidebar destinations and is clean. #1524 Approvals inbox merged (`2aa27741`): list, Show filter, opened-request dialog, decline with WhatsApp preview, empty state. Filter kinds with no waiting requests are hidden. Leave decisions now synchronise the teacher-visible status and reviewer fields transactionally; generated PDF font caches are rebuilt locally, not committed. Next: Parents (`screens/parents/`), one-step avatar upload, and per-person notification markers.
- **Design system**: `design/system/` refreshed to the 10 December pack (screens/, reorganised components/); `docs/design-coverage-2026-12-09.md` points each page at its board folder.

- **Follow-up (old promotion page)**: `admin/promotion/create` (linked from no menu, Vue `promotion/Create.vue`) now only downloads a class list; its import step went with the removed route. Deleting the rest of the page is an owner call. A click-through of real promotion (`admin/promotion`, `MarksController@promoteStudents`) before and after is left for Mucu: no seeded demo admin has a public login.
- **Follow-up (owner, 2026-12-04): times in the school's own timezone.** Approval, submission and other times are stored and shown in the server's local time (`config('app.timezone')`, from `TIMEZONE`). A local run on a Kampala clock showed an approval at 20:44 in the review banner. KlassApp serves schools in any country, so these times should be shown in each school's own timezone. Not part of the Ledger PRs.
- **Flaky tests (for the flaky-test work)**: `EarlyAccessExistingAccountTest::test_new_and_existing_emails_get_the_same_response_body` failed once in a related-tests run on 2026-12-07 and passed 3 times out of 3 alone, so it is likely order- or timing-dependent. `ProgressiveHeadingsTest::test_two_counting_sets_keep_the_weighted_combined_total` failed once in a full run and passes alone (see the clock-faking entry in the Session Log).
- **Stack**: PHP `^8.5` (composer platform `8.5.0`), CI and the Dockerfile on 8.5, since 2026-12-10. Production (Laravel Cloud) is on PHP 8.5 since 2026-12-10 (Mucu). Laravel Excel 4.0.7, PhpSpreadsheet 5.12, Laravel 13.46.0. Details in Verified Stack below.
- **Tests**: run the full suite with `bash scripts/test-guard.sh` (rule 31). A PHP CLI with the default 128 MB `memory_limit` crashes the suite part-way and the guard then reports "phpunit did not produce" a junit file. Set `memory_limit=1G` for the CLI before running it.
- **Hosting and deploys**: Laravel Cloud, **one** environment, Production (`klassapp.xyz`); there is no staging. Push-to-deploy is **off**: merging to `main` does not ship; deploys happen when Mucu triggers them. The droplet is retired. See the Laravel Cloud and deployment sections below.

### Open items from Mucu (2026-12-10)
- **(a) Page swaps in the admin and head teacher shells.** The admin sidebar still does full page loads between pages: `wire:navigate` is only on the teacher shell. Extend it to the admin and head teacher shells, with Toshi and the sidebar swap-safe.
- **(b) Toshi as a side panel.** When the Toshi panel is opened or resized, the page content should move and resize with it, like a side panel, instead of leaving empty space behind it.
- **(c) Top-bar year switch design.** It is restyled to the Ledger select for now (not from a board); it needs a proper design.
- **(d) Super admin area** is still in the old design.
- **(e) Parents list count.** Done: #1517 counts every parent of the school, including WhatsApp parents (`afaa9ee7`).
- **(f) A Demo Senior Secondary School on production.**

## Decisions

### 2026-12-08 — The academic year switch is per person; only an admin sets the school's year
Decided by Mucu (owner). The top-bar year switch changes only what the person using it views. The school's current year is set only by an admin, in Settings. This unblocks adding next year's terms without moving the whole school (review finding P2).

Newest first. One dated entry per decision: what was decided, by whom (role, not name), and what it unblocks. Do not rewrite an old entry; add a new one that supersedes it.

### 2026-12-09 — Toshi closed state is board T4 (owner)
Closed, Toshi is one "Ask Toshi" button (K mark kept) at the bottom right of a 64px strip on every admin and head teacher page. The K edge handle, the Meet Toshi pill and its script, and the phone's 64px right padding are deleted. Opening hides the strip; Esc closes Toshi at every width; closing returns focus to Ask Toshi. Teachers get the launcher in their own later PR. Supersedes the October 36x96 handle notes in `docs/ops/BUILDER-BRIEF.md` and #1497.

### 2026-12-10 — One Laravel Cloud environment (owner)
KlassApp has one Laravel Cloud environment, named Production, serving `klassapp.xyz`. There is no staging environment. Push-to-deploy is **off**; deploys happen when Mucu triggers them. Supersedes every earlier note in this file about a staging environment, its demo seed and its push-to-deploy. Unblocks: merges no longer wait on a staging deploy, and review is on a local copy (rule 47's local review build) until Mucu deploys.

### 2026-12-09 — Learner numbers live on the learner (owner)
Mucu: the KLS number, LIN and SchoolPay number belong to the learner, not to a year's class row: KLS on `users.registration_number` (unique across all schools), LIN on `userprofiles.LIN` (unique), SchoolPay on `userprofiles.school_pay_number` (unique within a school). The three `student_academics` columns are dropped. Unblocks promotion for every learner with a number.

### 2026-12-08 — Promotion runs only from the final sitting of the last term (owner)
Mucu: promotion is offered and allowed only after the last sitting of the year's final term is released for that class (not from Mid Term III), and the server refuses it too. Replaces the earlier "any released sitting of the last term" rule from #1475.

### 2026-12-08 — The admin can edit a KLS number (owner)
- KLS numbers show in the student list and class roster for seeded learners, and the school admin can edit one: a fixed "KLS" prefix, with the same rules as the teacher form (digits only, 7 or 11 of them, not another student's). A teacher still only fills in a missing number. This supersedes the earlier "never replaces a student's existing number" for school admins only.

### 2026-12-08 — Test speed, work split, KLS prefix and the 8 December log-in boards (owner)
- **Tests:** no full suites locally unless CI cannot run. Targeted tests and browser specs locally, the full suite in CI. Several PRs may run CI at the same time. Refines the 2026-12-04 test-run policy.
- **Work split:** PR 10 (exam sets) belongs to the landing session; other sessions do not touch its files. Screen PRs open as drafts early.
- **Designer files of 8 December** replace the 7 December ones where both cover a board (log in, forgot password). Log in line under the heading: "Use the email or phone number your school has for you."
- **KLS number in student forms:** digits only, "KLS" shown as a fixed prefix before the input with the hint "Type the number only. KLS is added for you." A typed or pasted leading "KLS" is stripped before saving, not refused.

### 2026-12-08 — Log in by email or phone, one name for the KLS number (owner)
- **Log in:** email or phone number only, never a registration number. This supersedes the boards' "Email, phone or registration number". The label is "Email or phone number", with `autocomplete="username"`. The server normalises phone numbers, using the school's country when the number has no country code. If a phone number matches accounts in more than one school, the person chooses the school, and only after the correct password. Own PR (screen change, owner approval).
- **KLS number:** `registration_number` is shown as "KLS number" everywhere. School Student ID, LIN and Board Registration Number keep their own names. Own PR (owner approval). Report cards must still print correctly.
- **Toshi single attendance** saves only the sessions the table accepts. Merges on green CI.
- **Order:** these three, then PR 3 and PR 4 from R7 and the teacher preview.

### 2026-12-07 — Release, parent report, exam sets and log in rules after the designer's 7 December boards (owner)
- **Release (PR 3):** marks lock as soon as a release is scheduled. For a past sitting the WhatsApp message is off by default.
- **No partial release (PR 3, PR 4):** reaffirms 2026-12-04. The new parent report board's State 2 ("One subject pending") is not built. "Pending" shows only in the teacher preview, and a parent gets a report only when every subject is approved.
- **Exam sets (PR 10):** overlapping dates are blocked only when two sets share a class. A set can be removed only before any mark is entered in it. This lifts the 2026-12-04 hold: build from boards X1 and X2.
- **Log in:** the field uses `autocomplete="username"`. The server normalises phone numbers before matching. The wrong-details message is "Those details don't match our records."
- **Learner registration number:** check and report what the app calls it before changing any label.
- **Order:** PR 3 and PR 4 from boards R7 and the teacher preview, then PR 5 (dashboards), then PR 10. Screen PRs merge only on the owner's approval.
- The boards are kept outside this repo (`_inbox/design-2026-12-07/`).

### 2026-12-07 — Landing intro line: admins work in the dashboard, Slack is in testing (owner)
The Slack connection for admins is in testing, not live, so on the landing page only the Slack clause of the agreed Description changes; every other word stays. Hero paragraph (PR A): "Admins manage school operations in Slack" became "Admins manage school operations in the dashboard (Slack is in testing)". Meta, OG and Twitter descriptions (PR D): "Admins work in Slack" became "Admins work in the dashboard (Slack is in testing)". `LandingPreviewV3Test` pins the hero line and `PositioningCopyTest` the meta line. Other surfaces that carry the Description (README, `composer.json`, `package.json`, `AGENTS.md`, the shared landing layout, Toshi and WhatsApp intro text, design docs) are unchanged until the owner decides. Unblocks landing PRs A and D.

### 2026-12-04 — Landing hero follows landing-d1; nav keeps the live labels (owner)
The landing page is rebuilt section by section from the design pack's `screens/landing-d1` (Direction 1, Ledger), in four PRs: A nav, hero and trust strip; B connectors, Toshi and how it works; C trust pillars and compare; D FAQ, protocol, demo and footer. The hero follows the board (four roles, Parent, Teacher, Admin and Head, shown in app screens, with tabs and a pause control) instead of the earlier WhatsApp, Drive and Slack cards. The nav keeps the live labels (Integrations, Toshi, How it works, Protocol Cores, What we address, FAQ), not the board's Connectors, Trust and Compare, because the board's copy changes were not in the pack. Agents may edit `resources/js/landing-preview.js` and the landing tests along with `landing-v2.blade.php` and `landing-preview.css`. Unblocks landing PR A.

### 2026-12-04 — Test-run policy: targeted locally, full suite from CI (owner)
While iterating, agents run only the tests and browser specs for what they touched, batch fixes into one commit, and take the full-suite result from CI's test-guard on the pushed head instead of a second local run; rule 32 merges still need CI green on the final head, with the counts quoted from the CI log. Pull requests are built on `main` (test-guard runs only on pull requests to `main`); one that must stay stacked runs the full suite locally once. Wide changes (layouts, config, composer, migrations, routes, middleware, providers, base models, test infrastructure) run the full suite locally before pushing; changes to `package.json`, the Vite config, `public/js` or page-wide JS and CSS run every `e2e/polish` spec locally, because CI runs no browser specs. Written into AGENTS.md rules 32 and 34. Unblocks shorter iterations from PR 1 on.

### 2026-12-04 — Offline mark conflicts are shown on the row (owner, D14)
When a mark kept on a device while offline (or typed on a stale page) was changed on another device in the meantime, nothing is overwritten silently: the server refuses the save (409) and the row shows both marks; the teacher chooses which to keep. Counting rules for the marks sheet are approved as designed: Total counts saved marks only, Average divides by every learner. Unblocks PR 1 (marks entry).

### 2026-12-04 — Corrections after release (owner)
Released marks stay locked. To change one, an admin opens a correction request, which is written to the audit line. Toshi never releases marks without an explicit "Yes, release" from a person. Unblocks PR 3 (release) and PR 4 (parent report).

### 2026-12-04 — No partial release (owner)
Parents see nothing until every counted subject is approved and released. "Pending" appears only in the teacher preview. The parent report state that showed a pending subject is dropped. Unblocks PR 3 and PR 4.

### 2026-12-04 — One password rule everywhere (owner)
At least 8 characters plus `Password::uncompromised()`; no forced symbols, mixed case or numbers. It applies everywhere, including `ForceChangePasswordController`. If the breach-check service is unreachable, sign-up and password change still work and the failure is logged. Tests fake the HTTP client and never call the service. Unblocks PR 7 (account screens).

### 2026-12-04 — Exam sets wait for a Ledger redraw (owner) — superseded 2026-12-07, boards X1 and X2 delivered
PR 10 (Exam sets) is not built until the designer redraws the boards in Ledger; the current canvas is in the old style. The expected behaviour is recorded in the owner's Exam sets spec, kept outside this repo (`_inbox/exam-sets-spec.md`).

### 2026-12-03 — No feature flags for design adoption; supersedes the two dashboard-flag entries below (owner)
Design adoption does not use feature flags and there are no diverging versions. The production deploy decision is the gate, and each PR deletes the old version it replaces (AGENTS rule 51, rewritten). `DASHBOARD_LEDGER_ENABLED` and `config('dashboard.ledger_enabled')` are removed; the Ledger shell is the teacher shell. `LEDGER_WIRE_NAVIGATE` (a behaviour switch, default off) stays only until the swap-safe PR, which removes it. Unblocks: PR 0a, then PR 0b.

### 2026-12-03 — Standing merge authorisation, and "Rasta" is now "Mucu" (owner)
The owner (Mucu, the repo owner and admin) replaced AGENTS.md rule 32: an agent may merge, with squash and `--admin` where branch protection requires it, any PR that the agent or the owner opened, once CI is green, the full guarded test suite passes with counts reported, the gitleaks scan is clean and the PR body has an evidence summary. Not covered: external contributor PRs (rule 25), any deploy (rule 24), credentials, Cloud settings, Doppler or env vars (rule 38), and any decision still marked PROPOSED. Until the rule merged, the owner authorised an admin merge of the knowledge-reset PR once CI was green and the scan clean. "Rasta" in AGENTS.md and the public docs means Mucu; the docs are being updated in housekeeping PRs (archive files stay as written).

### 2026-12-03 — Demo-data CSVs are synthetic (owner)
The CSVs under `docs/demo-data/` (about 380 phone-like values) are confirmed synthetic. No action.

### 2026-12-03 — Tracked files in `public/uploads` (27) and `public/images` (46) may be removed (owner)
They hold nothing important, so they may be removed from the tracked tree and ignored. Only after grepping the code, views, CSS, JS, emails, docs and CI for references, and keeping anything that is referenced (logos, landing and email images). Not done yet.

### 2026-12-03 — Dashboard flag (owner) — superseded, see "No feature flags for design adoption"
A new dashboard flag replaces the removed `DASHBOARD_V2_ENABLED`. Default off in production, on in the demo environment. The old production variable stays unset. A first PR fixes the stale `DASHBOARD_V2_ENABLED` rows in `docs/ops/production-deploy-checklist.md` and in this file. The owner sets variable values; agents only report the exact name and value (rule 38). The flag name is still to be chosen (placeholder: `DASHBOARD_LEDGER_ENABLED`).

### 2026-12-03 — Dashboard flag name chosen: `DASHBOARD_LEDGER_ENABLED` (PR 0, #1429) — superseded, flag removed
Config key `dashboard.ledger_enabled`, default off. Replaces the placeholder in the entry above. The owner sets the values (rule 38).

### 2026-12-03 — Toshi docking and icon rail replace the October launcher (owner)
The handoff's docking plus icon rail replaces the October launcher design (36x96 handle plus pill) described in `docs/ops/BUILDER-BRIEF.md`.

### 2026-12-03 — Scope additions (owner)
- Onboarding gets a free-number field, so "about 1,200" is kept as typed instead of a size range. Needs a migration; check it on MySQL first (rule 35).
- An Exam sets piece waits for the design export.
- Release extras are kept and restyled: scheduling, pilot recipients, WhatsApp send, and past-sitting confirmation. The designer must add these to the Release board.

### 2026-12-03 — wire:navigate spike (owner)
Keep the spike (teacher layout only) with the full-reload fallback.

## Session Log (last ~30 days)

### 2026-12-12: Approvals board (#1524)
- API confirmed merged as `2aa2774158351e9b6730a3ad56145d8c49927491`. Pending requests use the board list and dialogs; empty filter kinds are hidden. Mucu deploys separately.
- Follow-up verification covers teacher-visible leave decision fields and rebuilding PDF fonts from an empty local cache. Browser approve and decline passed at 1440 and 390.

One short dated entry per merged PR: what changed, why, and what the next agent must know (rule 50). Entries older than ~30 days move to `docs/archive/knowledge/YYYY-MM.md` at the start of the next month.

### 2026-12-10 — Dashboard setup bar: the × sits in the top-right corner (F5)
At 390 the setup bar's × wrapped onto a row of its own (at 375 it sat beside Continue setup). Its form (`.dv2-setup-close`) is now absolutely placed in the bar's top-right corner at every width, and the bar keeps 56px of right padding so nothing runs under it. Tests: `DashboardV2Test::test_F5_setup_bar_close_sits_in_the_top_right_corner` and `e2e/polish/setup-bar-close-corner.spec.cjs` (the × within 12px of the corner, 44px, uncovered, at seven widths; a pointer tap asks to confirm and cancelling keeps the bar). The spec needs a demo school with an open setup step.

### 2026-12-10 — Student profile tabs: every tab on screen at 390 (F4)
At 390 the profile's tab row (`.sp-tabs`, a second copy of the Ledger tab row that scrolled sideways with no cue) was cut at "F…", hiding Fees and Parents. The profile now uses the Ledger `.ka-tabs`, which wraps onto a second row on phones; the `.sp-tabs` rules are deleted (rule 51). Tests: `StudentProfileHeaderTest::test_F4_profile_tabs_are_the_ledger_tab_row_that_wraps` and `e2e/polish/student-profile-tabs.spec.cjs` (every tab inside the row and tappable at seven widths, the last tab tapped with the pointer).

### 2026-12-10 — Exam sets list keeps Dates and Status on one line (F3)
At 1024 (sidebar open) the six-column exam sets table wrapped Dates onto three lines and Status onto two. The table now shows from Tailwind's `xl` breakpoint, with the Dates and Status cells `whitespace-nowrap`; narrower screens (1024, 768, phones) get the existing one-card-per-set layout. Tests: `ExamSetPageAndRosterTest::test_F3_exam_sets_table_starts_at_xl_and_keeps_dates_and_status_on_one_line` and the browser spec `e2e/polish/exam-sets-list-one-line.spec.cjs` (line counts at six widths, the Actions menu reached with the pointer).

### 2026-12-10 — People list empty state shows each action once (F2)
The empty Parents (and Teachers) list repeated Add and Import under the page header's own buttons, in a blue (`.people-btn-primary`, now deleted) the Ledger system does not use. The empty state now shows only its copy; Add and Import live once in the page header as `ds-btn-primary` and `ds-btn-ghost`. Students keeps its board header (Add student only), so its empty state alone offers Import, as a `ds-btn-ghost`: the list sets `import_url` only for Students. Test: `PeopleListTest::test_F2_empty_lists_show_add_and_import_once_in_the_ledger_style`.

### 2026-12-10 — Parents list uses the one parent rule (F1)
The Parents list and its chip counts filtered `users.school_id`, so a parent who joined through WhatsApp (no school of their own, tied only by a live `student_parent_links` row) was missing and the list read "0 parents" while Students showed parents. Both now read `LearnerParents::schoolParents()`, the same rule the Students list uses. The profile opens such a parent through `ParentProfileService::findForView()`; edit, deactivate, resend and login changes stay limited to the school's own accounts (`find()`), because a shared account may belong to more than one school, so those rows hide Edit and Link a child. Test: `PeopleListTest::test_F1_parents_list_counts_whatsapp_parents_linked_to_this_school`.

### 2026-12-10 — knowledge.md status brought up to `a827fa3`
Current Status lists every PR shipped through `a827fa3` (the production deploy) with its merge commit, drops the stale Ledger queue lines (PR 3, 5 and 10 are on `main`), and records Mucu's six open items (a) to (f) under "Open items from Mucu". Next agent: pick open items from that list and move each to done with its PR number when it merges.

### 2026-12-10 — Ask Toshi strip on short pages, release approvals list, top-bar year switch
- Ask Toshi strip (`toshi-ui.css`, TOSHI LAUNCHER): the content column is a flex column one screen tall below the top bar and the strip takes the space left over (`margin-top:auto`), so on a short page it sits on the bottom edge instead of under the content; nothing in the column shrinks, so long pages still scroll above it. Edit the package CSS and copy it to `public/vendor/toshi-ui/` (the test checks they match).
- Release marks: the approved-subjects list is a `ka-card` of `ka-row`s inside the `.ka-rel-approvals` grid area; `.ka-card>.ka-row:last-child` drops the last line.
- `<x-fold-list>` never folded anywhere: the page shell drops a `<style>` inside the content. Its rules now live in `public/css/ka-screen.css` (loaded by the app and super-admin layouts) and the limit is fixed at five (no caller passed another).
- Top-bar year switch: restyled to the Ledger select (`.ds-input`), label "Year" inline, 40px like the search box (the search box's padding is set beside it because the legacy `button{padding:0}` reset removed it). Not from a board; a proper design is an open item. The phone drawer uses the same class.
- Browser specs: `toshi-pill` gains a short-page case; new `topbar-year-release-list` (year switch, picking a year, the folded list).

### 2026-12-10 — Request early access moves to the account layout, with the PhoneField
`/early-access` (and `/register` while sign-up is closed) is now `resources/views/auth/early-access.blade.php` on `layouts.account`, from account access boards 14 and 15. New shared component `<x-phone-field>` (board 9): a country picker (a native select under a box that shows the name, or the 2-letter code at 420px and narrower) and the number with the dial code in front; the number waits for a country, is checked on blur and on submit, never while typing, and the server still stores E.164 through `PhoneCountry::normalise`. It replaces the separate country select. The request stores the same fields as before (role, number of students and the consent tick are kept although the board shows four fields), with the same admin notification, ops webhook, account email and honeypot. New (Mucu, 2026-12-10): each stored request is also emailed to connect@klassapp.xyz (`EarlyAccessRequestedMail`, queued, the platform list's columns, reply-to the requester), except spam-trap hits (nothing is stored) and demo-school addresses (`DemoSchoolCommsGuard`). Removed (rule 51): `early-access/show.blade.php`, the countdown and its `klassapp.launch_at` setting, the phone-hint script and `.ap-note`. The `ap-*` layout stays for the screens that still use it. Browser spec: `e2e/polish/early-access.spec.cjs` (390 and 1440).

### 2026-12-08 — Exam sets redrawn from boards X1 and X2 (PR 10, draft)
An exam set is now one exam type in one term (as on the combined sheet's tabs), not one run of the create form. `exam_sets` gains `exam_type_id`, `starts_on` and `ends_on` (migration safe to run twice; run it on MySQL staging before any production deploy, rule 35). Rows written before this have no type and are not listed; `/admin/exams/sets/{id}` redirects old links. Every figure on both pages comes from `App\Services\Academics\ExamSetOverview` (one counting rule per subject result: approved, waiting, being entered, not started; released from `SittingReleaseLock`). D18: Change dates refuses an overlap only with a set that shares a class. D19: Remove works only before any mark, ABS, submission or live release, and deletes the set's exams. Marks entry is not date-gated, so the copy says "Starts on", not "Opens on". Tests: `ExamSetOverviewTest`.

### 2026-12-08 — Parent Marks: each earlier released sitting opens to its full table (P5)
- The parent and learner Marks page showed earlier released sittings as one "Earlier released results" list, with no table.
- Each earlier sitting is now its own closed card, newest first, showing its name and average. Tapping it opens the same marks block as the latest sitting: division, aggregate, table, and phone rows.
- The marks block lives once, in `portal/partials/family-sitting-marks.blade.php`. Only the latest sitting carries the `family-division`, `family-aggregate` and `parent-marks-phone` test hooks.
- Tests: `ParentEarlierSittingsTest::test_P5_*` and `e2e/polish/parent-earlier-sittings.spec.cjs` (Chromium and WebKit, 390 and 1280).

### 2026-12-08 — The top-bar year switch is per person (P2)
- The top-bar academic year switch used to store a school-wide cache override (`academic_year_override_{school}`). One admin switching to 2027 to add a term moved every teacher, and the holiday form's date checks, to 2027 until someone switched back.
- The switch now stores the viewed year in the signed-in person's session (`SiteHelper::viewingYearKey`). Choosing the school's own year clears it, and it ends with the session.
- `SiteHelper::getAcademicYear()` returns the person's viewed year when there is one, otherwise `SiteHelper::schoolCurrentYear()` (status = 1, cached per school).
- The school's current year is still set only in Settings (`AcademicYearController::updateStatus`, full school admins), which also clears that admin's own viewed year.
- Tests: `YearViewIsPerPersonTest::test_P2_*`. `SchoolScopedCacheKeysTest` now switches through the real route.

### 2026-12-09 — Toshi closed state follows board T4
`layouts/partials/toshi-launcher.blade.php` is the only closed-state launcher: the last child of `.dashboard-content-area` in `layouts/app.blade.php`, sticky to the bottom of whatever scrolls, shown to usergroups in `ToshiUiSwitch::LAUNCHER_USERGROUPS` (3, 4). Deleted: `#toshi-toggle` and its wrapper, `public/js/toshi-entry-pill.js`, the floating `#toshi-pill`, every handle and pill rule in the Toshi package CSS and `dashboard-refresh.css`, the phone's 64px right padding and the Ledger override for it, `--d-toshi-pill-zone`. The Esc handler in `toshi-embed` ignores a page dialog only when it is on screen (the phone menu keeps `aria-modal` while hidden by a class). Toasts sit above the strip. Tests: `ToshiLauncherTest` (was `ToshiEntryPillTest`) and `e2e/polish/toshi-pill.spec.cjs`, which now drives the real app (needs `KA_BASE`, `KA_EMAIL`, `KA_PASSWORD`) in Chromium and WebKit at 1440, 1280, 1024 and 390. The Slack wording in the intro card is changed by #1470, not here.

### 2026-12-08 — Release form, list and failed sends: one WhatsApp count, Try again
The release form, the release list and the release page use the shared `ka-card`, `ka-table` and `ds-btn` styles; the page-level release `_styles` partial and the unused `marks-releases/preview.blade.php` are deleted (rule 51) and the release layout lives in `public/css/ka-screen.css` (`ka-rel-*`). Release is disabled, with the reason beside it, until every subject is approved. The Preview step shows only when the release goes to chosen people. A failed WhatsApp message has its own Try again button (`POST /marks/releases/{release}/retry`), which resends that one message, only within the school, and for a teacher only for their own class. One count of people on WhatsApp is used by the release form, the dashboard and the send itself (`MarksReleaseService::recipients()`, `reachCount()`, `schoolReach()`): a demo school counts the numbers following a student, any other school its approved, linked parents with a number. Tests: `tests/Feature/Demo/MarksReleaseQueueTest.php`, `tests/Feature/Marks/MarksFollowUpTest.php`.

### 2026-12-10 — knowledge.md says what Laravel Cloud has: one environment, no staging
Per the owner: one Laravel Cloud environment, Production (`klassapp.xyz`); no staging and no preview environments; push-to-deploy **off**; Mucu triggers deploys. Current Status, the deployment section and the Staging & Preview Environments section now say so, with a dated decision; the old staging notes (demo seed, isolation, preview automation) and the "Staging Environment" section are removed (git history keeps them). Next agent: AGENTS.md rules 24, 36 and 47 and its environment check still mention staging; they are rules text and change only with Mucu.

### 2026-12-10 — PHP 8.5
`composer.json` requires `^8.5` with `config.platform.php` `8.5.0` (the lock changed only in its platform fields; no package moved). CI (test-guard, MySQL migrations, reference seed) and the Dockerfile use 8.5; README, CONTRIBUTING and the production runbook say 8.5. The PHP 8.5 full suite and the Excel, import, export and report-card tests pass. A run on 8.5 with deprecation logging found two from our code, both fixed: the admin dashboard set four undeclared properties on `StandardLink` resources (a per-class count block nothing read any more, removed with its four queries per class), and every CSV export called league/csv's deprecated `createFromFileObject()` and `output()` (now `from()` and `download()`, same bytes and headers). `tests/Feature/Stack/NoDeprecatedCsvWriterCallsTest` guards the second. **Deploy order:** Laravel Cloud had to be on PHP 8.5 before this commit was deployed (Composer's platform check stops the app booting on 8.4). Mucu switched production to PHP 8.5 on 2026-12-10 while it ran the commit before this one (#1504 and later run on both versions).

### 2026-12-10 — Log-in header and labels match the account board
At 1440 the live log in differed from board 1 (Log in, desktop) in two places: the header showed the square mark (`klassapp-logo-primary.svg`) where the board shows the horizontal lockup (`klassapp-horizontal-light.svg`, 26px, 30px on desktop), and every label carried a red required " *" that no account board shows. `layouts/account.blade.php` now uses the lockup, and the account shell's CSS (`.acct-main` in `resources/css/tailwind.css`) drops the marker; admin forms that use `x-form-group` keep it. `e2e/polish/account-access.spec.cjs` checks the lockup, its height and the labels. The foot line ("Request early access" or "Create an account") follows `klassapp.signup_enabled`; production shows the board's copy.

### 2026-12-10 — Public CSS and JS are versioned by their content
Some browsers kept the old design after a deploy. No service worker exists (none ever did), HTML is never cached (`no-cache`/`no-store, private`) and `/build` assets are content-hashed. The cause was the hand-linked files under `public/` (`css/*.css`, `js/*.js`): Laravel Cloud serves them `max-age=31536000, immutable` behind Cloudflare, and a Cloud build gives every file the same 1980 modification time, so `?v={{ filemtime(...) }}` never changed. `App\Support\PublicAsset::url('css/x.css')` now adds `?v=` plus 12 hex of the file's xxh128 hash; every view links public CSS and JS through it, and `PublicAssetVersionTest` fails on any `filemtime(` or unversioned `.css`/`.js` link in a view. Use it for any new public file.

### 2026-12-10 — Laravel Excel 4 and PhpSpreadsheet 5; everything else updated within its major
Laravel Excel 3.1.70 → 4.0.7 and PhpSpreadsheet 1.30.8 → 5.12.0 (now a direct requirement, since the app calls it directly), then `composer update` within each package's current major (Laravel 13.46.0; kreait/firebase-php 8.8 brings google/cloud-storage 2.x and beste/clock 4 as transitive majors, which the app does not call). Excel 4 is fully typed: `collection()` returns `void`, `styles()` returns `?array`, and a `WithMultipleSheets` export must also implement the `Export` marker, or `Excel::download()` throws a TypeError (MarksTemplateExport and CombinedMarksheetExport). PhpSpreadsheet 5's `getSheetByName()` is case-insensitive like Excel, so a test that a sheet title is absent must check `getSheetNames()`. Still PHP 8.4; the move to 8.5 is the next PR.

### 2026-12-10 — Student profile header from boards C1 to C3
The student profile's own header (`sp-top`: 132px photo, facts grid and a column of seven actions) is replaced by the profile page header of boards C1 to C3, drawn by the one person component: `<x-ka-person size="header">` (72px avatar, 56px on a phone; name as the page heading with the Learner badge; "KLS number · class"; the parent's phone or "No phone number on file"; status; two actions). The card size is unchanged; contact and status lines are shared in `components/ka-person-contact.blade.php`; the avatar can be a photo and a button that opens a dialog (the photo dialog here). Record a payment, Add marks and Record attendance sit on their cards; the facts, Resend setup link and Deactivate are in a Details card on the overview. The old header CSS in `student-profile.css` is deleted (rule 51). `.sp a` no longer colours link-buttons. Screen PR, approved by Mucu as built.

### 2026-12-10 — The "No parent" count and filter use the same rule as the rows
After #1505 the student list rows and the profile shared `LearnerParents`, but the "No parent" chip count and its filter still read any `student_parent_links` row with a parent. A learner whose only link had ended (status 0), or whose parent was inactive, said "No parent" in its row yet was left out of the filter and the count. Both now use `LearnerParents::studentIds()`, which also skips NULL student ids (a NULL in a `NOT IN` list matches nothing).

### 2026-12-09 — "What's set up" lists only finished steps
The dashboard setup bar's "What's set up" looped over every step's label (`$setup['labels']`), so "Setup 15 of 16 done" opened to 16 lines with the unfinished next step among them, and the closed summary had no visible marker, so it read as an empty heading. It now lists the finished steps of the same progress as the count (`DashboardV2DataService` `done_labels`: labels minus `incomplete`), its label carries the count ("What's set up (15)"), and a chevron shows it opens. Test: `SetupRoutingTest::test_whats_set_up_lists_only_finished_steps`.

### 2026-12-09 — One rule for "has a parent": the student list agrees with the profile
On a demo school the student profile said "WhatsApp linked to 1 parent" while the list said "No parent" for the same learner: the list row kept only parents whose `school_id` equals the school, so a parent created through WhatsApp (no school of their own) was dropped, while the profile kept them. The list also showed parents on ended links (status 0). `App\Services\Students\LearnerParents` is now the one rule (link in the school, status 1; parent active, usergroup 7, in this school or in none), read by the list rows, the profile and the teacher dashboard's "parents with no phone". Inactive (flagged) parents no longer show on the profile. The list's "No parent" count and filter move to the same rule in the next PR. Test: `PeopleListTest::test_list_row_and_profile_agree_on_whether_a_learner_has_a_parent`.

### 2026-12-09 — Add Term's year picker reloads the form again
#1489's year-reload script sat inside the Vue root (`#app`), which drops inline scripts when it mounts, so choosing another year did nothing and saving the first term of a new year failed with "The name field is required". The script now goes through `@push('scripts')` (after `#app` in `layouts/app.blade.php`) and listens on `document`, because Vue also re-renders the DOM inside `#app` on mount. Lesson: any inline `<script>` in a view rendered inside `#app` never runs; use the scripts stack. `e2e/polish/add-term-year.spec.cjs` now drives the real page (needs `KA_BASE`, `KA_EMAIL`, `KA_PASSWORD`); the old version ran the script on a page without Vue and passed while the page was broken.

### 2026-12-09 — Learner numbers moved to the learner; promotion no longer crashes
`ClassPromotion::placeInNextYear` copies the learner's `student_academics` row, and that row held the KLS number, LIN and SchoolPay number under unique keys, so promoting any learner with one returned a 500 (the tests' learners had none). The numbers now live on the learner (see the Decision of the same date) and every read and write goes through `App\Services\Students\LearnerNumbers` (forms, KLS generator, imports, WhatsApp parent linking, SchoolPay webhook, rosters, lists, ID cards, Toshi tools, commands, seeders, exports). Migration `2026_12_09_120000_move_learner_numbers_to_the_learner` copies the values, stops with counts (no names) on conflicting or shared numbers, and stores a blank number as NULL; on MySQL it gives `school_id` its own index before dropping a composite key the foreign key was using (both directions). Take a database backup before deploying it. Form field names (`lin`, `std_school_pay_number`) and CSV headers are unchanged. Follow-up: `WhatsAppUser` does not list `student_payment_code` or `verified_via_schoolpay` as fillable, so a SchoolPay-code link does not record them.

### 2026-12-09 — The marks-entry spec expects what Chromium does on reload
`e2e/polish/marks-entry.spec.cjs` failed on `main` ("after reload row 3 says: Saved"): Chromium drops a context's offline emulation on `page.reload()` (`navigator.onLine` is false before the reload, true after), so the reloaded page is online and correctly saves the mark it kept on the device. The spec now checks the mark is in the device queue and not on the server before the reload, then that the reloaded page saves it exactly once. Spec only; the app is unchanged.

### 2026-12-09 — A released class shows released on its marks sheet
The release form lists one exam per sitting (the sitting's first exam), so a class release could be stored on another class's exam (P.4's release on P.1's English). The release gate and `SittingReleaseLock` match by sitting and class, but `CombinedSheetPage::releasedExamIds` matched the exact exam id, so the sheet said "Marks coming in" and never offered promotion. The sheet now asks `SittingReleaseLock` (rule 40), and `MarksReleaseService::authorise` stores a class release on its own class's exam of the sitting. Releases already stored on another class's exam stay as they are; `ResultsService` (weighted sets), `ReportComposition` (blocked sets) and `ReportScoring` still read the exact anchor and are a follow-up. Tests: `ClassPromotionTest::test_a_class_release_anchored_on_another_classs_exam_shows_released_on_the_sheet`, `ClassReleaseAnchorTest`.

### 2026-12-09 — The learner's dashboard keeps last year's results after promotion
`Student\DashboardController` read released results for the school's current year only, so once the school started the new year a promoted learner's dashboard said "No released results yet". It now reads every year (`bundle(..., 'all')`), as the parent Home does after #1461; the newest released sitting shows until the new year has one. Test: `StudentDashboardAfterPromotionTest`.

### 2026-12-08 — The account menu stays inside the sidebar (A13)
The account menu under the sidebar's account card took the card's left edge and a minimum width of 224px. The real card is narrower (184px from 56px in a 248px sidebar), so the menu ran to 280px, past the sidebar into the page. A menu wider than its card now grows leftwards from the card's right edge and never passes the sidebar (`public/js/custom.js`). `e2e/polish/register.spec.cjs` A13 now opens the menu from a wide card and from a card of the real size, and fails without the fix.

### 2026-12-08 — Parent Home follows board D4-PA; one KPI card everywhere
`/parent/dashboard` renders `dashboards/_parent` from `App\Services\Dashboard\ParentDashboardFigures`: the latest released sitting's total (out of subjects × 100), aggregate, division with its release date, and reports released this term, then the learner card (`<x-ka-person>`, handoff section 11, card size) and Notices and events (school notices, the child's own class notices, active events without an exam or timetable slot). Fee and attendance cards left Home; they stay on their own pages. The release date comes from `ReleasedSitting::$releasedAt` (newest covering release). The child switcher shows only with more than one child. `x-ds-kpi-card`, its CSS (including the Toshi UI copy) and the fee sparkline series are gone: library, reception, accountant, alumni, superadmin, approvals inbox, combined sheet and both fee payments pages use `<x-ka-kpi>` (`partials/fee-kpis` for the payments strip). Try again on a dashboard figure reloads the page. Not done here: `x-person-profile` and `x-people-list` still render profile headers and list rows (boards C1-C3). Home reads released sittings across all years (`releasedResults(..., 'all')`) and shows the newest, so a learner promoted into next year's class keeps last year's released results after the school starts the new year (`ParentHomeAfterPromotionTest`; before, Home read only the current year and went empty). The learner's own dashboard reads every year too (#1498). On the subject teacher's dashboard, sheets from more than one sitting in the term name their sitting in Needs attention ("Submit English, P.1 · Mid Term"), because three sittings of one subject read as three identical rows.

### 2026-12-08 — Teacher dashboards follow boards D2-CT and D3-ST
`/teacher/dashboard` renders `dashboards/_teacher` from `App\Services\Dashboard\TeacherDashboardFigures`, which replaces `TeacherHomeBoard`. A teacher who heads a stream this year (stream or section class teacher, `ExamAuthorization::sectionIdsForClassTeacher`) sees the class teacher view: Learners, Subjects approved, To review (the Review marks list's own query), Parents with no phone, a grade spread for the first approved subject, Needs attention and the three lowest averages. Any other teacher sees the subject teacher view: Sheets to submit (counts from `MarkEntrySheet`, the sheet itself), Waiting for approval, Approved and Learners. Needs attention is one shared partial, `dashboards/_attention`. The release button, quick actions, attendance week and gender tiles left the teacher home; Release marks stays on the marks pages.

### 2026-12-08 — Admin and head teacher dashboards follow board D1
`/admin/dashboard` and `/subadmin/dashboard` now render one partial, `dashboards/_school`, from `App\Services\Dashboard\SchoolDashboardFigures`: four `<x-ka-kpi>` cards (Learners, Results approved, Waiting for approval, Streams without a class teacher), the results-progress bar, the below-55 chart and Needs attention. One subject result is one subject in one stream for the term's latest sitting, in exactly one group (approved, waiting, being entered, none). Waiting for approval uses `MarksSubmissionService::pendingCount`, the Approvals list's own count; the below-55 count averages approved subjects only, with a dash or a missing mark as 0. `<x-ka-kpi>` is the one KPI card (rule 51). Removed with the old page: greeting, quick actions, KPI tiles, gender, fee and performance charts, the activity list and `_whatsapp_stat`; waiting WhatsApp link requests are now a Needs attention item. More than three streams with no results, or with no class teacher, show as one grouped item. Tests: `SchoolDashboardFiguresTest` checks every figure against its records. Known: the Toshi panel CSS reserves 64px on the right of every admin page on phone.

### 2026-12-08 — Parent chart labels stay inside the chart
The parent Marks chart centred every axis label on its point, so the first and last labels ("2026 · Term II · Mid Term") ran past the chart's edges and were cut off. The first label now starts at the left edge and the last ends at the right edge. Browser spec: `e2e/polish/parent-chart-labels.spec.cjs` renders the real partial through PHP and measures each label's box in WebKit at 375 and 1280. Still open from the same finding (P5): earlier released sittings show only in a collapsed list without a table, which needs a screen decision.

### 2026-12-08 — The teacher's exam list names the current term
The "Your exams to mark" heading took its term from whichever exam came first (the newest), so it read "Term II" while Term III was current, and the cards did not name a term, so a class showed two "English · Mid Term" cards. The heading now names the school's current term (`StudentFeeResolver::currentTermId`: the term marked current, else the one containing today) and each card names its own term. Test: `MarksDashboardPhoneTest::test_P6_the_exam_list_names_the_current_term_and_each_card_its_term`.

### 2026-12-08 — P8: Add Holidays opens with one empty row; Replace class teacher fits a phone
- Add Holidays (`resources/assets/js/components/academic/holiday/Create.vue`) used to open with five rows dated today, which could not be saved once today fell outside the academic year. It now opens with one empty row, and Add New adds another empty row.
- The vuejs-datetimepicker field wrote to its own prop and logged "'set' on proxy: trap returned falsish". It is replaced by a native date input; other forms still use the picker.
- The red `.btn-times` bars are replaced by a `ds-btn ds-btn-ghost ds-btn-sm` icon button with a 16px icon. The rows wrap on a phone instead of sitting in a table.
- Replace class teacher scrolled sideways at 390 once there was a pending invite with a long email. The pending invites are now a wrapping list. `public/build` was rebuilt.
- Browser spec: `e2e/polish/holiday-form-and-invite.spec.cjs` (Chromium). It mounts the real bundle and renders the real invite view inside a stand-in layout.
- `GET /admin/holiday/add/list` is no longer called by the form.

### 2026-12-08 — Promotion only from the final sitting of the last term
Owner decision (8 December): promotion is offered and allowed only after the last sitting of the year's final term is released for that class, never from an earlier sitting such as Mid Term III. The term's sittings and their order (earliest scheduled date first, undated last, ties by type) now live in `App\Services\Marks\TermSittings`, which the marks sheet's tabs and `ClassPromotion` both use; the last one is the final sitting. `ClassPromotion::offeredFor` decides the sheet's promotion panel and `promote()` refuses any other sitting on the server ("Promotion runs from End of Term, the last sitting of Third Term."). Test: `ClassPromotionTest::test_promotion_waits_for_the_final_sitting_of_the_last_term_not_mid_term`.

### 2026-12-08 — Add Term: choosing a year shows that year's term names
On Add Term the year field did not change the offered term names: the form opened on the current year ("This year already has all three terms") and the only way to reach next year's names was the top-bar year switch, which changes the year for the whole school. Choosing a year now reloads the form for that year (`?year=`, already read by `AcademicTermController::chosenYear`). The date error now reads "The end date must be on or after the start date." Tests: `AdminTermsListAndAddTest::test_P7_*` and the browser spec `e2e/polish/add-term-year.spec.cjs` (WebKit: Chromium is not installed for Playwright on the build machine).

### 2026-12-08 — Edit student no longer saves names in capitals
The Edit student form filled Name and Parent name from the profile, where seeded and imported names are stored in capitals, so saving the form unchanged wrote the capitals into the learner's and parent's names (and from there into the marks template, release list and roster). `SimpleRosterForm` now fills both through `DisplayName::proper`. Test: `SimpleRosterFormTest::test_P3_saving_the_form_unchanged_does_not_write_names_in_capitals`. Edit student still opens by the learner's name in the URL (finding E, open).

### 2026-12-08 — The teacher's sheet keeps a released sitting's learners
After #1477 the results left out a learner enrolled after a sitting was released (with no mark on it), but the teacher's marks sheet still listed them as "not entered (count as 0)" and changed its average. The rule now lives once in `App\Services\Marks\LateEnrolment` and both `ResultsService` and `BaseClassExamRoster` (the teacher's sheet, review and marks view) use it. Test: `LateEnrolmentLeavesReleasedSittingTest::test_P4_the_teachers_sheet_for_a_released_sitting_leaves_a_late_learner_out`.

### 2026-12-08 — Promotion keeps this year's class
Promotion moved each learner's academic row into the next year in place, so this year's roster went to 0, the student list showed "No class", the class's end-of-term sheet said it had no learners and the parent's page lost this year's results. `ClassPromotion` now leaves this year's row as it is and creates the learner's next-year row from it (same identifiers, the next class's stream); a learner who already has a next-year row is not promoted again. Test: `ClassPromotionTest::test_P1_promotion_keeps_this_years_class_and_adds_next_years`.

### 2026-12-08 — Add subject works without the page script
Add subject failed with "The standard id field is required." The class's grade band went in a hidden `standard_id` field that only the page's script filled from a class-to-band map, so a save without it failed. `CreateUgSubjectRequest` and `UpdateUgSubjectRequest` now set `standard_id` on the server from the class's stream (the current year's, else its latest; scoped to the school), with "This class has no stream yet. Add a stream to the class in Classes first." when there is none; the hidden field and the script are gone. A subject name is unique within one class (the database key is school, section, name; rule 5), not across a band. The year is the current year (`SiteHelper::getAcademicYear`), not the school's first year row. The class must belong to the school. Edit accepted only types the form never offers; it now takes core or elective. The page's missing back icon is an inline SVG. Test: `tests/Feature/Admin/AddSubjectToClassTest.php`.

### 2026-12-08 — Released sittings keep the learners they were released with
Learners enrolled after a sitting was released counted as "not entered (0)" on it, so a released average, "out of" and positions changed (review item K: "2 not entered · average across 8" on a released Term II sheet). `ResultsService::withoutLateEnrolments()` leaves out of the roster a learner with no mark on the sittings in view whose `student_academics.created_at` is after every one of those sittings' first release for the class (`released` or `reopened`, school or class scope). A sitting not yet released still lists everyone enrolled now, a learner enrolled before the release still counts as 0, and a late learner with a mark counts. The sheet, report cards and parent pages all read this roster. Limit: a learner moved into the class from another class keeps the row's original created_at, so a move after release is not detected. Test: `tests/Feature/Results/LateEnrolmentLeavesReleasedSittingTest.php`.

### 2026-12-08 — Teacher attendance history shows saved registers
The teacher Attendance (history) page always said "0 record(s)". It matched the day with `where('date', 'Y-m-d')` against a datetime column stored as `Y-m-d 00:00:00`, which matches on MySQL but not SQLite; it now uses `whereDate`. It also listed only the streams a teacher is directly assigned to, so a class head's register for the class's other streams never showed; the history now uses the register's own scope (`registerScope`), so every register a teacher can save reads back there. Test: `AttendanceRegisterTest::test_saved_register_shows_in_attendance_history_for_that_day`.

### 2026-12-08 — Promotion moves learners into next year
"Finalize Promotion" said learners were promoted but moved nobody: it only acted on promotion records that no screen created, it showed only for an End Of Year exam type, and it showed before anything was approved. New `App\Services\Promotion\ClassPromotion` (the only promotion path; `StudentPromotionService` is deleted) promotes one class from a **released** sitting of the year's **last term**, for any exam type, into the **next academic year** (the year with the next start date; refused with a message when none exists). Learners who meet the class's promotion rule (any rule: average at least, aggregate at most, points at least) move to the next class on `App\Support\ClassLevelOrder` (Top Class to P.1, P.1 to P.7, S.1 to S.6); the rest repeat the class next year; with no rule everyone moves. P.7 and S.6 are not moved, nor learners with no result when a rule exists, and the message names them with the reason. The learner's `student_academics` row moves in place (year and stream); the next year's stream is created with the same stream name when missing (a class with no stream in any year cannot receive learners). Each move is recorded in `promotions`. `ResultsService::roster()` keeps learners promoted out of a class and year on its sittings, so released results do not change, and the marks sheet lists only its own year's streams. Old `/admin/promotion/create` (a CSV export, not in the nav) is unchanged. Test: `tests/Feature/Promotion/ClassPromotionTest.php`.

### 2026-12-08 — Refused report card requests land on the Report cards page
The released-marks refusal above used `back()`. A report card URL opened directly has no referrer, and once the session's previous page is that same URL, `back()` sends the request to itself: the browser showed "too many redirects". The admin learner preview and download and the class zip now redirect to `admin.reports.cards.index` (keeping `?term=`) through `ReportCardsController::refuse()`. `ClassReportCardDownload` redirects to the page its caller passes (the admin Report cards page or the teacher's class page). Refusals for a request that can be opened from the address bar must name a page, never `back()`. Test: `ReportCardsNeedReleasedMarksTest::test_a_refusal_opened_directly_lands_on_the_report_cards_page_and_does_not_loop`.

### 2026-12-08 — The admin can list and add terms
Settings → Academic terms found its year by the description text "Current Academic Year", so a year with any other description showed no terms, and Add Term failed with "The academic year id field is required" (no year field, and the request looked the year up by the same text). Two more faults sat behind it: a new term had no `status` (a NOT NULL column, so a save would error), and `academic_terms` had a unique key on (school, name), so the next year could never have its own Term I. `AcademicTermController` now takes `?year=` or the current year (`SiteHelper::getAcademicYear`, status 1); Add Term has an Academic year field (default current) and offers the school's own pattern (Term I to III, or Term 1 to 3) minus names the year already has (rule 17); a new term is `next`, or `last` when it has ended (Make current is still the only way to current). Names are unique per year in both requests and in the database (migration `2026_12_08_120000_make_academic_term_names_unique_per_year`: the new key is added before the old one is dropped, safe to run twice). Test: `tests/Feature/Setup/AdminTermsListAndAddTest.php`.

### 2026-12-08 — Report cards need released marks
With nothing released for a class and term, `StudentReportCardService::printableSetIds()` names every started set, so the admin learner card, the whole-class PDF and the class zip printed unreleased marks although the page says "Built from released marks only". New `StudentReportCardService::hasReleasedSet()` (the card's own release lookup, `EndOfTermCompositionLine::ownReports()`) now gates the admin learner preview and download, the admin class zip and `ClassReportCardDownload` (admin and class teacher whole-class PDF): with nothing released they go back with "No marks are released for this class and term yet." Once one set is released, the card already names released sets only. The teacher's per-learner preview is unchanged (the teacher preview may show pending sets, PR 3). Card tests that print now release their sitting first (`ReleasedExam::release`). Test: `tests/Feature/Reports/ReportCardsNeedReleasedMarksTest.php`.

### 2026-12-08 — Parent dashboard WhatsApp line promises only what is sent
The parent dashboard said a weekly attendance summary comes on WhatsApp, but nothing sends one (attendance goes out only when a parent asks). The line now reads "When your school sends them, released results and fee receipts come to …": results go out when the school releases them with WhatsApp on, and receipts after a SchoolPay payment. The design concept `docs/design/2026-11-demo/project/ParentDash.dc.html` still has the old sentence. Test: `ParentWebAuthShellTest::test_dashboard_whatsapp_line_promises_only_what_is_sent`.

### 2026-12-08 — Marks held by a release stay locked on Mark submissions
New `App\Services\Marks\SittingReleaseLock::holding()` finds a scheduled, sending or released release for a sitting (exam type and term) and class (or school-wide). `MarksSubmissionService::returnToTeacher()` and `reopen()` refuse held marks, and the admin Mark submissions list and detail pages show no Return or Reopen for them, only a link to the release. The one way to change held marks is the correction on the release (`MarksReleaseController::reopen`), which passes its release id to `reopen()` so that release stops holding them. Cancelling a schedule is still missing (#1468). Test: `tests/Feature/Marks/HeldMarksStayLockedTest.php`.

### 2026-12-08 — KLS numbers show for seeded learners, and the admin can edit one
The All students list and the class roster showed "—" for every seeded learner. The demo junior and senior seeders reserved a KLS number on the user (`users.registration_number`) but never stored it on the year's record (`student_academics.klassapp_student_id`), and both lists read only the record. The seeders now store it on both. The list (`PeopleListQuery`, and its search) and the roster fall back to the user's number, so existing data shows too. The admin Edit student form has a KLS number field with a fixed "KLS" prefix. It saves through `SimpleRosterForm::updateStudent`, which is the same path and rules as the teacher form. A school admin (usergroup 3 or 4) may change a given number; a teacher may only fill in a missing one. A number is refused when another student in any school has it (`StudentIdGeneratorService::isTakenByAnother`, the same uniqueness as generated numbers); before, the check covered only the school. Tests: `KlsNumberTypedOnStudentFormTest`.

### 2026-12-08 — Parent Marks page: division and aggregate are each sitting's own
`ParentPortalService::releasedResults()` took the division from the whole term's sheet (`termDivision()`), so a released Mid Term showed the division of an End of Term that was not released yet. Each exam group now gets `division` and `aggregate` from `sittingResult()`: `ResultsService::sheet()` with that sitting's `examTypeId`, and a group exists only for released exams. The family Marks partial (`portal/partials/family-marks`, parent and student) shows "Aggregate N" under the division. Test: `tests/Feature/Parent/ParentDivisionIsTheSittingsOwnTest.php`.

### 2026-12-08 — One name for the KLS number, typed as digits after a fixed "KLS"
Every screen that shows `users.registration_number` now calls it "KLS number" (owner decision 2026-12-08). Before, the same number had six names: Student number (student profile), KLS ID (formal and warm report cards), Admission No (member and teacher student pages), Registration Number (student edit, super-admin profile), Student ID (teacher attendance table) and Reg No (library cards). School Student ID, LIN and Board Registration Number are other numbers and keep their names. Student forms show "KLS" as a fixed prefix with "Type the number only. KLS is added for you."; validation stays digits only. `StudentIdGeneratorService::typedDigits()` removes spaces and a typed or pasted "KLS" before checking. `SimpleRosterForm::updateStudent` now saves a typed number as "KLS" plus the digits on the user, the profile and the year's `klassapp_student_id`. It refuses a number that is not 7 or 11 digits or belongs to another student, and never replaces a student's existing number. Before this change the teacher's student form could not be saved with the number it loaded, because "KLS…" failed the numeric check, and the update ignored the field. Tests: `KlsNumberLabelTest`, `KlsNumberTypedOnStudentFormTest`. The report card snapshot fixture was recaptured with only the label changed.

### 2026-12-08 — Add-holiday form says what happened; a class teacher can be picked from the list
**Holidays.** The add-holiday form (`academic/holiday/Create.vue`) reloads the page after every answer, because `bootstrap.js` sets `axios.defaults.validateStatus = null`, so every status counts as success. A refused save looked exactly like a good one, and the success text was lost in the reload. Without changing the bundle, the server now keeps the outcome for the reloaded page:
- `HolidaysController::store` flashes "N holiday(s) added.".
- `HolidayAddRequest::failedValidation` flashes "Nothing was saved. Row N: …", using the year's dates ("Choose a date in this academic year (02 Feb 2026 to 04 Dec 2026).").
- A form with no rows is refused ("Add at least one holiday.").

Locally, Laravel Boost's browser logger (dev only) posts between the save and the reload and uses up the flash. Set `BOOST_BROWSER_LOGS_WATCHER=false` to see the message locally.

**Class teacher.** Replacing a class teacher with an existing teacher needed their email and name typed in. The page's toggle script attached to the select before the app re-rendered the page, so it never ran on a change. It now listens on the document. The email sits with the new-teacher fields and is required only for a new teacher, on the server too (`required_without:existing_teacher_id`). A typed email for an existing teacher is still checked against them.

Tests: `HolidayFormSavesTest`, `ClassTeacherInviteControllerTest`.

### 2026-12-08 — Web log in takes an email or a phone number only
`AuthenticatesUsers::login()` no longer accepts a registration number or a name. `loginAccounts()` matches an email exactly; anything else must look like a phone number and is read with each school's `registration_country` (empty country counts as Uganda), so a local number finds accounts in its own school's country and a number with "+" finds it anywhere. Every account found costs one password check (none found costs one too), and the failed message is `auth.failed`, now "Those details don't match our records." When the password matches accounts in more than one school, the account ids wait in the session (`login.choose_school`, 10 minutes) and `/login/school` (`login.choose-school`) lists school and role; only the accounts whose password matched are listed, and nothing is shown before the password is right. Account-state messages and email verification still come after the choice (`finishLogin()`). Log in label "Email or phone number", lede "Use the email or phone number your school has for you." Tests: `tests/Feature/Auth/LogInWithEmailOrPhoneTest.php`. The parent and teacher app log ins are unchanged.

### 2026-12-08 — Classes page opens on the current year
After a promotion creates next year, the Classes page and a class roster opened on that newer year, which has no learners until it starts. Both now open on the school's current year (`academic_years.status = 1`, through `App\Support\ClassRosterYear`), falling back to the latest year only when none is current. A year chosen on the page (`?academic_year_id=`) is still kept. Test: `ClassRosterLivewireTest::test_J_classes_open_on_the_current_year_not_the_newest`.

### 2026-12-08 — New-look report card: school initials sit inside the round logo
On the progressive (new-look) report card the initials in the round logo printed below the circle and were cut off, because DomPDF ignores flex centring and `line-height` on the `.mono` div. The initials now sit in a one-cell table inside the circle (`.mono td`, 62px high, `vertical-align: middle`), which DomPDF centres. Black-and-white printing keeps them white. Test: `tests/Feature/Reports/NewLookCardMonogramTest.php` reads the PDF and checks that the initials and the school name share a baseline (within 6pt; it was 19.3pt off before). Before and after images: `docs/evidence/report-card-initials/`.

### 2026-12-07 — Landing PR D: FAQ, protocol, demo and footer from landing-d1
The last four sections are rebuilt from `screens/landing-d1` (stacked on PR C).
- **FAQ:** the heading and a sample WhatsApp chat (with "Illustrative of real product capability. Not sourced from a named school." word for word) beside a divider list. The list is native `<details name="faq">`, so one answer is open at a time with no JS; the first starts open.
- **Protocol:** three cards on the shared `.hs-card`. "Open Source" says the source is public under MIT and supported self-hosting opens after an independent security review. "MCP connectors" says Toshi connects to tools through MCP (KlassApp is an MCP client; Slack is the first connector, in testing).
- **Book a demo:** the same form, posting to `/demo-request` with the same field names, test ids, honeypot and sales mode, laid out as one column of form groups. The sample KPIs and Toshi line carry the honesty line.
- **Footer:** dark, with the dark dot ground (`.ledger-dots-dark-edge`/`-foot`, renamed from `trust-dots-*` so the trust band and the footer share them). The giant wordmark is gone. The logo is `public/images/landing/klassapp-horizontal-reversed.svg`, the same artwork as `klassapp-horizontal-transparent.svg` with its viewBox cropped to the mark (the original's padding made it render at a quarter of its height).
- **Removed:** `resources/css/landing.css` and its `vite.config.js` input (no Blade loaded it; a full `npm run build` passes without it), along with every old FAQ, protocol, demo, footer, community, mesh and mock-UI rule, and `.btn-ghost`, `.btn-dark` and `.btn-amber`. `hw-chat-head` became the shared `.chat-head`.
- **Meta, OG and Twitter descriptions:** "Admins work in Slack" became "Admins work in the dashboard (Slack is in testing)" (owner decision, 2026-12-07); the rest of the line is unchanged.
- **Copy rule:** every line must be true of the live product. "Teachers see only their own students" stays out until the scoping fix ships (see the follow-up list in the landing report). The full kept/changed/dropped list is in the PR body.

### 2026-12-04 — Landing PR C: Protocol Cores and What we address from landing-d1
Two sections are rebuilt from `screens/landing-d1` (stacked on PR B).
- **Protocol Cores:** the one dark band. Four pillars, each a `#1E293B` card with a small decorative picture, then the dashed amber Provable box with "Stated direction. Not a live feature yet." word for word. The Interoperable marks come from `partials/landing-tools-data.php`, so their states stay in step with the rest of the page.
- **What we address:** the header beside one shared `.ka-table` (Before / After). On phones each row becomes a card, with a down arrow between before and after. The honesty line "Illustrative of real product capability. Not sourced from a named school." is kept word for word.
- **Copy rule, as in PR B:** every line must be true of the live product. Dropped: "teachers see only their own classes", "from a single classroom to an entire district", "email, or Telegram", "results the moment marks are finalized" and "through any connected channel". "Scalable / Grows with your school" became "Managed / No server to run". The full kept/changed/dropped list is in the PR body.
- The old trust, pillar and compare-band CSS and markup are deleted (rule 51).

### 2026-12-08 — Parent Marks page: the table shows the term's latest sitting
The parent and student Marks page ordered a term's released sittings by exam id, so when End of Term's exams were made before Mid Term's, Mid Term counted as the latest: the table showed Mid Term while the chart also listed End of Term, and End of Term's marks sat under "Earlier released results". `ParentPortalService::releasedResults()` now orders a term's sittings by the exam type's place in `ExamTypeCatalog` (Beginning, Mid, End, End of Year), then by exam id. Test: `tests/Feature/Parent/ParentMarksLatestSittingTest.php`.

### 2026-12-08 — Toshi single-student attendance saves a valid session
`ToshiActionService::recordAttendance` wrote `session` as "morning", which the `attendances.session` enum (forenoon, afternoon) refuses, so every single-student mark from Toshi failed: the "mark … absent" one-shot, `RecordAttendanceTool`, and the service's own bulk path. New `ToshiActionService::attendanceSession()` maps morning, am and forenoon to forenoon, and afternoon and pm to afternoon. No session means forenoon, and an unknown word is refused. The write also finds the day's row with `whereDate`, because `date` is a datetime column, so recording a day twice changes the one row instead of adding a second. Test: `SingleAttendanceSessionTest` (5 tests, all fail without the fix). The older `ToshiE2EVerificationTest::confirm_yes_executes_pending_tool` passed throughout because it only checks that a message was shown.

### 2026-12-07 — One change-password page for every role
`/admin`, `/teacher`, `/student`, `/accountant` and `/receptionist` `/changepassword` now redirect (GET and POST) to `/account/password`, the account change-password screen. Deleted with them (rule 51): the five old views, the `ChangePassword` and `updateChangePassword` methods in the five role `UserProfileController`s, and the three `ChangePassword.vue` components with their `app.js` registrations. The superadmin change password (Livewire) is separate and unchanged. `OneChangePasswordPageTest`.

### 2026-12-07 — Make log in errors consistent
Web log in (`AuthenticatesUsers`) and the parent and teacher app log ins (`LoginRequest`, `TeacherLoginRequest`) check the password first. Until it matches, every failure reads the same ("That email and password don't match." on the web, "That phone number and password don't match." in the apps), and an unknown address or number costs the same one hash check as a wrong password. The suspended, exited, school and login-switch messages are shown only after the right password. Web log in still finds the account by exact email only, as before. `LogInErrorsAreConsistentTest`.

### 2026-12-07 — Remove the unused register view
`resources/views/auth/register.blade.php` is deleted: `RegisterController` renders `auth.preview.register`, and nothing else named the old view except a test, now pointed at the live view only (`RegistrationSwitchTest`).

### 2026-12-07 — Keep one attendance row per student and day in Toshi's class tool
`RecordBulkAttendanceTool` keeps one row per student, date and session (forenoon): it updates the existing row instead of adding a second, and takes the class from the student's enrolment in the current academic year (`attendances.date` is a datetime, so it matches with `whereDate`). A different mark already there (a teacher's "absent", say) is never changed silently: the confirm card names it, the card's arguments carry the marks it showed, and if the marks found at write time differ, Toshi asks again. The card now stores the names as given, not the resolved students, so pressing Confirm on a bulk card works (it failed before with "missing a name"). `BulkAttendanceOneRowPerDayTest`.

### 2026-12-07 — "You've logged out" page
Logging out now lands on `/logged-out` ("You've logged out", one Log in button, on `layouts/account`) instead of the landing page. `LoginController::loggedOut` flashes `logged_out` into the fresh session; without it `/logged-out` goes to log in, so the page shows once and a reload does not repeat it. The page is `no-store`. Copy from the account access notes, system pages, "Signed out". `LoggedOutPageTest`; `e2e/polish/account-access.spec.cjs` logs in and out for real when `KA_DEMO_EMAIL` and `KA_DEMO_PASSWORD` are set.

### 2026-12-07 — Register, school invite claim and superadmin forms use the one password rule
Sign-up (`RegisterRequest`), the school invite claim, the superadmin school admin form, the co-admin create, update and reset paths (`CoAdminService`, `Settings\CoAdmins`) and the superadmin change password now use `Password::defaults()` (at least 8 characters, not in a known breach). Superadmin forms that allowed 6 characters now need 8. Confirm fields on these forms are unchanged. Still on `min:8`: the API `ResetChangePasswordRequest`. `OnePasswordRuleFormsTest`.

### 2026-12-05 — PR 7: account access screens (Ledger)
Log in, forgot password (three steps), verify email (code and emailed link), change password (account card and the forced change after a temporary password), accept invite (teacher, co-admin, parent and student invites, and the teacher class-setup link) and the system pages (401, 403, 404, 419, 429, 500, 503, expired report link) now use one layout, `layouts/account.blade.php`, with its styles in one `acct-*` block in `resources/css/tailwind.css`. Built from the account access boards 11 to 30 (`_inbox/account-access-notes.md` is the copy source).
- Shared parts: `<x-button>` gains `loading` and `loading-label` (gap G6; the ring is `.ds-btn-spinner` in `public/css/dashboard-refresh.css`); `<x-form-group>` gains `autocomplete`, `inputmode`, `readonly`, `input-class`, an `aside` slot beside the label and `:reveal="true"` for the Show button (G1, G2), and passes other attributes to the input; new `x-account.form-error` (G5), `x-account.banner` and `x-account.google`. `.ds-form-error` is now #B91C1C at 14px everywhere (G5).
- Password rule (decision "One password rule everywhere"): `Password::defaults()` is at least 8 characters and `uncompromised()`, set in `AppServiceProvider`, with a 5 second limit on the breach check (it fails open and reports the error). No confirm field on the screens above. `tests/TestCase.php` binds a verifier that always passes, so tests never call the service; a test that needs a breached password binds its own.
- Reset and verify codes: a wrong code and an expired code now get different messages; only someone holding the latest code learns that it expired. On an expired code the main button sends a new one.
- Password reset (owner answers, 2026-12-04): a reset code works for 10 minutes (`PasswordResetCodeIssuer::MINUTES`) and stops working after 5 wrong tries (`PasswordResetCodeController::MAX_ATTEMPTS`). The first step always goes to the code page with no message, whether or not the address has an account and whether or not the email went out (the cause is logged). After a reset the person lands on "Password changed" (`/password/changed`) and is not logged in; every signed-in session ends (`AuthenticateSessionUnlessImpersonating` refuses a session holding the old password hash, and the remember token is replaced). `PasswordResetSessionsAndLimitsTest` covers all four.
- Every failed log in shows the one message "That email and password don't match." (`AuthenticatesUsers`).
- Log in label is "Email, phone or registration number" (the field accepts all three; a deviation from the board, passed to the designer). No "Remember me" on the screen.
- Deleted: the `/preview/*` auth and error routes, `auth/preview/{login,reset-*,verify-*,force-change-password}`, the unused `auth/login` (old), `auth/passwords/*`, `auth/verify`, `auth/force-change-password`, `account/password`, `errors/layout`, `errors/illustrated-layout`, `errors-preview/*`, and the auth-preview.css rules no remaining page uses.
Follow-ups: a "You've logged out" page (not built); a review of `SESSION_LIFETIME` for production (default 120 minutes; report only). Next agent: `auth-preview.css` stays until part two moves register, onboarding choice, school invite claim, early access and the staff form. Those, `RegisterRequest`, `SchoolInviteClaimController` and the superadmin Livewire password forms still have their own password rules.

### 2026-12-05 — Save the attendance status given
`ToshiActionService::ATTENDANCE_STATUS_VALUES` and `attendanceStatusValue()` are the one map from an attendance word (present, absent, late, excused, half-day, holiday) to the stored `attendance.status` value; the single and bulk Toshi attendance tools both use it, and the word is kept in `remarks`. `BulkAttendanceSavesEachStatusTest`.

### 2026-12-05 — Apply class access checks to teacher tools
Toshi's teacher student list and attendance tool use `ClassAccess` too: a teacher lists and marks students of their own classes, principals and vice principals cover the school. Attendance now stores the student's class when none is given. `TeacherToolsClassAccessTest`.

### 2026-12-05 — Tighten class access checks
`App\Services\ClassAccess` is the one place that decides which classes a signed-in person may see: admins and sub-admins, and teachers designated principal or vice principal, see every class of their school; other teachers see the classes they are class teacher of, head, or teach a subject in. The teacher class student list and class attendance pages use it. `TeacherClassPagesAccessTest`.

### 2026-12-05 — Remove unused imports: QuestionImport and the old promotion file import
Decided by Mucu (2026-12-04). `App\Imports\QuestionImport` had no caller. The old promotion file import (`POST admin/promotion/import`, `PromotionController::import`, `PromotionImportRequest`, `App\Imports\PromotionImport`) could not promote a learner who passed (it created a second `student_academics` row with the same pay number, which the unique index refuses); promotion goes through `StudentPromotionService` (`admin.students.promote`). The route is removed from `config/public_demo.php` and the lockdown doc; PR 8's `PromotionImportRoundTripTest` goes with the class. The import step of the old promotion form (`promotion/Create.vue`: file input, next year and next class selects) and the next-year lists in `PromotionController::index` that fed only that step are removed, so no button posts to the removed route. `UnusedImportsRemovedTest` checks the route is a 404, the classes are gone and no built asset posts to it. `LOGNAME_IMPORT_STUDENT_PROMOTION` stays so old activity log rows still read.

### 2026-12-05 — Fix: the manual add-holiday form saved nothing
`HolidaysController::store` left `events.batch` and `events.color` empty, which the table refuses, and its catch swallowed the error, so the form reported nothing and saved nothing (the same gap PR 8 fixed in the holiday import). Both paths now build the row with `Events::newHoliday()`, the one place that makes a holiday row (rule 40), and `store` rethrows instead of swallowing. `tests/Feature/Admin/HolidayFormSavesTest.php` fails without the fix and passes with it.

### 2026-12-04 — Landing PR A: nav, hero and trust strip from landing-d1
The announcement bar (green band), nav (horizontal logo, live labels, hamburger below 1000px), hero and trust strip are rebuilt from `screens/landing-d1`. The hero copy is still the agreed tagline and description, unchanged. The preview is one frame whose size follows the role (phone 280×500, admin 540×480 when the preview column is 680px or wider, and 330×420 below that). It has four role screens, tabs with a 5s fill, and Pause/Play; picking a tab or touching the frame stops auto-play, and reduced motion starts paused. Six tools sit either side of the frame, or below it in a narrow column. Their names and states come from one file, `resources/views/partials/landing-tools-data.php` (owner: never call a tool connected unless it works today). WhatsApp, Email and Calendar show plain; Slack shows "In testing", and SMS and Drive show "Planned". The background is the Ledger dot ground (literal pack values, because the landing does not load `tailwind.css`), with a few pixels of pointer parallax. Words sit on plain paper (owner): `.paper-under` puts a paper layer under the copy column and the trust strip that fades back into the dots 32px past the text (16px below 1312px, keeping an 8px dot margin at the page edge), and the preview labels get a paper halo. Deleted with it (rule 51): the vintage paper, deckle and depth layers, the device frame, the three-card deck and dots, the hero connector card, the dead legacy phone and chat CSS, `.btn-secondary`, the old hero-rotate JS and the old trust-strip CSS. The landing tests now assert the new contract.

### 2026-12-04 — Landing PR B: connectors, Toshi and How it works from landing-d1
Three sections are rebuilt from `screens/landing-d1` (stacked on PR A).
- **Connectors:** the copy and the tool row (`partials/landing-tools`, shared with the hero) sit beside a "Toshi · Connector Orchestration" ledger table (`.ka-table`, `.ka-badge`). On phones each row becomes a card.
- **Toshi:**
  - A chat demo: ask, Yes, done, one step every 2.2s while on screen. The markup ships the done state, which reduced motion keeps.
  - A CSS orbit (`partials/landing-toshi-tower`, `.tw-*`): tools on the inner ring, models on the outer ring, light out to the role pills. Below 1280px it is scaled with `zoom`.
  - Seven capabilities on hairlines.
  - On phones: a small ring, then lists of the connectors and models (the orbit stays hidden on phones).
- **How it works:**
  - One 1120×650 stage (`#howStage`, `.hw-*`): tools feed the KlassApp core and Toshi sits on top. JS scales it to the column. Phones crop it to the core and list the tools, roles and models below.
  - A "Runs on" row, then three role rows (01 Parent on WhatsApp, 02 Teacher on the dashboard, 03 Admin on the dashboard), with copy that is true of the live product.
  - The old real screenshots block is removed (owner, 2026-12-07): its markup, its section CSS and the three `public/images/landing/app-*.webp` captures, which showed pre-Ledger screens. The `x-landing.app-shot` component and its frame CSS are gone too (PR D pruned them); when fresh Ledger captures return, restore the component from git history.
- **Deleted (rule 51):** the SVG tower, the toshi cards and HITL box, all `toshi-visual` rules, the `ac-` tower and its JS, the how-step columns and their JS, the old orchestration panel and connector cards, and the PR-4 and de-box rules for these sections.
- **Shared pieces, one definition each:** `.role-pill`, `.model-pill`, `.btn-sm`, `.ka-badge.is-warn`, `.hs-kpi-icon.is-amber`, `.hs-kpis.is-3`.

- **Copy:** every line is true of the live product (owner): the board sets the layout and look, not the claims. Lines with no backing in the code were changed or dropped: Drive storage, SMS fallback, Slack alerts, pay links, weekly digest, term planning, absence follow-ups and the protocol paths. The full list with reasons is in the PR body.
- **Tool states:** what each tool can do today lives in one file, `partials/landing-tools-data.php`. Slack is "In testing"; SMS and Drive are "Planned". Change a state there and every tool list on the page follows.

Next agent: the How preview reuses the hero's `.hs-kpi`, `.hs-group`, `.hs-listrow` and `.hs-card`, and the Toshi chat bubbles (`.tc-msg`). Change those components, not copies.

### 2026-12-04 — PR 8: round-trip tests for the Excel imports and exports, and the import fixes they found
`tests/Feature/Excel/` writes a real xlsx (or downloads one), reads it back through the class under test and compares. Covered: `HolidaysImport`, `TeachersImport`, `PromotionImport`, `MarksTemplateExport` with its two sheets and `MarksSheetReader` (download the template, fill it, upload, confirm), and `SittingSheetExport` (admin and class-teacher downloads, the same file). Fixes, each with tests that fail without it:
- `HolidaysImport` saved nothing: `events.batch` and `events.color` were left empty, and the error was swallowed (the counter was also undefined). Dates typed as spreadsheet dates now keep their day.
- `TeachersImport` saved no teacher profile (the qualification went to `CreateTeacher` as a number, not a list), so the employee number was lost. Typed designations are mapped to the stored values ("Head Of Department" from the sample file becomes `head_of_the_department`; other text is kept under `others`). Phone numbers use the row's country or the school's, not a fixed default. A `dd()` in its error path is gone; errors reach the controller's import error message.
- `PromotionImport` looks a learner up in the signed-in school's current class only, and skips rows with no matching learner or a status other than P or F.
Next agent: a number stored as text in an xlsx (such as "100") reads back as a number; the marks importer already compares it as text.

### 2026-12-04 — PR 2: review marks (Ledger), approve or send back with a note
The class teacher's review of one submitted subject is rebuilt from the Ledger handoff (section 5) at `teacher/marks/approvals/{exam}` (`Teacher\MarkReviewController`, `MarkReviewSheet`, `teacher/marks/review.blade.php`). The marks are read-only with their grades (`GradingHelper::gradeForMark`, the one grade table), and the status line uses the marks sheet's counting rule (`MarkEntrySheet::build`), so approving changes no figure. Send back opens a required note; "Send back to …" stays disabled until the note has 10 characters (the server rule in `MarksSubmissionService::reason`), and the subject teacher sees the note on the marks sheet. The counts use the right plural ("1 of 4 subjects is approved", "2 of 4 subjects are approved"; the footer says "both" for two subjects). Approve and send back still post to `ExamMarksSubmissionController`, the one implementation for both roles; a class teacher's send back now returns to the list. The teacher list (`teacher/marks/approvals.blade.php`) is a Ledger list that links each subject to its review; its inline approve and send-back forms are deleted (rule 51). Before this, the teacher route rendered the admin submissions page inside the admin layout. The admin pages (`admin/marks/submissions`, `submission-detail`) are not in the handoff and are unchanged.

### 2026-12-04 — Fix: teacher Notices page showed nothing and its class filter was a 404
`Teacher\NoticeBoardController::list` used an undefined `$academic_year_id`, so the teacher Notices page always listed nothing, and `List.vue` asks `/teacher/notice/list` for the class filter, which had no route. The list now shows the current year's whole-school notices and those of the classes the teacher leads or teaches, with expired ones only when "Show Expired" is on, narrowed by class and by title search. The new `NoticeBoardController::classes` serves the filter. The dead first `/notice/show/list` route and `StandardsLinkController::showNotice` (overridden by the later route) are deleted. `TeacherNoticeListTest` fails without the fix (3 of 3) and passes with it.

### 2026-12-04 — PR 1: marks entry sheet (Ledger), each mark saves by itself
`teacher/marks/enter` is rebuilt from the Ledger handoff (section 3); the old card-list entry screen, its inline script and its `ka-entry-*`/`ka-marks-*` CSS in `public/css/ka-screen.css` are deleted (nursery ratings moved to `teacher/marks/enter-nursery`, unchanged in behaviour). One counting rule, `App\Services\Marks\MarkSheetCount` (saved, no mark, not saved yet, above 100, not entered; Total = saved marks, Average = Total ÷ every learner, half up once), drives the status line, row words and footer; `public/js/marks-entry.js` applies the same rule while typing. `MarkEntrySheet` builds the page; `MarkEntryController` saves one learner's mark (`POST teacher/exam/{exam}/marks/learner/{student}`) with the value the browser last saw (`base`): a different stored value returns 409 with both marks and the row asks which to keep (D14). Every change is in `activity_log` (`marks` / `mark.saved`) for "See history". "No mark" (a dash) is stored as an absent row, so reports still print ABS. Offline marks are kept in localStorage under `ka-marks:{school}:{exam}:{user}` and sent in order when the browser is online. Routine entry sends admins `MarksUpdated` once per exam per 30 minutes (a correction after a reopen still sends every time), not one WhatsApp per mark. Submit now returns to the sheet in its locked state. Another school's exam is a 404 on the new routes.
Next agent: the bulk `teacher.exam.marks.save` route stays for nursery ratings and the import flow. Browser spec `e2e/polish/marks-entry.spec.cjs` (keyboard, 157, offline across a reload, conflict from a second browser context); Playwright's own browsers were missing on this machine, so it runs with `PW_CHANNEL=chrome`.

### 2026-12-04 — PR 0c: in-content links swap in place; Toshi state survives a swap
Every internal link in the teacher shell now swaps through `Livewire.navigate`, not only the sidebar. One central handler, `public/js/ledger-content-navigate.js`, loaded once in `<head>` (shell only): a click on any `a[href]` that no page handler has already taken is swapped unless a rule in its `EXCLUSIONS` list matches, and each rule carries its reason: another tab or window, `download`, `data-no-swap="<reason>"` on the link, non-web links, external sites, same-page anchors and bare `#` links (Vue buttons), paths outside `/teacher/`, and file responses (`download`, `pdf`, `export`, `print`, `template`, `preview` segments, file extensions). To exclude a link, add `data-no-swap` with its reason or a rule with its reason; never exclude silently. Forms are untouched (the handler only sees link clicks); logout is a form.
Found by the click-through and fixed here (both were on main since PR 0b): (1) Livewire copies the new page's `<html>` attributes on a swap, which removed `toshi-collapsed` / `ka-toshi-docked` and `--toshi-w` set by the head prepaint. After every swap Toshi docked open at 400px and the sidebar fell to the 64px rail at 1024. `public/js/ledger-swap-state.js` records them on `livewire:navigating` and restores them in `onSwap` (before paint; back button too). (2) In the rail, the stacked bell and avatar (108px) overflowed the footer's 96px cap; clicking the clipped avatar scrolled the footer and the sidebar-scroll handler closed the account menu just opened. The rail footer now lifts the cap, like the collapsed sidebar. Also: the phone drawer closes (scrim, `ka-drawer-open`, aria, inert) when the window widens past 768 (`custom.js`). (3) A page swapped in runs its body scripts again, but `DOMContentLoaded` and `load` never fire: marks entry, the attendance register and `partials/ka-screen` sat inert after a swap (157 showed "Saved"). Page scripts now start with `window.kaOnPageReady(fn)` (inline in `layouts/app.blade.php`: on a full load it waits for `DOMContentLoaded`, on a swap for `livewire:navigated`, after `app.js` has mounted Vue on the new `#app`) and remove their `document`/`window` listeners with `window.kaOnPageLeave(fn)`. `LedgerShellTest` fails if a teacher-reachable view waits for a page-load event without a `document.readyState` fallback. (4) At 390, opening the phone drawer marked every body child `inert`, including the `<script data-navigate-once>` for Livewire. Livewire decides whether to re-run a body script by hashing its tag, so on the next swap it ran Livewire a second time; `Livewire.navigate` was then undefined and every later link was a full load. The drawer now leaves non-rendered elements (script, style, link, meta, template, noscript) alone (`custom.js`); `e2e/polish/ledger-drawer-swap.spec.cjs` covers it.
Evidence: a Chrome click-through as the demo teacher (dashboard links and all 12 nav pages plus a link on each, at 1440, 1024 and 390; 110 moves) went from 54 full page loads on main to 0, with the account menu, collapse, palette and Toshi (same element, same open or closed state) checked after every swap. Browser specs: `ledger-content-navigate`, `ledger-swap-state`, `ledger-page-scripts` and `ledger-drawer-swap` (real Livewire swap), `ledger-nav-hit-area` (rail footer), each red without its fix. The 12 nav pages and a content link on each render the same swapped in as fully loaded (21 pages compared). Seen, not fixed (also on main): the Notices list requests `/teacher/notice/list`, which has no route, so the page loads with no list; at 390 one Notices filter icon sits off-screen.

### 2026-12-03 — PR 0b: swap-safe chrome; wire:navigate on for the teacher shell (#1439, merged as a4d93722)
Resolves the wire:navigate spike below. `LEDGER_WIRE_NAVIGATE` and `config/ledger.php` are deleted (no switch; `NoDesignFlagTest` keeps it out) and the teacher nav links always carry `wire:navigate`. The three inline blocks in `layouts/partials/navigation.blade.php` (collapse, rail tooltip, collapsed-rail flyouts) and the `link-request-count` listener in `sidebar-footer.blade.php` now bind their `document` listeners once (`window.__kaCollapseBound`, `__kaRailTipAttach`, `__kaFlyoutsBound`, `__kaLinkRequestBound`) and re-apply state on `livewire:navigated` (collapsed class, tooltip re-attached to the new body, flyout timers cleared). The Ctrl K label no longer waits for `DOMContentLoaded`. The command palette sits under `@persist('command-palette')` in the shell; re-created on a swap, Alpine booted it before its Livewire component (`entangle`/`isOpen` errors). Measured with a script in Chrome: 4 page moves per width give 0 document requests (main: 5, 5, 4 at 1440, 1024, 390), no page errors, Toshi and the palette stay the same element. The shared collapse script still treats 761px as the phone cut-off while `ledger-shell.css` uses 768px; at 761 to 767px the body gets `sidebar-collapsed` while the shell shows the phone drawer. Checked at 765: the drawer still opens 300px wide with labels, so nothing visible breaks. The script is shared by every role, so aligning it to 768 is left for a later PR. Links inside page content are still plain links (full load) until each screen's PR adds `wire:navigate`.
Also in this PR: (1) the dot background was defined in PR 0 (`.ledger-page` in `tailwind.css`) but never applied; the teacher backdrop (`.dashboard-content-area`) now carries `ledger-page`, and `ledger-shell.css` restates the dots with `!important` because `dashboard-refresh.css` clears the image with a `background` shorthand marked `!important`. (2) Each nav link now fills its row (it was sized to its label, 104 to 161px in a 248px row, and 28px in the 64px rail), and the hover tint moved from the row to the link, so the highlighted area is the click target; a click on the row beside the label used to do nothing. Browser check: `node e2e/polish/ledger-nav-hit-area.spec.cjs` (1440, 1024 rail, 390 drawer; real shell CSS). Seen, not fixed: opening the phone drawer and then widening the window past 768 leaves `ka-drawer-open` and the scrim over the page.

### 2026-12-03 — Tests with a fixed 2026 school calendar pin the clock
The full suite was run with the clock faked to 2026-12-05, 2026-12-19 and 2027-02-01 (a local PHPUnit extension calling `Carbon::setTestNow` before every test; not committed). Three tests depended on the real date, because their fixtures describe the 2026 year (Term 3 ends 2026-12-18) while the code under test reads `now()`: `StudentProfileRoutesTest::test_posting_attendance_saves_the_day_with_its_comment` (fails from 2026-12-19), `AccountantFeeBalanceTest::test_recording_a_payment_updates_the_balance_and_shows_the_saved_indicator` (from 2027-01-01) and `FamilyPortalDesignTest::test_attendance_counts_a_morning_and_afternoon_as_one_day` (by 2027-02-01). New `Tests\Support\FixedSchoolDate` pins the clock to 2026-11-16 09:00 Kampala; `StudentProfileFixture`, `AccountantFeeBalanceTest` and `ParentStudentPortalFixesTest` use it. New fixtures with fixed dates should use it too. Not date bugs: 23 upload tests and 2 object-storage tests fail only because faking the PHP clock leaves file times and the AWS signer on the real clock (Livewire expires temporary uploads after 24 hours; presigned URLs are limited to 7 days), and `ProgressiveHeadingsTest::test_two_counting_sets_keep_the_weighted_combined_total` failed once in a full run but passes alone at every date (order-dependent; for the flaky-test work).

### 2026-12-03 — Tests use the array cache; fixed school phone in ReportCardReleasedSetsTest
`phpunit.xml` now forces `CACHE_STORE=array`, so every test starts with an empty cache; the file store kept entries between tests on the same process. `ReportCardReleasedSetsTest` creates its school with a fixed phone instead of a random one, so a run cannot collide with another fixture. `tests/CreatesApplication.php` still points the file store at a per-worker directory for any code that asks for it by name.

### 2026-12-03 — Cached class lists and the year-view choice are keyed by school
Every `Cache::` call in `app/` and `resources/` was checked for a key without the school. Two held one school's data under a key another school could hit: the admin "view another academic year" choice (`academic_year`, one key for all schools; now `SiteHelper::academicYearOverrideKey($schoolId)`), and the class student list and count (`class_students_`, `class_student_count`, keyed by class id only; now school, year and class). `UserObserver` forgets the new keys. `tests/Feature/Cache/SchoolScopedCacheKeysTest` (two schools) fails without the change. Keys left global on purpose: reference lists (countries, cities, qualifications, designations, blood groups and similar fixed lists), the superadmin platform totals, the scheduler heartbeat, and tokens or nonces that are random or checked against the user. Not fixed here (stale, not a leak): `StandardLinkObserver` and `UserObserver` still forget the old `standardLink{school}` key, while the list is cached as `standardLinkList{school}_{year}`.
### 2026-12-03 — Repo PR 3: Nova, Mix output, dead landing and video pages deleted
Deleted the unused Nova admin (`app/Nova`, `NovaServiceProvider`, `config/nova*.php`, `resources/views/vendor/nova*` including `nova-impersonate/reverse.blade.php`, `public/vendor/nova`, the `nova-components` npm scripts): the package is not installed and the provider was commented out. Deleted Mix output that nothing loads (`public/mix-manifest.json`, `public/js/app.js`, `601.js`, `public/css/tailwind.css`, `public/css/landing.css` and maps), the unrouted video pages (`pages/video/*`, `layouts/video.blade.php`, commented routes) and the unrouted landing pages (`landing`, `landing2`, `welcome`, `pricing` and `PricingController`; `/landing`, `/landing2` and `/pricing` still redirect). Kept: `public/css/app.css`, which `layouts/admission.blade.php` still loads (the live admission form); moving that page to the Vite `app.scss` entry needs a browser check and is a follow-up. Impersonation itself is unaffected (it uses `ImpersonateController`, not Nova).

### 2026-12-03 — Repo hygiene 2: one-off scripts archived
Part 3 PR 2. Created `docs/archive/scripts/` (34 files: the 19 droplet-era `scripts/_*` diagnostics, `provision-evolution.sh`, `check-133-students.php`, `deploy-manual.sh`, the 10 `live-verify-*.mjs`, the two `generate-pitch-*`) and `e2e/archive/` (72 one-off `*-verify.cjs`, `task1-smoke*`, `landing-*`, `wizard-*`, `mobile-audit-*`, `role-crawl.mjs`, `ui-polish-capture.js`). Moved with `git mv`, content untouched, each folder has a README; nothing deleted. Nothing outside the moved files referenced them except AGENTS.md (the "do not run deploy-manual.sh" line now points at the new path). Playwright still lists the same 31 tests (no moved file is a spec). `docs/archive/` is already denied by `DocsController`. `scripts/` now holds only live tooling plus a few WhatsApp/verify PHP helpers not covered by the proposal (left for a later decision).

### 2026-12-03 — Fix: platform:create-admin printed a password that could differ from the stored hash
`Str::password(20)` can contain `<` and `>`; the Symfony console read `<...>` in the printed line as a style tag and stripped it (about 1 in 200 runs), so the shown one-time password did not match the hash. `CreatePlatformAdminCommand` now prints `OutputFormatter::escape($plain)`, and the password comes from a protected `generatePassword()` so a test can fix it. New test `test_the_printed_password_matches_the_stored_hash_when_it_contains_console_style_tags` uses `pW9<info>Zk<fg=red>3q\` and fails without the escape. This was the cause of the flaky `CreatePlatformAdminCommandTest`. Any other command that prints generated or user-supplied text with `line()`/`info()` should escape it the same way.

### 2026-12-03 — PR 0a: no design flag; old teacher sidebar CSS deleted (#1433, merged as 537ac8e0)
`DASHBOARD_LEDGER_ENABLED` and `dashboard.ledger_enabled` removed; `config/dashboard.php` is `[]` again and the deploy checklist row is gone. The teacher layout always renders the Ledger shell (`TeacherLayoutRendersLedgerShellTest`); `NoDesignFlagTest` keeps both retired flags out. The `.teacher-sidebar` rules in `adminstyle.scss`, `dashboard-refresh.css` and legacy `public/css/app.css` are deleted and the teacher sidebar no longer has that class; the one rule still needed (clear the shared admin row tint) lives in `ledger-shell.css`. Computed sidebar styles unchanged at 1440, 1024 and 390. AGENTS rule 51 rewritten: no design flags. `LEDGER_WIRE_NAVIGATE` stays (default off) until PR 0b.

### 2026-12-03 — PR 0 design foundation: Ledger tokens, teacher shell, Toshi dock (#1429, merged as e8990a84)
Tokens in `resources/css/tailwind.css` (`@theme inline`, `--ledger-*`). The teacher layout opts into the shell with `@section('shell-class','ledger-shell')`, but only while `DASHBOARD_LEDGER_ENABLED` is on (default off); off, every role's HTML matches main (`LedgerGatingTest`). `public/css/ledger-shell.css` loads only in the shell; phone breakpoint is 768px. Toshi is resident under Livewire `@persist` and docks beside the page. `wire:navigate` is a teacher-only spike, off by default (`LEDGER_WIRE_NAVIGATE=false`); see the next entry. `DisplayName::proper()` keeps ordinals lowercase; class codes never go through it. `public/build` is tracked: after a rebase take main's copy and rebuild.

### 2026-12-03 — wire:navigate spike result and the `data-navigate-once` open question (#1429)
With the shell on and `LEDGER_WIRE_NAVIGATE=true`, checked in a real browser at 1440 and 390: Toshi persists, jQuery and the Vue root survive, the phone drawer and the account menu work after a swap, and a page with its own inline script (Homework) works. Broken after a swap: (1) the sidebar collapse toggle, because the inline `@push('scripts')` block in `layouts/partials/navigation.blade.php` runs again on every swap and adds another `document` click listener, so each click toggles twice; (2) the command palette (Livewire UI Spotlight, Alpine) logs `entangle`/`isOpen` errors on the phone after a swap. `sidebar-footer` and `command-palette` partials add `document` listeners the same way. So the default stays off, and making those chrome scripts swap-safe (listen once, re-apply state on `livewire:navigated`) is the work before turning it on.
Open question: an earlier test seemed to show `data-navigate-once` scripts (jQuery, `custom.js`) re-running on a swap. A clean re-test did not reproduce it: with jQuery and `custom.js` in `<body>` marked `data-navigate-once`, no script was re-fetched on a swap (request log), and Livewire's own check (hash of the old body's script tags) is correct. The earlier result was probably a full page load (links inside page content are not `wire:navigate`) read as a swap; not proven. jQuery and `custom.js` stay in `<head>` under navigate as a precaution, not as a proven fix.

### 2026-12-03 — Repo hygiene 1: ignore rules, local paths, dead design views
Part 3 PR 1 of `_inbox/repo-structure-proposal.md`. `.gitignore`: `!.env.example` added (`.env.*` was hiding it) and the stale `/landing-page-content.md` line removed (`/knowledge.md` was already gone). Replaced `/Users/mac/...` paths in live files (`.devin` phpstorm skill, the three `e2e/polish` specs now resolve Playwright from the repo, `docs/dev/report-cards-handoff.md`); archives and one-off scripts keep theirs until they move. Deleted four views with no references (`<x-dv2-kpi>`, `teacher/marks/view2`, `admin/marks/results-table`, `layouts/partials/main-navigation`) and the two tests that only rendered `<x-dv2-kpi>`. The inventory's "`.ds-btn` redefinitions" turned out to be parent-scoped touch-target sizing (`.ka-sheet-actions .ds-btn`, `.sp-actions .ds-btn`), not redefinitions of the base class, so nothing changed there. `report-templates/mark-text` is NOT dead (`SchoolExamSetReportScreenTest` renders it) and stays for the design session.

### 2026-12-03 — Root CLAUDE.md imports AGENTS.md
Added a tracked two-line `CLAUDE.md` (`@AGENTS.md` plus a pointer to the live `knowledge.md` headings) so Claude Code loads the rules automatically; AGENTS.md stays the only rules file. `CLAUDE.md` is no longer in `.gitignore` and the AGENTS.md root-audit table says so. Next agent: do not put rules in `CLAUDE.md`, and do not commit a Boost-generated block into it. Found while checking the tool folders: `.cursor/rules/knowledge-session-log.mdc` still describes the old "Session Log + PR/merge logging" wording and points at "Session workflow" rather than rule 50 (reported, not changed). The same PR adds AGENTS.md rule 51, "No second version of a design component" (a PR adopting the new design deletes the old version it replaces in the same PR; flagged rollouts name the later deleting PR here; print/PDF templates keep their inline CSS), from `_inbox/design-duplicates-inventory.md`.

### 2026-12-03 — knowledge.md reset into a live file plus monthly archives
The 2 MB, 14,900-line file is now a live file. Everything older than ~30 days (and every earlier "Current Status" block) moved unedited to `docs/archive/knowledge/2026-06.md` through `2026-11.md`. `DocsController` refuses to serve `docs/archive/` (covered by a test), so the archive is not published on the docs site. The superadmin audit and the test-credentials table were removed from this public file and kept privately. `.gitignore` no longer lists `/knowledge.md`. Next agent: keep every heading cited by AGENTS.md, docs, code comments and CI (listed in the PR that made this change); add one entry per merged PR, as above. A separate commit in the same PR adds a PR-template checkbox and a CI check (`.github/workflows/knowledge-check.yml`, `scripts/check-knowledge-update.sh`) that fails a PR touching `app/` or `resources/` with neither a `knowledge.md` change nor a description line starting with "No knowledge change".

Entries below were carried over from the previous file unchanged, apart from the merged markers from #1427.

## Session note — 2026-12-02 — merged PR catch-up (Nov 19 – Dec 1)

Twelve PRs plus three display-polish fixes merged to `main` between the last knowledge.md update
(`cbcb450f`, 2026-11-19) and this entry. Brief note per PR; none were logged before.

**#1369** `fix/report-card-released-sets` — Released report cards list only exam sets whose
`contributes_to_report_total` flag is on and that have been released. Sets that are submitted or
approved but not released are hidden on the student portal; the total and position use only
released sets.

**#1371** `fix/student-marks-phone` — The student marks detail page renders without horizontal
overflow at 375 px. Columns reflow to a stacked layout and the grade badge does not break out of
the card.

**#1372** `fix/student-marks-agree` — Marks on the student portal, the grid, and the report card
now agree end-to-end. Root cause: the portal was reading `marks.marks` directly while the grid
read the rounded display value. The portal now uses the same rounding path.

**#1373** `fix/overview-core-aggregate` — The marks-overview aggregate counts only the four core
subjects, matching how the report-card total is computed. Non-core (elective) subjects no longer
inflate the class average.

**#1374** `fix/report-cards-class-picker` — The report-cards admin screen shows a class picker
unconditionally, even for a school with one class. Previously the picker was hidden when there
was exactly one class, which broke keyboard navigation and confused mobile users.

**#1375** `fix/whole-printed-marks` — Printed mark-sheet cells show whole integers (not decimals).
The column total is the Excel SUM of those integer cells so it agrees with what the teacher sees
on screen.

**#1384** `fix/nav-active-and-release-agg` — Sidebar active-state uses the most-specific URL match
(avoids lighting up a parent item when a child route is open). The marks-release sheet includes
the class aggregate and division columns.

**#1386** `fix/parent-school-name-and-single-highlight` — The parent-portal child selector shows
the school name under each child's name (important for multi-school families). The sidebar shows
exactly one highlighted item at a time.

**#1390** `fix/dashboard-release-counting` — Three release-counting bugs in the dashboard tile
(over-counting across schools, double-counting streams, off-by-one on partially released exams).

**#1395** `feat/onboarding-canonical-steps` — The Toshi scripted-onboarding step list and the
onboarding registry are derived from a single canonical step definition. Adding or removing a step
changes only one place; the scripted flow, the wizard, and the progress tracker stay in sync.

**#1396** `feat/onboarding-write-layer` — Onboarding save calls go through one explicit write layer
with typed confirmations and a DPA (Data Processing Agreement) gate. Schools cannot advance past
the DPA screen without accepting it; the acceptance is recorded in `school_details`.

**#1397** `feat/parents-guardian-link` — Importing a CSV of parents links each guardian to the
named learner instead of creating a standalone parent account with no children. The import
validates that the learner exists in the school before creating the link.

**#1401** `fix/fresh-db-cache-bootstrap` — On a fresh database install with `CACHE_STORE=database`
the app now creates the `cache` and `cache_locks` tables via a startup check instead of crashing.
Affects local dev and Cloud preview environments where the schema is empty on first boot.

**#1418** `fix/display-name-nav-exams` — Sentence case applied to sidebar labels; exam list
pagination fixed; `DisplayName::proper()` introduced for consistent name capitalisation across
the app.

**#1420** `fix/worst-screens` — School-admin exams table layout and teacher dashboard layout
improvements on the worst-performing screens identified by the design audit.

**#1421** `fix/display-name` — `DisplayName::proper()` guards single-letter possessives against
apostrophe capitalisation (e.g. "O's" instead of "O'S").

**#1422 (merged 2026-12-02)** `fix/drawer-no-logo` — Removes the dark horizontal logo from the hamburger
drawer on all roles. The `klassapp-horizontal-dark.svg` has a baked-in dark background that
clashes with the cream drawer. The drawer head now shows only the ✕ close button, right-aligned.

**#1423 (merged 2026-12-02)** `fix/display-name-tap-targets` — Proper-case names and subject labels in
teacher views (marks entry h2, attendance register, subject-averages tile) via `DisplayName::proper()`.
Tap targets widened to 44 px on mobile: hamburger trigger, command-palette button, notification
bell, sidebar collapse button.

**#1424 (merged 2026-12-02)** `fix/marks-release-scheduled-date` — Adds `Carbon::setTestNow('2026-11-30 06:00:00')`
in setUp and matching tearDown to three marks-release test files
(`MarksPhase6WhoMayReleaseTest`, `MarksPhase6PastSittingTest`, `ReleaseRequiresApprovalTest`).
Fixes six tests that hardcode `scheduled_for = '2026-12-01T09:00'`; without the freeze those
tests fail on any date after 2026-12-01.

**#1368 (merged 2026-12-02)** `chore/stack-upgrade` — Bumps `laravel/framework` 13.42 →
13.44.1. The upgrade required no application code changes — the one incompatibility found in
testing (AuditsMcpToolCalls signature mismatch with the new MCP `Client::callTool`) was already
resolved on `main` by `584cb5f2` (Update Laravel AI 1.4.0 + Laravel MCP 1.2.0) before the
upgrade branch was rebased. Full suite on the rebased branch (HEAD `a7181400` on main `42c7ddea`; re-rebased to `834e5b4e` on `be0a8bef` 2026-12-02):
3970 passed, 6 failed, 2 risky, 5 incomplete, 5 skipped — 42 454 assertions, 2350 s.
The 6 failures were the date-dependent marks-release tests fixed by #1424 (now merged); none were
caused by the framework upgrade. After rebasing onto `be0a8bef` (which includes #1424), those 6 failures no longer appear on `chore/stack-upgrade`. `AgentToshiSlackApprovalTest` and `MarksImportViewsTest`
both pass. Rebased branch force-pushed to remote 2026-12-02. Merged 2026-12-02T23:56:45Z. Note: the squash commit title on main reads "Draft: PHP 8.4, Laravel 13.42, and Laravel AI 1.4" — the actual framework version shipped is 13.44.1.

## Session note — 2026-12-01 — merged PR catch-up (Nov 19 – Dec 1)

Twelve PRs merged to `main` between the last knowledge.md update (cbcb450f, 2026-11-19) and
this session. Brief entry per PR; none were logged before.

**#1369** `fix/report-card-released-sets` — A released report card lists only exam sets whose
`contributes_to_report_total` flag is on and that have been released. Sets that are submitted or
approved but not yet released are hidden on the student portal; the total and position use only
the released sets.

**#1371** `fix/student-marks-phone` — The student marks detail page renders without horizontal
overflow at 375 px. Columns reflow to a stacked layout and the grade badge does not break out of
the card.

**#1372** `fix/student-marks-agree` — Marks on the student portal, the grid, and the report card
now agree end-to-end. Root cause: the portal was reading `marks.marks` directly while the grid
read the rounded display value. The portal now uses the same rounding path.

**#1373** `fix/overview-core-aggregate` — The marks-overview aggregate (the number shown in the
class tile) counts only the four core subjects, matching how the report-card total is computed.
Non-core (elective) subjects no longer inflate the class average.

**#1374** `fix/report-cards-class-picker` — The report-cards admin screen shows a class picker
unconditionally, even for a school with one class. Previously the picker was hidden when there
was exactly one class, which broke keyboard navigation and confused mobile users.

**#1375** `fix/whole-printed-marks` — Printed mark-sheet cells show whole integers (not decimals).
The column total is the Excel SUM of those integer cells so it agrees with what the teacher sees on
screen.

**#1384** `fix/nav-active-and-release-agg` — Sidebar active-state uses the most-specific URL match
(avoids lighting up a parent item when a child route is open). The marks-release sheet now includes
the class aggregate and division columns.

**#1386** `fix/parent-school-name-and-single-highlight` — The parent-portal child selector shows
the school name under each child's name (important for multi-school families). The sidebar shows
exactly one highlighted item at a time.

**#1395** `feat/onboarding-canonical-steps` — The Toshi scripted-onboarding step list and the
onboarding registry are derived from a single canonical step definition rather than being
maintained separately. Adding or removing a step changes only one place; the scripted flow, the
wizard, and the progress tracker stay in sync.

**#1396** `feat/onboarding-write-layer` — Onboarding save calls go through one explicit write
layer with typed confirmations and a DPA (Data Processing Agreement) gate. Schools cannot advance
past the DPA screen without accepting it; the acceptance is recorded in `school_details`.

**#1397** `feat/parents-guardian-link` — Importing a CSV of parents links each guardian to the
named learner instead of creating a standalone parent account with no children. The import
validates that the learner exists in the school before creating the link.

**#1401** `fix/fresh-db-cache-bootstrap` — On a fresh database install with `CACHE_STORE=database`
the app now creates the `cache` and `cache_locks` tables via a startup check instead of crashing.
Affects local dev and Cloud preview environments where the schema is empty on first boot.

## Session: 2026-11-19 — Marks-to-report script: real-browser findings on #1325

A local, fresh-checkout, real-browser walkthrough (`npm run build`, demo seed, `artisan serve`, Chrome, real clicks — not staging) of the full marks → report flow on `169c092c`, written up step-by-step so a presenter or a new user can follow it without guessing. Full script with routes, exact on-screen text, and screenshots: `evidence/marks-to-report-script.md` (local to that run, not in this repo).

**Navigation fix needed — the sidebar sends people to the wrong "Grading" screen.** "Exams and reports → Grading" opens `/admin/grades`, the older band-by-band "Grading System" table (D1–F9, the 90–94 → 2-point primary band — both real, just not what most people are looking for here). The actual progressive-report presets, the live example, and "Try a mark / Try an aggregate" from #1325 live on a *different* screen, **Report cards → "Progressive report rules"** (`/admin/reports/cards/progressive-rules`), reached through a different sidebar path entirely. Two screens with overlapping names and no cross-link between them is a real usability problem, not just a docs typo — anyone exploring the sidebar on their own has no way to know "Progressive report rules" is where the settings they want actually are. **Suggested fix for whoever picks this up:** either rename one of the two screens so they're not both plausibly "the grading settings," or add a link from `/admin/grades` to the progressive-rules screen (and back). Not fixed here — this entry is the record of the problem, not the patch.

**Two new bugs found by clicking, not just reading code:**
- **Release form isn't school-scoped at the GET level.** `MarksReleaseController`'s release-form route accepts another school's `exam_id` in the URL and returns 200 with an empty scope ("Release this exam marks to 0 classes") instead of 404. The POST that actually performs a release is correctly scoped (confirmed 404 on actual cross-school release and release-record requests) — only the form's own GET is the gap. Low severity (nothing but an empty count is exposed), but it's exactly the pattern standing rule #41 exists to catch, and it should get the same scoping as the POST.
- **Bulk-approve shows "Approve 0 subjects" after checking rows.** On Mark submissions, ticking the checkboxes for submitted subjects doesn't update the bulk-approve button's count — it stays at "Approve 0 subjects" even with rows checked. Looks broken to a real user; needs a look at whatever wires the checkbox state to the button label.

**Confirmed working, no issues, with real evidence:** per-school progressive/set-based report toggle; whole-school exam-set creation, idempotent ("192 exams created, 104 already existed for Term III"); ABS toggle and the over-100 warning on marks entry; save-draft/submit/approve; the combined mark sheet's columns; PDF generation (one student: 2pp/671KB; a 20-student class: 717KB/20pp with exactly 2 embedded font files, confirming fonts embed once, not per student); the selective-parent-release picker is real and labeled "Only the people I choose" with sub-copy "Only the people you choose are told. The rest of the class is not.," selectable per learner and per parent.

**The #1325 catch-up entry's 403-vs-404 flag (above) is now independently reproduced**, not just inferred from code: `combined-marksheet` and `generation/{id}/download` both return 403 on another school's id while every other report-card entry point 404s.

**Other real findings, documented, not worked around:** "Try a mark" on `/admin/reports/cards/progressive-rules` says "92 is not in any band" at the default class level (a banding config gap, not a crash); the teacher's exam list shows "Term II" while the school's current term is Term III (a stale/mismatched default somewhere in that query); release requires every subject of the exam to be approved first, which the walkthrough docs' flow (and this session's earlier presenter script) didn't account for — worth adding as an explicit step rather than something people discover by trial and error.

**Environment note for whoever runs this next:** a fresh local seed only produces two demo schools, ids **1** and **2** (classes Baby Class–P.7), not the ids 38/39 that `docs/ops/demo-walkthrough.md` and the Nov 12 run sheet assume — those ids are staging-specific. Don't treat a local id mismatch as a seeder bug.

## Session: 2026-11-04 to 2026-11-17 — Catch-up entry: 125 commits logged in one pass (process gap, not a technical failure)

**Why this entry exists:** this file was last touched 2026-11-05 (commit `d7702a1d`, "Merge PR #1271 into integration rehearsal"). 125 commits landed on `main` after that with no Session Log entries and no Current Status updates — 13 days of real, shipped work this file didn't reflect. No reverts, no permission errors, nothing broken; a normal working repo. This is a discipline gap (rule #20 lapsed), not a technical one. Reconstructed from `git log d7702a1d..169c092c` and cross-checked PR-by-PR against the GitHub API (rule #21) on 2026-11-18.

### 1. Student profile + report cards rebuilt to the demo design (Nov 4, [#1274](https://github.com/KlassApp-Foundation/KlassApp/pull/1274) — MERGED `c794ac07`, 2026-11-09)
Student profile page rebuilt to the demo design (actions, dialogs, tabs, empty/error states); Mark-as-paid records the full outstanding term balance; student photo upload/replace/remove; report cards class screen shows released marks only, with positions, per-student PDF, class PDF states, and a phone filters sheet. Styles moved to stylesheets, handlers delegated (Vue root layout), dialogs centered.

### 2. Parent and student portals (Nov 4–5, [#1266](https://github.com/KlassApp-Foundation/KlassApp/pull/1266) — MERGED `b3bfc23f`, 2026-11-09)
Dashboard cards for Marks, Attendance and Fees, reading `ParentPortalService` released results only. Attendance shown as whole/half days (`4½ days present`, etc.), matched on the student dashboard and the teacher week chart. This is what the 2026-11-05 "parent and student portals (page 9, draft)" note above was describing before it merged — see the correction added to that note.

### 3. Nov 5 integration rehearsal + Monday release (#1285)
Four PRs merged into an "integration rehearsal" staging branch — [#1274](https://github.com/KlassApp-Foundation/KlassApp/pull/1274) (§1 above), [#1276](https://github.com/KlassApp-Foundation/KlassApp/pull/1276) (demo run-sheet docs, MERGED `d5a83c6f`), [#1278](https://github.com/KlassApp-Foundation/KlassApp/pull/1278) (screen-inventory docs, MERGED `49df09db`), and [#1283](https://github.com/KlassApp-Foundation/KlassApp/pull/1283) (teacher dashboard: classes, whole-day attendance, marks needing attention, MERGED `b578d827`) — plus fix commits for teacher-link ambiguity in `MarksReleaseService`, a duplicate `DEFAULT_COUNTRY` constant collision (#1246 vs #1279, both still open individually), plan-limit import tests, and a batch of CI-caught combination failures (parent year total, import entry points/row failures, class marks order, release title, exam-set redirect).
**Note:** the rehearsal-branch merge commits also name #1280 ("Report cards: a class screen lists a class exam for its streams") and #1281 ("Base-class views include every stream's students") — **both of those PRs are still open, unmerged**, on GitHub as of 2026-11-18. Their commits reached `main` via the rehearsal branch without the originating PR itself ever merging; don't take "PR #1280/#1281 open" to mean the code isn't live, and don't close either PR as a no-op without checking what, if anything, is still unmerged on its branch.
All of the above landed on `main` as **[#1285](https://github.com/KlassApp-Foundation/KlassApp/pull/1285) "Release 2026-11-09: Monday integration" — MERGED `2aaf327b`, 2026-11-09.**

### 4. One-click attendance register opened to class heads and streams (Nov 7–9)
Follow-through on T-095 (§ above, confirmed merged as #1277). The register opened to class heads, extended across every stream of a headed class, fixed teacher/admin student-edit form compatibility, limited a class head to their own class's streams, and dropped a flaky Chrome check from the full-suite CI job. Separately, the dashboard Attendance tile was pointed at the real attendance page instead of the JSON feed, and people-list chip rows were set to wrap so the class menu and stream chips stop clipping. These are direct commits on `main` (not a separate tracked PR in this batch).

### 5. Fees structure (Nov 4, confirmed merged — see correction on the #1270 entry above)
No new commits in this window; flagging only because the existing entry's "not merged" status was stale. #1270 merged `cceff7f9`, 2026-11-09.

### 6. Security: demo release webhook (Nov 11)
One commit: "Security: demo release webhook can never post from production." Per rule #29 (public repo) this entry intentionally doesn't restate mechanism beyond the commit's own generic wording.

### 7. Progressive report cards, grading settings, and marks/release head-teacher parity (Nov 11–17) — landed as [#1325](https://github.com/KlassApp-Foundation/KlassApp/pull/1325), **MERGED, merge commit `169c092c`, 2026-11-17 04:55 UTC — current tip of `main`**
This is the bulk of the gap: roughly 85 commits, several themselves tracked as draft PRs along the way (#1347–#1354, #1359, #1361–#1362 per the commit messages' own "note draft pull request" trail) that were ultimately folded into #1325. **Correction (2026-11-19, verified by real-browser test pass):** `169c092c` is a genuine two-parent merge commit (parents `2aaf327b` / #1285 and `257033c0`), not a squash merge as an earlier draft of this entry said — the distinction matters because it's also why #1275/#1279/#1280/#1281 below show their commits already on `main` while the PRs themselves sit open: those commits went into the "integration rehearsal" branch first (§3), which merged to `main` as #1285 (`2aaf327b`) on 2026-11-09, and nobody went back to close the originating PRs. Grouped by sub-feature:
- **Progressive (set-based) report cards**: per-school choice of progressive-vs-set-based reports; configurable points/divisions/ranking per school; phone-stacked settings; blanks/absences counted as zero; columns named after each school's own exam sets, ordered by exam date; an independent-calculation check against points/division/position; a new "Progressive (new look)" template printing full learner name and each set's division.
- **Grading settings**: one grading-settings screen (T-154) with presets, a live example, reset, and history; D1–F9 letter grades stored and printed, including a new primary default band (90–94 → 2 points); validated in one transaction before saving.
- **Marks entry, approval, release**: phone-card marks entry with an ABS toggle (offline-aware); ABS import handling (previously failed as "not a number"); year/term/exam-set tabbed mark sheets; class teachers approve/return marks for their own class only; a head teacher can release marks inside their own school; a release can notify a chosen list of parents instead of everyone; a failed release returns to the form and counts approvals only for the class being released.
- **Report-card correctness fixes**: an unreleased or incomplete weighted exam set is named and withheld from the combined mark rather than silently included; a parent can download a released sitting that doesn't count toward the combined mark, with the blank marked; class PDFs build as one file so fonts embed once; exam-set names and order come from each school's own catalog end-to-end (reports and the workbook).
- **Head-teacher / co-admin parity (security-sensitive):** head teachers now have school-admin powers scoped to their own school — admin sidebar items, settings access, and the remaining school-admin authorization gates — and a co-admin keeps that access; a head teacher can open only their own school's details; another school's exam/mark/report request returns not-found. Per rule #29, this entry deliberately doesn't name specific gate functions or test identifiers — that level of detail, if needed, belongs in `KlassApp-Foundation/internal`.
- Trailing cleanup: a production-facts section removed from the report-card handoff doc, and a shared guest-throttle fixture cleared before the signup-resend test.

**This appears to supersede [#1244](https://github.com/KlassApp-Foundation/KlassApp/pull/1244) "Marks Phase 6 release rules"** (logged above, 2026-10-26 → 2026-10-30 → 2026-11-02 entries): the release-approval, selective-parent-notify, and head-teacher-release behaviour described there matches what's in this batch. **Verified via GitHub API (2026-11-18): #1244 is still open, not merged, as its own PR.** **Confirmed (2026-11-19):** #1244's branch head `86a2be2c` has zero commits ahead of `origin/main` — fully superseded, nothing left on it that #1325 doesn't already cover. Safe to close; not done here, since closing a PR is outside the scope of this entry.

### Still genuinely open (confirmed via GitHub API, 2026-11-18 — no correction needed, these really are open)
[#1244](https://github.com/KlassApp-Foundation/KlassApp/pull/1244) (Marks Phase 6, likely superseded — see above), [#1246](https://github.com/KlassApp-Foundation/KlassApp/pull/1246) (default onboarding country to Uganda), [#1255](https://github.com/KlassApp-Foundation/KlassApp/pull/1255) (level reports, stacked on #1244), [#1275](https://github.com/KlassApp-Foundation/KlassApp/pull/1275) (T-094 — code already on `main`, see correction above), [#1279](https://github.com/KlassApp-Foundation/KlassApp/pull/1279) (T-082 — code already on `main`, see correction above), [#1280](https://github.com/KlassApp-Foundation/KlassApp/pull/1280) and [#1281](https://github.com/KlassApp-Foundation/KlassApp/pull/1281) (both — code reached `main` via the rehearsal branch, see §3).

## Session note — 2026-11-17 — stack upgrade draft

Branch `chore/stack-upgrade` from `169c092c`. Draft only. Not merged and not deployed. PHP constraint is `^8.4`, which accepts 8.4 and 8.5 and does not require 8.5. Laravel framework 13.38.0 to 13.42.0. Laravel AI 0.10.2 to 1.4.0 and Laravel MCP 0.8.2 to 1.2.0, with Boost already at 2.10.4. The conversation migration adds `steps` and `status` and does not drop `tool_calls`, `tool_results`, or `approval_state`. Excel stays on 3.1.70. PhpSpreadsheet 1.30.8 still requires PHP below 8.5, so a clean install on 8.5 fails and production should stay on 8.4. Majors that came along and still need the owner's acceptance: Symfony 8.1 components, phpseclib 4, brick/math 1.0, and PHPUnit 13. Livewire 4, Filament 5, and Excel 4 were not moved. One pilot-path test assertion was tightened so a random Livewire id cannot fail the class-overview grade check.

## Session note — 2026-11-05 — parent and student portals (page 9, draft)

Stacked on `cursor/parent-student-portal-0657` (#1266, not merged at the time). Branch `cursor/parent-student-portals-page9-6ada`. Dashboard cards open Marks, Attendance and Fees. Both portals read `ParentPortalService` released results only. Attendance is one row per session: both sessions present is one day, one present session is a half day, shown as `4½ days present`, `4 days present`, `½ day present`, or `1 day present`. The same wording is on the student dashboard in #1281 (`cursor/base-class-fixes-1cb2`) and on the teacher week chart in #1283 (a half-present student counts as ½). Fees pages do not show attendance days. No new WhatsApp or Toshi messages. Drafts at the time; not merged, not deployed, and not rebased onto #1265.

**Correction (2026-11-18, verified via GitHub API):** #1266 merged, merge commit `b3bfc23f`, 2026-11-09. #1283 also merged, `b578d827`, 2026-11-09. #1281 is still open, unmerged — the attendance wording it adds to the student dashboard went into `main` through a different path (see the 2026-11-04→2026-11-17 catch-up entry below for what's actually on `main` now).

## Session: 2026-11-04 — T-095 one-click attendance register

- **Work:** A teacher opens `/teacher/attendance/register`, picks a class or stream, and sees every active student with **Present** selected. One tap marks Absent, an optional comment is attached to that learner, and one save writes the whole register. A second save updates the same rows instead of duplicating them.
- **Scope:** A class head (`sections.class_teacher_id`) gets every active stream of that class. Everyone else gets the streams the school's existing `attendance_scope` already allows (their stream, or the streams they subject-teach under `classes_i_teach`); never another teacher's class. This is enforced in the controller and checked again against the roster on save.
- **Files:** `Teacher/AttendanceController@register` / `saveRegister` and private scope/roster helpers, `routes/teacher.php`, `resources/views/teacher/attendance/register.blade.php`, the index link. The form sends one JSON field (`rows_json`) so a 1,000-learner class head does not hit PHP's `max_input_vars`; the per-row inputs remain the no-JavaScript fallback.
- **Parent:** `ParentPortalService::attendance` now returns `weeks` (days present per Monday–Friday week out of 5, with unrecorded weeks marked), `missed_days` (date, reason, comment) and `this_week`. The dedicated parent attendance page follows the existing `ParentAttendance.dc.html` design: weekly bars, legend, and days missed with the teacher's comment. The dashboard panel adds “This week: X of 5 days present”.
- **Status:** Merged as [#1277](https://github.com/KlassApp-Foundation/KlassApp/pull/1277), merge commit `6e31eb2f`, 2026-11-09 (verified via GitHub API, 2026-11-18). On `main`. The register was then opened to class heads/every stream of their class in follow-up commits Nov 7–9 — see the catch-up entry below.
- **Follow-up:** The register does not send the old per-absence WhatsApp/push message; it writes the rows that the parent portal reads. The old `/teacher/attendance/add` form stays for reasons and exports.

## Session: 2026-11-05 — T-082 plan limits and the Early adopter plan

- **Work:** Added the **Early adopter** plan (`no_of_users = 0`, `no_of_students = 0`, `is_platform_only = 1`). It is assignable to a school by a platform admin from the school detail page; schools never see it in their own plan picker.
- **Single source:** `PlanLimitService` resolves the current plan, the teacher/student limit, the current count and the remaining slots. `ToshiActionService::enforcePlanLimit()` now delegates to it, so every legacy notice and every new gate reads the same numbers.
- **Enforcement:** the single add forms stop before creating anyone; `OnboardingEngine::saveTeachers()` / `saveStudents()` fill the remaining slots and return every extra row in `skipped` with the plan message; `TeachersImport` / `UsersImport` / `TeacherLinkImport` import up to the limit and report the rest; Toshi's add-teacher and add-student paths stop at the limit. Messages carry the plan name, the limit, the current count and **“Talk to sales”**. Imports add “Imported X, Y not imported”.
- **Early adopter:** 0 means unlimited, so every path above is uncapped for a founding school. `is_platform_only` is filtered out of the wizard, Toshi plan cards, pricing and `OnboardingStepsService`.
- **Reference data:** migration `2026_11_05_000000_add_platform_only_plans_and_seed_early_adopter.php` adds the column and inserts the plan only when plans already exist (existing installs); fresh installs get it from `PlansTableSeeder` / `php artisan plans:ensure`.
- **Overlap:** `OnboardingEngine::saveStudents()` is also changed by the T-094 branch (#1275); `OnboardingEngine` is touched by #1270 (fees). Merge those first, then rebase this branch and keep the cap lines.
- **Status:** Correction (2026-11-18, verified via GitHub API): [#1279](https://github.com/KlassApp-Foundation/KlassApp/pull/1279) is still open on GitHub — not merged as a pull request. But its two commits (`8b778880`, `ceccec28`) are already ancestors of `main` as of 2026-11-05, so this code shipped through some other merge path. Treat the code as live; don't assume closing/merging #1279 itself does anything further, and don't assume the PR being open means the behaviour is absent.

## Session: 2026-11-04 — T-094 parent and student setup links (stacked on #1262)

- **Work:** Imported students and parents are created with **no password**. Each one with a real email gets the same one-time setup link teachers get: a 64-character token hashed at rest, 72-hour expiry, single use, and the existing per-school issuing cap. The link opens `/invite/account/{token}`, sets the password on the account that already exists, clears `is_reset`, and signs nobody in automatically. Placeholder addresses (`.local`, `*.test`, `@school.edu`) send nothing. No password is generated, stored or emailed.
- **Files:** `StudentParentAccountInviteService`, `StudentParentSetupController`, `StudentParentSetupLinkMail`, onboarding `saveStudents` / `linkImportedParent`, student and parent profile services/views, `person-profile` flash, `ManualOnboardingWizard` keeps the uploaded email column.
- **Resend:** “Resend setup link” on the student and parent profiles. It revokes the previous link, clears a legacy random hash when the account has never finished setup, and obeys the same hourly cap. A parent or student without a real email is told to add one.
- **Parents without email:** keep the WhatsApp magic login. `ParentMagicLoginController` now accepts a parent whose password is null; that link is possession-based, signed, single-use and rate-limited, and it is the only entry for an imported guardian with no address. WhatsApp link requests are unchanged.
- **Decision:** This branch stacks on `cursor/t091-teacher-email-invite-6d9a` (#1262), which itself stacks on #1239. Merge #1239, then #1262, then this one. `TeacherInviteLinkService` is reused unchanged; only the `role`/`user_id` on the issued invite differ.
- **Status:** Correction (2026-11-18, verified via GitHub API): [#1275](https://github.com/KlassApp-Foundation/KlassApp/pull/1275) is still open on GitHub — not merged as a pull request. But its commit `ccd56ead` is already an ancestor of `main` as of 2026-11-05, so this code shipped through some other merge path, same situation as T-082/#1279 above.
- **Follow-up:** Existing imported rows keep their old random hash until an admin resends a setup link; there is no password backfill. Toshi's separate “add parent” path still stores a random password (out of scope).

## Session: 2026-11-04 — T-091 teacher setup invites (stacked on #1239)

- **Work:** Teachers created with a real email get a setup link from the existing `TeacherInviteLinkService`. No password is stored. A placeholder address (`teacher.<random>@<slug>.test`, `*.local`, or the link-import `@school.edu` address) creates the row and sends nothing. Resend is on the teacher list and profile for teachers who have never signed in. Assigning a never-signed-in teacher as class teacher sends the setup link. A teacher who has signed in still gets the class notice.
- **Files:** `TeacherAccountInviteService`, onboarding `saveTeachers`, `CreateTeacher`, class-teacher upload, `ClassTeacherAssignmentService::notifyExistingTeacher`, teacher list and profile, `ClassTeacherSetupController` for a newly approved teacher.
- **Decision:** Do not change `TeacherInviteLinkService` or its rate limits. This branch stacks on `cursor/marks-phase-1-class-teacher-v2` (#1239). Merge that pull request first.
- **Status:** Draft pull request. Not merged. Production untouched.
- **Follow-up (2026-11-04):** Signed-in admin bulk imports are not under the 30-per-hour issuing cap. Guest and single resend paths still are. An account with a null password cannot sign in or set a password through forgot-password; the reset path resends the setup link. Other staff stay on random passwords (follow-up, out of scope).
- **Follow-up:** `/teacher/setup` saves the chosen password with `is_reset=0`, so the next password login opens the teacher dashboard. Parent and student `is_reset` stay as they are (T-094).

## Reference

The sections below are durable reference, not a log. AGENTS.md, docs and code comments cite them by heading, so keep the heading text stable.

## Verified Stack (production — July 26, 2026)

| Layer | Version | Source |
|---|---|---|
| **PHP** | 8.4.23 | production runtime (see the private repo KlassApp-Foundation/internal or the Cloud dashboard) |
| **Laravel** | 12.63.0 | `php artisan --version` on production |
| **Livewire** | 3.x | `composer.json` require `^3.4` |
| **Vue** | **3.5.46** at runtime via **`@vue/compat` MODE 2** (`Vue.version` in browser; `package.json` `vue` + `@vue/compat` 3.5.46). Bumped from 3.5.40 in #1426 (`4969b395`). |
| **Tailwind CSS** | 4.3.5 | `package.json` — v4, CSS-first config, no `tailwind.config.js`. Bumped from 4.3.3 in #1426. |
| **Bundler** | **Vite 8.4.0** (sole) | Phase 3 **CLOSED on `main`** — merge `9bdf185`. Bumped from 8.1.5 in #1426. Scripts: `npm run dev` / `npm run build`. Blade `@vite([...])`. |
| **MySQL** | 8.0 | `docker-compose.yml` |
| **Redis** | 7.x | `docker-compose.yml` |
| **Production host** | **Laravel Cloud** (`klassapp.xyz`, eu-central-1, via Composer Build + Valkey). The DigitalOcean droplet is **retired** — do not SSH it. | MCP (read) · Commands API · **Deploy POST** (see below) |

> ⚠️ From 2026-12-10 `composer.json` requires PHP `^8.5` (platform `8.5.0`). Mucu switched production to PHP 8.5 on 2026-12-10, before the PHP 8.5 commit was deployed; the PHP row above is the last runtime an agent verified. Verify via Cloud Commands, not SSH.
> 🆕 Cursor rules now live in `.cursor/rules/*.mdc` — `project-context.mdc`, `frontend.mdc`, `known-pitfalls.mdc`.

## Laravel Cloud MCP (read-only inspect; not a deploy trigger)

Laravel Cloud MCP (`https://mcp.laravel.cloud/mcp`) is **READ-ONLY**. It can list applications, environments, deployments, logs, metrics, etc. It has **no** tool that starts a deployment or runs shell commands. Do not assume MCP can ship code after a merge.

### Getting the token

The same org API token is used for MCP, the Commands API, and the deploy trigger. It is not stored in this repo. See the private repo KlassApp-Foundation/internal or the Cloud dashboard. Do **not** hardcode or commit the token.

### Wiring into an MCP-capable agent

MCP clients send the token as **`X-Auth-Token`**. REST write calls (Commands + Deploy) use **`Authorization: Bearer <token>`** instead. The token value comes from the private repo KlassApp-Foundation/internal or the Cloud dashboard.

```json
{
  "laravel-cloud": {
    "url": "https://mcp.laravel.cloud/mcp",
    "headers": {
      "X-Auth-Token": "<token from KlassApp-Foundation/internal or the Cloud dashboard>"
    }
  }
}
```

| Agent / Tool | Config location | Type | Notes |
|---|---|---|---|
| **Cursor** | `~/.cursor/mcp.json` under `mcpServers` | HTTP | Add alongside existing `laravel-boost` entry. Do not remove other entries. |
| **Goose** | `~/.config/goose/config.yaml` under `mcp_servers` | `streamable_http` | Match indentation level of existing `phpstorm` entry. |
| **Claude Code** | `claude mcp add --transport http laravel-cloud https://mcp.laravel.cloud/mcp --header "X-Auth-Token: <token>"` | HTTP | Then `claude mcp enable laravel-cloud`. The token comes from the private repo KlassApp-Foundation/internal or the Cloud dashboard. |
| **MCP Inspector / generic** | Same URL + header pattern | HTTP | Add via that tool's own UI or config file. |

Once wired, agents can **inspect** Cloud state (including `list-deployments` / `get-deployment`). To **ship**, POST to the deployments endpoint of the production environment (below). To run `php artisan …` on an environment, use the Commands API.

### Raw Commands API (run artisan / shell on the environment — not a deploy)

POST to the commands endpoint of the target environment with a flat body `{"command":"php artisan …"}` (not JSON:API-wrapped). A top-level commands endpoint redirects and is not usable. Poll the command until it succeeds. Environment variables are set on that environment and apply only after a **real deployment**, not after `config:clear` alone. Prefer `curl` over Python `urllib` — Cloudflare may block some User-Agents.

The Production environment identifier is not in this repo. See the private repo KlassApp-Foundation/internal or the Cloud dashboard.

This endpoint runs a one-off command. It does **not** build/release a new commit. For that, use the section below.

## Triggering a real deployment (distinct from the Commands API)

Laravel Cloud's MCP server is **READ-ONLY** — it has no deploy-trigger tool. Push-to-deploy is **off** on Production, the only environment: merging to `main` does not ship; deploys happen when Mucu triggers them. To actually start a deployment, POST to the deployments endpoint of the production environment (empty body). See the private repo KlassApp-Foundation/internal or the Cloud dashboard for the token and the environment.

This is **different from the Commands API** (which runs a one-off command). The deployments endpoint starts a **real deployment** of the environment’s latest commit (typically current `main` tip).

**After triggering**, poll that deployment until its status is `deployment.succeeded`, failed, or cancelled. MCP can also list or get deployments (read-only).

**Token:** the same Cloud API token already used for the Commands API and MCP. See the private repo KlassApp-Foundation/internal or the Cloud dashboard.

> 🔐 **Security**: `~/.cursor/mcp.json` is gitignored inside the repo (`.gitignore` line `.cursor/mcp.json`). `~/.cursor` and `~/.config/goose` live outside any repo entirely. Never paste the real token value into a PR description, commit message, or knowledge.md — retrieve it from the private repo KlassApp-Foundation/internal or the Cloud dashboard.

## Staging & Preview Environments

**There is no staging environment** (owner, 2026-12-10). Laravel Cloud has one environment for KlassApp, **Production** (`klassapp.xyz`, branch `main`, real schools). Push-to-deploy is **off**; deploys happen when Mucu triggers them. There are no preview environments either.

- Review and browser checks run on a local copy: the PR branch with `npm run build` and the review data (rule 47), never against production data.
- Demo schools on Production are `is_demo`; `DemoSchoolCommsGuard` blocks their outbound messages.
- The staging notes kept here from 2026-09-11 (isolation, demo seed, preview automation) described an environment that no longer exists; they are in git history before this entry.

## Monthly Release Strategy (added 2026-09-11)

Adopted cadence: continuous small fixes/improvements ship as normal (no batching needed). Real feature work is reviewed through the normal PR workflow and tested on a local copy (there is no staging environment, 2026-12-10), then batches into a deliberate release once or twice a month — tagged (git tag or GitHub Release), deployed to production as one intentional event rather than a constant drip. Each release pairs with a changelog/announcement (email to school admins, in-app "What's New" banner, or a public changelog page) — this is what turns shipped code into something users and the market actually notice.

## Known Bug Patterns & Lessons (reference — check before touching related code)

> **Purpose**: Regression-prevention reference, not a historical log. Before editing code that touches any area below, verify the "fix still in place" markers are present. Each entry: what happened → root cause → fix → generalizable lesson → how to confirm the fix survives.
> **First logged**: 2026-08-14 (after Kabale Junior School marks/import/report-card work, PRs #330–#335).

### 1. Duplicated business logic across render paths — `generatePdf()`
- **What happened**: Report-card fixes (position sentence, header, division) reached only SOME surfaces — bulk/class generation served stale output while individual previews looked fixed.
- **Root cause**: `generatePdf()` was private/duplicated across 7 call sites; patches landed in one copy, not the shared path.
- **Fix**: One consolidated `generatePdf()` on `App\Services\StudentReportCardService` (extracted PR #393); `ReportCardsController::generatePdf` is a thin BC delegate. Every render path calls the service (or the controller facade). Teacher CT surface (#394) uses `pdfForStudent()` / `generatePdf()` on the same service.
- **Lesson**: Shared business logic lives in exactly ONE place — a single service method — never copy-pasted across call sites. When a fix touches report rendering, grep ALL call sites of the shared method; do not patch one blade/controller.
- **Verify fix still in place**: `grep -n "function generatePdf" app/Services/StudentReportCardService.php` → exactly ONE real implementation; controller method only `return app(StudentReportCardService::class)->generatePdf(...)`.

### 2. `standard_id` mistaken for class identity
- **What happened**: Three separate bugs — duplicate P.7 report card, broken class filter on /admin/students, Position-in-Stream pooling across grade levels (Esther: stream 270 > class 106).
- **Root cause**: `standard_id` is a broad tier band (`primary_lower` 54 spans P.1–P.3; `primary_upper` 55 spans P.4–P.7), NOT a class scope. Class-scoped queries used `standard_id` and pooled whole tiers together.
- **Fix**: Scope by `section_id` (the real class). `ReportCardsController` filters `->where('section_id', $sl->section_id)` (lines 34, 317, 339, 362, 393); /admin/students filter resolves link → `standard_id` + `section_id` (PR #327); stream + monthly position scoped by `section_id` (PR #330, merge `434e6a93`); `getStandardLinkList()` dedupes by standard-id + section-id.
- **Lesson**: `section_id` is the class scope, always. `standard_id` is a grading-tier band. Any query that means "this class" must use `section_id` (directly or via the link's section).
- **Verify fix still in place**: `grep -n "section_id" app/Http/Controllers/Admin/ReportCardsController.php` shows scoping in the totals query (~line 80) and position query (~line 317). No `where('standard_id', …)` in class-scoped report queries.

### 3. Digit-suffix heuristic for junk-record identification — unreliable
- **What happened**: Records like `jordan33801` / `mary polite33453` were treated as identifiable by their trailing digit suffix; the heuristic was proven off by up to 48 students in one class (roster vs DB count mismatch).
- **Root cause**: A proxy signal (digits = junk/duplicate) used as identity evidence instead of matching against a real roster.
- **Fix**: PR #331 seeded the authoritative roster (`Final_Merged_KJS_List.xlsx`, 826 rows) as source of truth via **direct name-matching** (tokenize + matchScore: Jaccard 0.4 + similar_text 0.6, threshold ≥50 — same approach as `ImportKabaleMarks::buildRoster/matchStudent`). Digit-heuristic deliberately NOT used for identity; digit strip kept only for display (`User::getDisplayNameAttribute()`, `cleanDisplayToken()`, PRs #332/#333).
- **Lesson**: Never trust a proxy signal (digit suffix, name length) for identity matching when a real source of truth (direct name-matching against the authoritative roster) is available. Proxy heuristics are for display cleanup only, never identity decisions.
- **Verify fix still in place**: migration `2026_08_13_040000_backfill_school104_authoritative_streams.php` exists; `User::getDisplayNameAttribute()` (~`app/Models/User.php:814`) strips digits for display only.

### 4. `QUEUE_CONNECTION` vs `QUEUE_DRIVER` env-var mismatch — silent sync mode
- **What happened**: Bulk downloads (Print All / Download All via `GenerateClassReportsJob`) "worked" but served stale report content while individual previews were current. Infrastructure appeared verified (Redis connected, worker running) yet jobs never actually queued.
- **Root cause**: `config/queue.php:16` read `env('QUEUE_DRIVER', 'sync')` — a pre-Laravel-8 variable name — while `.env`/`.env.example` set `QUEUE_CONNECTION` (standard since Laravel 8). QUEUE_DRIVER was never set → silent fallback to `sync` in every environment → jobs ran inline in the dispatching process, never touching the `jobs` table or the `queue:work` worker `entrypoint.sh` starts. Compounding bug: `scripts/deploy-manual.sh` restarted only PHP-FPM (`kill -USR2 1`), never the separate queue worker loop, so long-running workers kept stale class definitions in memory.
- **Fix**: PR #335 (`fbe1c62a`) — set QUEUE_DRIVER (prod now: `QUEUE_DRIVER=redis`, `config('queue.default')` = redis) + deploy step `[7/8] php artisan queue:restart` (`scripts/deploy-manual.sh:87-88`).
- **Lesson**: Verify infrastructure claims against real evidence — after a dispatch, check the actual `jobs` table / Redis `queues:*` keys, not just eventual completion. Queue env var is QUEUE_CONNECTION (Laravel 8+); a config reading an old name is a bug. A deploy must restart ALL long-lived workers (queue:work), not just PHP-FPM.
- **Verify fix still in place**: `config/queue.php` reads the correct env var; prod `config('queue.default')` = redis; `scripts/deploy-manual.sh` contains `php artisan queue:restart`; dispatching lands in Redis `queues:*` keys, not inline.

### 5. `contributes_to_report_total` not respected at every call site
- **What happened**: MID (non-total) marks bled into official totals in multiple places — affecting other schools, not just Kabale.
- **Root cause**: Totals/aggregates computed per call site; some filtered by `contributes_to_report_total`, some didn't.
- **Fix**: Filter now present at every aggregation site: `ReportCardsController` (37, 78, 98, 111, 319, 383), `DownloadStudentReport.php:71`, `MarksController.php:182`, `WhatsAppController.php:392`, `GenerateClassReportsJob.php:50`, `StudentReportHelperService.php:87,184`, `CombinedMarksheetExport.php:54`. Flag lives on `App\Models\Academics\ExamType` (boolean cast).
- **Lesson**: When a field decides "should this count toward the total", it must be respected at EVERY call site that computes a total — grep the column name before writing any new aggregate query.
- **Verify fix still in place**: `grep -rn "contributes_to_report_total" app/` shows the filter in every totals context above; any NEW aggregate query must include `whereHas('examType', fn($q) => $q->where('contributes_to_report_total', 1))` or the examType collection filter.

### 6. `status != 'exit'` conflates "not exited" with "currently active" — silent `inactive` leak into aggregate counts
- **What happened**: School 104 (Kabale) admin dashboard showed **1,250** "Total Students" instead of the true **933** — the extra **317** were junk/duplicate records the `2026_08_12_173702_flag_junk_student_records` migration had flagged `status='inactive'` earlier the same day. The count silently included them.
- **Root cause**: `users.status` is a three-value enum `['active','inactive','exit']`. Every student-count query in `app/Traits/Dashboard.php` filtered `status != 'exit'` — a **broad negative exclusion** that matches BOTH `active` AND `inactive`. The "not exited" category was conflated with the "currently active" category, so `inactive` junk records leaked in. (The user-visible 1,250 = 933 active + 317 inactive, both non-soft-deleted; the earlier session's 3,098 was a raw query missing `deleted_at IS NULL` — 933 + 317 + 1,848 soft-deleted inactive. Not a cache issue: no `studentCount_*` cache keys existed; the number was live-computed.)
- **Fix**: Replace the negative-exclusion filter with the positive-equality scope `ByActive()` (`where('status','active')`) in all student count queries in `app/Traits/Dashboard.php`: headline `studentCount` (setup-incomplete branch + cached main path), `maleCount`, `femaleCount`, the new `unknownCount` (Unspecified-gender donut segment), and `standardStudentCounts` (per-standard breakdown). Teacher (`ByRole(5)`) / parent / non-teaching counts keep `status != 'exit'` — the junk migration only flagged students (`usergroup_id=6`), so staff counts were unaffected. Regression test: `tests/Feature/Dashboard/DashboardStudentCountExcludesInactiveTest.php` seeds active/inactive/exit/soft-deleted students and asserts only `active` are counted + the donut total agrees with the headline number.
- **Lesson**: On a multi-value enum, a negative-exclusion filter (`!= X`) silently includes every other value — it is a *broad category*, not "the specific thing meant". For aggregate counts (totals, dashboard KPIs, roster figures) use a **positive-equality** scope (`= <intended-value>`), never `!= <excluded-value>`. Before writing any aggregate query on `users.status`, check the enum definition (`enum('active','inactive','exit')` in `2020_02_18_000000_create_users_table.php`) and filter positively. This is the fourth instance of the recurring "conflating a broad category with the specific thing meant" pattern (after `standard_id` vs `section_id`, digit-suffix heuristic vs roster, `QUEUE_DRIVER` vs `QUEUE_CONNECTION`).
- **Same bug, other call sites**: FIXED — `SchoolList` student counts; `StudentController` default list `= 'active'`; `StandardsLinkDetailsController` `ByActive()`. **2026-09-09 sweep closed remaining sites**: Dashboard teacher/parent/nonteaching; `MemberProcess` default member list + ParentFilter children; `OnboardingStepsService` students-complete + `countActiveStudents`; `ManualOnboardingWizard` review list; `SchoolList` teacher_count; `FixStudentDisplayNames`; StudentController `?status=inactive` now `= 'inactive'` (was `!= 'active'`, which also pulled `exit`). `users.status` is NOT NULL default `active`, so the old `whereNull('status')->orWhere(…!= exit)` shape was unnecessary. Left alone (different enums): attendance `status != 1`, leave `!= cancelled`, exam `!= completed`, subscription `!= running`.
- **Verify fix still in place**: PHPStorm/Boost search for `status','!=','exit'` / `orWhere('status', '!=', 'exit')` under `app/` returns **zero** user-status hits; `php artisan test --compact tests/Feature/UsersStatusPositiveActiveTest.php tests/Feature/Dashboard/DashboardStudentCountExcludesInactiveTest.php` passes.

### 7. `saveFees` whole-school fee fell back to first Standard — invisible to other tiers
- **What happened**: `OnboardingEngine::saveFees()` with no class specified used the school's first `Standard` as `standard_id`, making whole-school fees invisible to students in other grading tiers. WhatsApp fee queries filter by `standard_id`; `StudentReportHelperService::fees()` reads school-wide fees as `whereNull('section_id')`. A fee on one arbitrary Standard would not be found by students in other tiers.
- **Root cause**: The fallback `Standard::where('school_id', $school->id)->first()` selected one Standard, but the read convention is: school-wide = one row per Standard with `section_id=NULL`. The unique constraint `(school_id, standard_id, section_id, name)` supports this pattern (MySQL treats NULLs as distinct in unique indexes).
- **Fix**: Extracted `saveFeeSchoolWide()` (PR #366, `e98d7982`) so a whole-school fee was not pinned to the first standard. **2026-11-04:** that per-standard copy is no longer how a new whole-school fee is stored. `saveFeeSchoolWide()` writes one row with `applies_school_wide`, `standard_id` null and `section_id` null. `StudentFeeResolver` includes that row for every class. Older per-tier copies are not deleted; the fee list groups them when they cover every tier.
- **Lesson**: The write and the read have to describe the same scope. One school-wide row is only visible to every class when the resolver includes `applies_school_wide`, not when the row is copied onto each tier.
- **Verify fix still in place**: `grep -n "saveFeeSchoolWide" app/Services/OnboardingEngine.php` shows the method; `grep -n "applies_school_wide" app/Services/StudentFeeResolver.php` shows the school-wide branch; `php artisan test --compact tests/Feature/Admin/FeeStructureAndPaymentTest.php tests/Feature/Onboarding/OnboardingEngine/ContentStepsTest.php` covers one whole-school row and the class-scoped row.

### 8. `board_registration_number` validation — operator-precedence + wrong-locale bug (effectively always-required, silently rejecting valid UNEB numbers)
- **What happened**: The `board_registration_number` field was gated to Indian-system standards `'10'`/`'11'`/`'12'` which never matched actual Ugandan class names in the database (P.7, S.4, Primary, etc.). Additionally, the check `$standard->name == '10' || '11' || '12'` evaluated as `($standard->name == '10') || '11' || '12'` — always truthy because non-empty strings are truthy in PHP. Combined with `nullable|numeric` validation, this meant the field was effectively always-required while simultaneously rejecting valid alphanumeric UNEB numbers like `U1234/567`.
- **Root cause**: Two interacting bugs: (1) wrong locale — Indian standard numbers 10/11/12 don't exist in the Ugandan schema where `Standard.name` stores tier bands like `primary_lower`, `primary_upper`; (2) PHP operator precedence — `$standard->name == '10' || '11' || '12'` is always truthy, so the `required` branch always fired, and `numeric` rejected real UNEB numbers.
- **Fix**: PR #375 — replaced Indian-system check with `OnboardingEngine::isCandidateClass()` which matches actual UNEB candidate classes (P.7/PLE, S.4/UCE, S.6/UACE) using the same normalization style as `standardNameForClass()`. Changed validation from `nullable|numeric` to `nullable|string|max:50`. For candidate classes: `required|string|max:50`. Added `is_candidate_class` boolean to UserDetail resources for frontend conditional display. All 3 request validators + Nova + wizard + Toshi updated.
- **Lesson**: (1) PHP `||` with string literals is always truthy — always use `in_array()` or explicit comparisons for multi-value checks. (2) Locale/domain assumptions from one educational system (Indian 10th/12th) must not be hardcoded for another (Ugandan P.7/S.4/S.6). (3) `numeric` validation rejects real UNEB numbers — always verify the format constraint matches the actual data format (alphanumeric like `U1234/567`).
- **Verify fix still in place**: `grep -n "isCandidateClass" app/Services/OnboardingEngine.php` shows the method; `grep -rn "isCandidateClass" app/Http/Requests/ app/Http/Resources/ app/Livewire/ app/Services/ToshiActionService.php` shows all call sites; `grep -rn "numeric" app/Http/Requests/UserProfileAddRequest.php app/Http/Requests/UserProfileUpdateRequest.php app/Http/Requests/Admission/AdmissionAcademicRequest.php` returns no matches for board_registration_number; `php artisan test --filter=SchoolStudentIdAndBoardRegCollectionTest` passes 14 tests.

## Open items (unresolved — do not assume either is handled)

### O1. P.4 East marks fix — **APPLIED & VERIFIED 2026-08-14** ✅
- Fix: ADD `OWANI SAMUEL → SAMUEL OWAMANI` (active uid 2877 — all three sheet spellings `OWANI`/`OWAMANI`/`OWAMAANI SAMUEL`); REMOVE over-eager `KWIKIRIZA ALVIN → ALVIN AWIRIZA`; KEEP `AKATUKWASA MARTIN → MARTIN AKAWAKWASA` (uid 2862).
- **Hidden trap fixed**: `buildNameMap()` keyed by name only; inactive DUPLICATE `SAMUEL OWAMANI` (uid 3040) shadowed uid 2877 and was the prior recipient of wrongly-assigned July marks. Now `->where('status','active')` excludes inactive users (also fixes inactive-duplicate shadows for `ALPHA ELISHADAY ARINANYE` 2506/2480 and `ELIZABETH AMUTUHEIRE` 2889/2579). Source names get internal-whitespace collapse so multi-space spellings match.
- **Shipped**: commit `aed5496d` on `fix/students-class-filter-dedupe`, rebased onto `origin/main` (previously 88 behind), merged via **PR #336** → merge commit `d983accc` on `main`, deployed 2026-08-14 (deploy script now `[1/8]` with `queue:restart`).
- **Verified on prod post-import** (`php artisan import:kabel-marks --class=P.4`; deleted 432 / inserted 448): uid 2877 has 12 marks (EOT `4/33/10/4` + June `6/33/15/6` + July `13/28/16/15`); uid 2867 (ALVIN AWIRIZA) **0**; uid 3040 (inactive) **0**; uid 2862 intact on all 3 exams. KWIKIRIZA ALVIN flagged unmatched (47 unmatched pre-existing names, incl. ELASMUS/AGABA GIVEN — no such users in school 104).

### O2. Formal/Warm report-template rewrite scope — **CONFIRMED platform-wide views, per-school selection**
- `report_template` is a per-school column on `schools` (migration `2026_08_13_010000_add_report_template_to_schools_table.php`; `School.php` `$fillable`), default `formal` (`$school->report_template ?? 'formal'`, `ReportCardsController.php:72`).
- The template VIEWS (formal/warm/modern blade) are shared platform code (`ReportCardsController::TEMPLATES` registry; fallback to `formal` at line 532) — so the rewrite affects EVERY school that renders report cards; the per-school column only chooses WHICH template.
- **Verified 2026-08-14 (prod)**: all 20 schools have `report_template = formal` (school 104 restored to formal after warm testing). Non-Kabale schools render the new formal design too — intended shared behavior, not Kabale-scoped.
- **Still open**: no school beyond Kabale has been visually QA'd on the new templates; if any school sets `warm`, it must render correctly (only Kabale has exercised `warm`).

## Positioning (locked — only wording to use)

> Owner-set 2026-10-01. Every public surface, README, design-system README, landing, footer, and meta description must use **exactly** these two lines. Do not invent variants. Soft-launch replacement pass authorised 2026-10-01 (task 6). Use only the Tagline + Description below.

- **Tagline:** An open education protocol for humans and agents.
- **Description:** KlassApp is an education protocol that runs in the tools educationists already use. Admins manage school operations in Slack, teachers enter marks from spreadsheets, and parents receive their children's school updates on WhatsApp, all by chatting in natural language with Toshi, your school's AI assistant.

> 2026-12-07: on the landing page (hero, meta, OG, Twitter) the Slack clause reads "in the dashboard (Slack is in testing)"; see Decisions. Other surfaces keep the line above until the owner decides.

**Proposed for `design/system/readme.md` (not applied until owner approves the global replacement pass):** replace the opening positioning paragraph with the same Tagline + Description above; keep the following voice/surfaces sections unchanged.


## Environment Variable Gotchas

### TOSHI_LARAGENT_ENABLED env var leak (fixed July 2026)

**Symptom:** `ToshiAssistantAgentTest::feature_flag_defaults_to_disabled` fails intermittently — asserts `config('toshi.laragent_enabled')` is false but gets true, even though `.env` doesn't set it or sets it correctly.

**Root cause:** Laravel 10's `Dotenv\Repository` caches env values from THREE sources — `getenv()`, `$_SERVER`, and `$_ENV` — at boot, and caches them immutably. If `TOSHI_LARAGENT_ENABLED` was ever exported in a parent shell (e.g. the terminal that launched opencode/your dev tooling), it persists in `$_SERVER` even after `putenv()` clears `getenv()`. A shell-level export silently overrides `.env` for any Laravel process spawned from that shell — **this is NOT specific to Toshi, it applies to any env var**.

**Fix applied:**
1. `.env` explicitly has `TOSHI_LARAGENT_ENABLED` commented out (not just absent) with a note on intended usage (per-school-admin toggle, not global).
2. The specific test was hardened to clear all three sources (`getenv`, `$_SERVER`, `$_ENV`) plus reset `Illuminate\Support\Env`'s cached repository via reflection, so it tests the true default regardless of ambient shell state. See `tests/Feature/Toshi/ToshiAssistantAgentTest.php::feature_flag_defaults_to_disabled` for the implementation.

**If this pattern recurs elsewhere:** any test asserting a config "default" (not an explicitly-set value) is vulnerable to the same class of bug if the corresponding env var has ever been exported in a shell that spawns test runs. The fix pattern (clear `getenv`/`$_SERVER`/`$_ENV` + reset the Env repository) is reusable — don't assume `.env` alone is the source of truth when debugging config default mismatches.

**Caution for Laravel 11 upgrade:** the reflection-based repository reset (`ReflectionClass(\Illuminate\Support\Env::class)->setStaticPropertyValue('repository', null)`) depends on Laravel 10's internal implementation of `Env`. If this test starts failing after the Laravel 11 composer update, check this reflection call first — the internal structure of `Illuminate\Support\Env` may have changed.

---

## Session Log — July 4, 2026: enforcePlanLimit() Implementation

### Summary
Built and deployed a shared plan-limit enforcement method (`ToshiActionService::enforcePlanLimit()`) that reads from CurrentPlan (the canonical runtime source), wired it into all student/teacher/admin creation paths including Toshi add*, bulk imports, and StudentController. Removed the old Subscription-based check from StudentController. Fixed `dd()` in both import controller catch blocks.

### Git
- **HEAD**: `191886f` — pushed to `origin/main`
- **Parent**: `98f5758` (Module 2 + Toshi bug fixes from previous session)

### Files Changed (committed)
- `app/Services/ToshiActionService.php` — added enforcePlanLimit(), PLAN_TYPES const, CurrentPlan import, wired into addStudent/addTeacher/addCoAdmin (+74 lines)
- `app/Http/Controllers/Admin/StudentController.php` — migrated store() from Subscription:: to ToshiActionService::enforcePlanLimit(); removed Subscription import
- `app/Http/Controllers/Admin/ImportMemberController.php` — added ToshiActionService import, upfront plan limit check, replaced dd() with Log::error + redirect
- `app/Http/Controllers/Admin/TeacherImportExportController.php` — same import limit + dd() fix; added Log import
- `tests/Feature/PlanLimitEnforcementTest.php` — new (348 lines, 12 tests)

### Tests (12 new, all passing)
1. `enforce_plan_limit_passes_when_under_limit`
2. `enforce_plan_limit_blocks_when_at_limit`
3. `enforce_plan_limit_passes_when_no_plan_configured`
4. `enforce_plan_limit_blocks_teachers_separately`
5. `enforce_plan_limit_blocks_admins_separately`
6. `toshi_add_student_blocked_when_at_plan_limit`
7. `toshi_add_teacher_blocked_when_at_plan_limit`
8. `toshi_add_coadmin_blocked_when_at_plan_limit`
9. `student_controller_store_blocked_when_at_plan_limit`
10. `student_controller_store_succeeds_when_under_limit`
11. `enforcement_uses_current_plan_not_stale_subscription` (divergence regression)
12. `enforce_plan_limit_message_is_safe_for_toshi_and_http`

### Key Decisions
- **CurrentPlan is canonical source** for plan limits (confirmed via scoping analysis — Subscription is billing audit trail, diverges when admin changes plan via CurrentPlanController)
- **Bulk import rejects whole batch upfront** before processing any rows (not per-row)
- **Messages are plain-text** with no HTML, no route links — safe for HTTP flash, Toshi, and WhatsApp
- **Divergence flagged as intentional design** — RegisterController and 5-vs-3 write imbalance remain unfixed per prior decision

### Remaining / Flagged
- RegisterController divergence (createSchool vs createSchoolSubscription) — separate data-integrity concern
- 5-vs-3 write imbalance between Subscription(5) and CurrentPlan(3) create() calls
- per-row enforcement in UsersImport and TeachersImport not yet wired (not needed with upfront batch reject, but could be added for mixed-batch scenarios)

---

## Technical Discovery (July 4, 2026): Alpine.js Method Name Interception

### Summary
Livewire v3 requires Alpine.js v3. Alpine reserves certain keywords that **silently intercept** Livewire method calls with the same name. A method named `commit()` on a Livewire component would appear to work (no error, no exception) but would never execute — the `/livewire/update` request would arrive with an empty `calls: []` array because Alpine's interceptor swallowed the method name before Livewire could dispatch it.

### Affected Keywords
Alpine.js v3 intercepts these at the component level:
- `commit` — intercepted as a store mutation keyword (the one caught here)
- `init`, `destroy` — lifecycle hooks
- `$data`, `$el`, `$refs`, `$store`, `$watch`, `$dispatch`, `$nextTick`, `$root`, `$id` — magic properties
- `data` — component data initializer

Methods `show()` and `hide()` are safe — they are not Alpine-reserved, despite being common DOM method names.

### Detection
The bug manifests as: `c.call('methodName')` resolves without error but no server-side method executes. The request body at `/livewire/update` will show `calls: []`. Compare with a working method whose name appears in the `calls` array.

### Prevention
Never name a public Livewire method with any Alpine-reserved keyword. When in doubt, prefix with a unique word (e.g., `confirmOnboarding` instead of `commit`, `togglePanel` instead of `toggle`).

### Scope
Only the Toshi component's `commit()` method was affected. All 43 other `wire:click` method names in `agent-toshi.blade.php` were audited and confirmed safe. This applies to ALL Livewire components in the app, not just Toshi — any new Livewire method named `commit`, `init`, or `data` would silently fail with the same symptom.

---

## Route Verification Lesson (July 2026)

`routes/superadmin.php` is entirely dead/commented out, but this does **not** mean superadmin routes don't exist — the actual live registrations are in `routes/web.php` lines 137–139 under a `prefix='superadmin'` group within a `Route::group(['middleware' => ['superadmin','auth'], ...])` block. This caused a false "dead route" conclusion earlier this session that was later corrected when `php artisan route:list --path=superadmin/dashboard` revealed 35 active superadmin routes.

It gets worse: `routes/admin.php` (870 lines) is also not loaded directly — it's loaded via `RouteServiceProvider::mapAdminRoutes()` which wraps it in a `prefix='admin'` group with its own middleware stack. `routes/superadmin.php` is loaded by `mapSuperadminRoutes()` the same way. Neither file's paths are relative to the project root — they're relative to the group prefix + any inline prefix in the file itself.

**Standing rule**: never conclude a route is dead by reading route FILES and inferring. Always confirm via `php artisan route:list --path=<path>` or by testing `route()` resolution directly, bypassing the file layer entirely. This codebase has route registrations split across `web.php`, `admin.php`, `superadmin.php`, `payroll.php`, `teacher.php`, and several more — file-based inspection alone is unreliable.

---

## Dual-Write Pattern: Leave/LessonPlan Approvals (July 2026)

`LeaveController` and `LessonPlanApprovalController` now write to **both** the legacy status field (`TeacherLeaveApplication.status`, LessonPlan's old approval tracking) **and** the unified `Approval` model, for backward compatibility during migration.

This is intentional but creates a drift risk: any future code that updates ONE of these without the other will cause the two to disagree (same failure mode as the `CurrentPlan`/`Subscription` divergence found earlier this session).

**Standing rule**: any new code touching leave or lesson plan approval status must update **both** fields, OR this should be scheduled for full consolidation (drop the legacy field, read/write only through `Approval`) once confidence is high enough — flagged as a post-sprint cleanup candidate, not urgent now.

`AssignmentApproval` remains fully on the legacy pattern (not migrated) — its Teacher-facing UI is Vue/API-based (`Teacher/Approval/AssignmentController`), requiring an API contract change that needs separate, explicit testing. Deferred, not forgotten.

---

## Standing Watch: "Click the Actual Button" (July 2026)

The Spatie ModelStates hydration bug (`$casts` missing `'state' => ApprovalState::class`) was initially misdiagnosed as "test methodology problem — the record was inserted via raw SQL, so state hydration failed." It was only caught as a real code bug because a second, more rigorous browser test insisted on verifying the actual button click, not just that the record appeared in the rendered table.

**Lesson**: A rendered record is not proof the corresponding action button works. The approve/reject buttons were invisible for every approval type (leave, lesson plan, homework) because `$approval->state` returned a string instead of a `Pending` object — but the record itself displayed fine. Only clicking the button would have revealed the gap.

**Standing rule for any approval-related work going forward**: verify the click, not just the display. A record rendering in a list proves the READ path works. It does not prove the WRITE path (approve, reject, transition, submit) works. Test both, or test neither.

---

## Decision: docs platform (2026-09-29)
- Docs platform (2026-09-29): VitePress for all docs, user manuals (/docs/help/) and contributor docs (/docs/community/), replacing Docsify; GitBook to be retired after its content is migrated and redirected. klassapp.xyz/help redirects to the Help section.

## Cloud hardening — object storage and log streaming (2026-09-29)
- PR #892: staging attaches the Laravel Cloud object storage bucket (see the private repo KlassApp-Foundation/internal or the Cloud dashboard) (private, EU, Cloudflare R2). The attach injects FILESYSTEM_DISK + AWS S3 variables; uploads land in R2 (live write/read verified on staging).
- Per-object 'public' visibility removed from uploadFile, putContents and profile avatar uploads (R2 rejects ACL headers); bucket-level visibility governs access.
- getFilePath resolves per disk: local /storage URLs, public bucket base URL, private bucket 30-minute signed URLs. getFilePathforDownload fixed to ($file, $disk = '') and reads the default disk; video and bulletin downloads updated. .env.example defaults FILESYSTEM_DISK=local.
- Logging: staging LOG_STACK switched from daily,nightwatch to laravel-cloud-socket,nightwatch so application logs stream to Laravel Cloud Logs (verified live via the Logs API) with Nightwatch kept; no local log file on Cloud. The same variable is set on production and applies on the next production deployment.
- Verification: storage suites shown failing without the change (5 failed, 2 passed) and passing with it (7 passed); full guard exit 0; CI Test Guard success.

### 2026-09-29 (later): #891 undone (#893); 51 local failures root-caused to shell env leaks; harness made leak-proof; damage audit
- **Work done**: (1) Per owner ruling that CI is the source of truth for `tests/known-failures.txt`, **#891 (137→51) was undone by [#893](https://github.com/KlassApp-Foundation/KlassApp/pull/893)** MERGED `6942afb9d6b0a65cb4c86e18b25d91d2e146c42d` (`merged: true` via API; `merged:true` CI green) — list back to the #889 empty state, handoff doc removed from the public repo (content copied to KlassApp-Foundation/internal). (2) Root-caused the 51 local-only failures: the workspace shell exports real `.env` values and phpunit.xml pinned vars without `force="true"`; locally `TOSHI_LLM_MODEL=gpt-4o-mini` + `TOSHI_LLM_BASE_URL=api.deepseek.com` reached `ToshiLlm` and its dual-provider consistency guard (`AmbiguousToshiLlmConfigException`) errored all 51 (Toshi Adversarial/Platform). Proof: emptying the two vars locally → subset OK; `env -i` run of the 51 → 38 fixed; remaining 13 (Platform approve/impersonate/ops-UI) = local `.env` APP_KEY invalid under clean env → `RuntimeException: Unsupported cipher` (shell's valid APP_KEY had been masking it). (3) **Harness PR**: phpunit.xml now pins every behaviour-relevant var `force="true"` to CI-effective values (dedicated committed test APP_KEY — test-only value, not a credential; CACHE_STORE=file because CI's Dotenv `.env.example` overrides the xml CACHE_DRIVER under immutability; QUEUE_CONNECTION=database to match CI); `scripts/test-guard.sh` gains: preflight ABORT when any unforced phpunit.xml var is shadowed by the shell, junit totals + skipped-test listing (answers "are the 51 skipped in CI?"), and optional gitignored `tests/known-failures.local.txt` for genuinely-unpassable-locally tests; Test Guard workflow now also runs on pushes to main and prints env-var NAMES (never values). (4) Read-only damage audit across the repo (owner-requested): no force pushes, no reopens, no direct-to-main pushes, all main pushes map to PR merges; #682/#788/#848/#890 Elijah-ug content NOT on main (#873 only); all 8 deleted PR branches restorable; staging = `6942afb9` (push-to-deploy ON — every merge auto-lands there), production = `dabfb80c` (#847) untouched; **#892 (object storage, parallel session, merge-commit style, CI green incl. failing-then-passing storage tests) flagged for human review** — hardening content (private buckets → 30-min signed URLs, visibility-guard scan test), reverts no protected work.
- **Files modified**: `phpunit.xml`, `scripts/test-guard.sh`, `.github/workflows/test-guard.yml`, `.gitignore`, `knowledge.md` (harness PR branch `fix/test-harness-env-leak-proof`).
- **Key decisions**: CI-effective pinning makes the force set a behavioural no-op in CI (phpunit values already won there; new entries pinned to `.env.example` values); per the owner's rule the shared known-failures list stays EMPTY — local-only escapes live in the gitignored file, never in CI's view; the #890 review is read-only (scratch branch locally, verdict recorded here, no comment posted without owner approval).
- **Status**: ✅ Done (pending PR CI + merge) — **local proof: the 51 former failures pass 51/51 (224 assertions) BOTH under the normal leaked shell AND under `env -i` (only HOME/PATH)**; preflight invariant verified: zero unforced phpunit.xml entries, so the abort path can only fire on future un-pinned additions. **#890 read-only review (scratch branch `scratch/890-review`, merge of `e727d8dd` clean, local only, nothing posted/merged)**: invite/security/admission suites all green on the scratch tree — CoAdminInvite 14, TeacherInvite 20, Invites 7, ClassTeacherInvite 3+14, Admission 25, plus #890's own TeacherSidebarRosterLinkTest 2 (85/85, 0 failures); diff touches only `config/navigation.php`, 4 Blade nav/member views, one new test — **no invites/webhooks/routes/harness surface**; flags: ships scratch docs (`revert.md`, `todayswork.md`, `tr-design.md`, `tr.md`), AI-authored `knowledge.md` session-log insertions (2026-09-23 teacher-branch notes), and a committed built CSS asset. Verdict: **technically safe, not merge-ready as-is** — needs a cleaned branch (strip scratch files + knowledge.md edits) and human review per rule #25. Draft review comment prepared for the owner, intentionally NOT posted.
- **Edge cases flagged**: two concurrent agent sessions drove the same GitHub account within minutes (#891/#892) — process risk worth a coordination rule; staging auto-deploys every merge (incl. #892's storage behaviour) — smoke check uploads/downloads on staging; junit `skipped` counting needs the new guard output to confirm whether any of the 51 are skipped rather than passing in CI.

## 2026-09-29 — Demo Academy (one demo school) + hard outbound-comms guard
- DemoAcademySeeder: the single canonical demo school (Demo Academy Uganda, is_demo) — a manual seeder, never a migration and never automatic (isolation test proves no other seeder, migration, or console wiring references it). Ugandan-realistic classes with streams, learners, staff, fee categories + payments, ten school days of attendance, and Term II EOT exams with marks; safe to re-run.
- DemoSchoolCommsGuard: hard block on all outbound WhatsApp, SMS, email and push for every is_demo school — email cancelled centrally by a MessageSending listener, SMS in MSG91::sendSMS, WhatsApp at every WhatsAppBusinessService send entry, push at both SendPushNotification senders. Covers the two demo schools already seeded on production automatically via the is_demo flag.
- tests/known-failures stays empty; new scripts/test-guard-compare.py makes STALE entries fail the guard (a listed-but-passing test = exit 2), and the guard script's mktemp template is once more BSD-safe (trailing Xs).
- Verification: Demo suites 20 passed; guard wiring shown failing-then-passing (5 failed -> 6 passed); full guarded suite + CI exercise the stale check end to end.
- Consolidation: ONE demo school going forward = Demo Academy Uganda. Production removal candidates (nothing deleted; owner decides): schools id 53 Lakeview Junior + id 54 Model Hill, their 26 users (ids 2315-2340, incl. 2 inactive synthetics), plus dependents; all their passwords are random-32 values stored nowhere, so nobody can log in today. Staging: demo-lakeview-junior + demo-model-hill retire in favour of Demo Academy; phase-4-roster-demo-school decision pending. Capture scripts target demo-academy-uganda.
### Demo consolidation (2026-09-29 evening)
- Data seeding stripped from the old demo migration (schema-only now); fresh migrate creates no schools/users (FreshInstallSeedsNoSchoolsTest). Demo data is seeded on purpose only.
- New demo:purge-schools command: dry-run first, prints the full inventory (schools, every user, per-table row ids), --force to delete, refuses non-is_demo schools, idempotent.
- Demo Academy Uganda extended with S.1-S.4, O-level subjects, 18 secondary learners (84 total) and 3 approved S.1 PLE entry records for secondary demos.
- phase-4-roster-demo-school renamed "Phase 4 Roster Test Fixture", is_test=1/is_demo=0 — never for captures; capture scripts target demo-academy-uganda.
- Docs handoff confirmed VitePress (klassapp.xyz/docs/help/ + /docs/community/), not Docsify.

### 2026-09-30: Staging URL + queued docs-domain redirect work
- **Staging canonical URL**: see the private repo KlassApp-Foundation/internal or the Cloud dashboard. The previous Cloud hostname still resolves. Capture and verification scripts should use the staging URL from the private repo KlassApp-Foundation/internal or the Cloud dashboard.
- **QUEUED (blocked on VitePress going live)** — docs domain work, add to the docs work when `klassapp.xyz/docs/` is actually VitePress (as of 2026-09-30 it still serves the Docsify shell, `/docs/help/` 404s, `docs.klassapp.xyz` has no DNS record):
  1. Add `docs.klassapp.xyz` as a production custom domain.
  2. Permanent **301** redirect `docs.klassapp.xyz/{path}` → `https://klassapp.xyz/docs/{path}`, path preserved.
  3. Test first on staging with a staging docs host before doing the production domain.
- **Staging noindex status (read-only check, 2026-09-30)**: staging currently sends **no** `X-Robots-Tag` header and renders **no** `<meta robots>` tag on `/`, `/login`, `/register`, `/password/reset`, 404, and `/contact` (redirect); `robots.txt` is open (`User-agent: * / Disallow:`) on both staging and production. No noindex mechanism exists in the codebase (only `tests/Feature/LandingAuthErrorCutoverTest.php:20` asserts landing pages do NOT contain `noindex,nofollow`).
- **PR #899 OPEN** (`feat/robots-noindex`, tip `29955e48`) — noindex switch `ROBOTS_NOINDEX` (default false = production unchanged). Global `AddRobotsNoindexHeader` middleware stamps `X-Robots-Tag: noindex, nofollow` on every response type (page/redirect/404/500/download); static `public/robots.txt` **removed** (edge serves `public/` before Laravel — confirmed via Cloud docs + empirical staging probe: static `etag`/`last-modified`/no session cookie/CF HIT vs Laravel-served 404 with session cookie) and replaced by a `/robots.txt` route (`Disallow: /` when on; byte-identical allow-all when off, with `no-cache, no-store, private` — `robots.txt` was edge-cached at CF HIT/age 1245). Tests: `tests/Feature/RobotsNoindexTest.php` (3 tests / 17 assertions OK); guarded full suite **1884 tests, 0 failures, exit 0**. **Pending ops step with merge: set `ROBOTS_NOINDEX=true` on the staging (and preview) environments** — this session had no Laravel Cloud access; until the var is set the switch is inert on staging. Post-deploy staging verify: `curl -sD- the staging environment (see the private repo KlassApp-Foundation/internal or the Cloud dashboard)/robots.txt`.

## Archive index

Older material, moved without edits. Not served on the docs site.

| Month | File | Lines |
|---|---|---|
| 2026-06 | [`docs/archive/knowledge/2026-06.md`](docs/archive/knowledge/2026-06.md) | 377 |
| 2026-07 | [`docs/archive/knowledge/2026-07.md`](docs/archive/knowledge/2026-07.md) | 4668 |
| 2026-08 | [`docs/archive/knowledge/2026-08.md`](docs/archive/knowledge/2026-08.md) | 2875 |
| 2026-09 | [`docs/archive/knowledge/2026-09.md`](docs/archive/knowledge/2026-09.md) | 4643 |
| 2026-10 | [`docs/archive/knowledge/2026-10.md`](docs/archive/knowledge/2026-10.md) | 1155 |
| 2026-11 | [`docs/archive/knowledge/2026-11.md`](docs/archive/knowledge/2026-11.md) | 187 |

