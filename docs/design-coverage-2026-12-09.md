# Design coverage, 9 December 2026

Every page each role reaches from its menu, and whether it is on the new Ledger design. Sources: the menus in `config/navigation.php` and the routes, views and layouts they resolve to on `main` at `7e4f1e0`, plus a look-only walk through the admin menu on production (commit `18a4d752`, a demo school). Boards are the 10 December pack (`klassapp-boards-2026-12-10.zip`) unless the column says otherwise.

**Status values**

- **Ledger**: built from a December Ledger board and merged on `main`.
- **Old, admin-mvp**: the October admin-mvp redesign (`x-ka-*`, `ka-screen`, `people-list` components). Not yet on a Ledger board.
- **Old, legacy**: the forked GeGoK12 pages with the shared `ds-*` styles or older markup.
- **Draft**: a Ledger version exists in an open draft PR (listed at the end), waiting for Mucu's approval.

The Ledger shell (sidebar, top bar, page swap) is on for the teacher layout only (`@section('shell-class', 'ledger-shell')` in `layouts/teacher/layout.blade.php`). Admin, head teacher, parent and super admin pages use the earlier shell around their content.

## Everyone (signed out)

| Page | Path | Status | Board |
| --- | --- | --- | --- |
| Log in | `/login` | Ledger | 1 Log in (desktop, phone). Logo and required-marker differences are fixed in the log-in PR (task 4) |
| Request early access | `/early-access` | Ledger | 2 Request early access |
| Accept invite | `/invite/{kind}/{token}` | Ledger | 3 Accept invite |
| Forgot password (email, code, new password) | `/password/reset`, `/password/reset-code`, `/password/reset/{token}` | Ledger | 4 Forgot password A, B, C |
| Verify email | `/register/verify` | Ledger | 5 Verify email |
| Change password | `/account/password`, `/password/force-change` | Ledger | 6 Change password |
| System pages (404, 403, 419, 500, logged out) | errors, `/logged-out` | Ledger | 7 System pages |

## Admin

| Menu | Page | Path | Status | Board |
| --- | --- | --- | --- | --- |
| Dashboard | Dashboard | `/admin/dashboard` | Ledger | D1 (head teacher / admin; 1440, 1024, phone) |
| People | Students | `/admin/students` | Old, admin-mvp (people list) | C1, C2 (profile cards: compact list rows) |
| People | Student profile (from the list) | `/admin/students/{id}` | Old, admin-mvp (profile component from PR 5) | C1 to C3 (profile page). Task 5 builds it as a draft |
| Students | Admissions | `/admin/admissions` | Old, legacy | none |
| Students | Health records | `/admin/health` | Old, legacy | none |
| People | Teachers and staff | `/admin/teachers` | Old, admin-mvp (people list) | C1, C2 (list rows) |
| People | Parents | `/admin/parents` | Old, admin-mvp (people list) | C1, C2 (list rows) |
| Classes and subjects | Classes and streams | `/admin/classes` | Old, admin-mvp | none |
| Classes and subjects | Subjects | `/admin/subjects` | Old, legacy | none |
| Classes and subjects | Timetable | `/admin/timetable` | Old, legacy | none |
| Classes and subjects | Calendar | `/admin/calendar` | Old, legacy | none |
| Academics | Attendance | `/admin/attendance` | Old, legacy | none |
| Exams and reports | Exams | `/admin/exams` | Old, legacy | none |
| Exams and reports | Exam sets | `/admin/exams/sets` | Old, admin-mvp. Draft #1494 | X1 (list), X2 (one exam set) |
| Exams and reports | Exams and marks | `/admin/marks` | Old, admin-mvp | none |
| Exams and reports | Release marks | `/admin/marks/releases/new` | Old, admin-mvp. Draft #1468 | R7 Release options (A, B) |
| Exams and reports | Mark submissions | `/admin/marks/submissions` | Ledger (shared with teacher Review marks, PR 2) | Ledger handoff 2 December, section 4 (not in this pack) |
| Exams and reports | Grading | `/admin/grades` | Old, legacy | none |
| Exams and reports | Report cards | `/admin/reports/cards` | Old, admin-mvp | none |
| Academics | Library | `/admin/library/books` | Old, legacy | none |
| Money | Fees | `/admin/fees/payments` | Old, admin-mvp | none |
| Money | Unmatched payments | `/admin/fees/payments/unmatched` | Old, legacy | none |
| School | WhatsApp | `/admin/whatsapp/dashboard` | Old, admin-mvp | none |
| School | Approvals | `/admin/approvals` | Old, admin-mvp | none |
| School | Transport | `/admin/transport` | Old, legacy | none |
| Settings | Settings | `/admin/settings` | Old, admin-mvp (settings cards) | none |
| Settings | School details | `/admin/schooldetails` | Old, legacy | none |
| Settings | Academic years and terms | `/admin/academics` | Old, legacy | none |
| Settings | Data exports | `/admin/reports` | Old, legacy | none |
| (every page) | Toshi, closed | strip at the foot of each page | Old (K edge handle, Meet Toshi pill). Draft #1502 | T4 (HT, CT, Marks, Persist, Phone) |
| (top bar) | Year switch | every page | Old behaviour: changes the year for the whole school. Draft #1495 | none (review finding P2) |

## Head teacher

The head teacher (sub-admin) gets the admin menu above, with the same pages and statuses. Their dashboard is `/subadmin/dashboard`, which renders the same D1 partial as the admin dashboard: **Ledger**, board D1.

## Class teacher

Teacher layout, on the Ledger shell.

| Menu | Page | Path | Status | Board |
| --- | --- | --- | --- | --- |
| Dashboard | Class teacher dashboard | `/teacher/dashboard` | Ledger | D2 (CT; 1440, 1024, phone) |
| Classes | My classes | `/teacher/classes` | Old, legacy (inside the Ledger shell) | none |
| Timetable | Timetable | `/teacher/timetable` | Old, legacy | none |
| Attendance | Register | `/teacher/attendance` | Old, legacy | none |
| Exams | Create exam | `/teacher/exam/create` | Old, legacy | none |
| Homework | Homework | `/teacher/homeworks` | Old, legacy | none |
| Marks | Marks list | `/teacher/exam/marks` | Old, admin-mvp | none |
| Marks | Marks entry sheet | `/teacher/exam/{exam}/marks/enter` (from the list) | Ledger (PR 1) | Ledger handoff 2 December, section 3 (not in this pack) |
| Review marks | Review marks list and review | `/teacher/marks/approvals` | Ledger (PR 2) | Ledger handoff 2 December, section 4 (not in this pack) |
| Report cards | Report cards | `/teacher/reports/cards` | Old, admin-mvp | none |
| Class streams | Class streams | `/teacher/class-streams` | Old, legacy | none |
| Notices | Notices | `/teacher/notices` | Old, legacy | none |
| Events | Events | `/teacher/events` | Old, legacy | none |
| (every page) | Toshi, closed | | Old. T4 covers teachers; #1502 does admin and head teacher only | T4 CT, T4 Marks |

## Subject teacher

The same teacher menu without Exams, Review marks and Report cards (those are class teacher only). Everything else is as for the class teacher. The dashboard is the subject teacher view at `/teacher/dashboard`: **Ledger**, board D3 (ST).

## Parent

| Menu | Page | Path | Status | Board |
| --- | --- | --- | --- | --- |
| Dashboard | Home | `/parent/dashboard` | Ledger | D4 (PA; 1440, 1024, phone) |
| Marks | Child's marks and report | `/parent/children/{id}/grades` | Old, admin-mvp (family marks). Draft #1493 | R6 Parent (1440, 1024, 390) |
| Attendance | Child's attendance | `/parent/children/{id}/attendance` | Old, admin-mvp | none |
| Fees | Child's fees | `/parent/children/{id}/fees` | Old, admin-mvp | none |
| Children | Children | `/parent/children` | Old, legacy | none |

Parents also use WhatsApp, which has no board here.

## Super admin

| Menu | Path | Status | Board |
| --- | --- | --- | --- |
| Dashboard | `/superadmin/dashboard` | Old, admin-mvp (KPI cards) | none |
| Schools | `/superadmin/academics/schools` | Old, legacy | none |
| Subscriptions | `/superadmin/reports/subscriptions` | Old, legacy | none |
| Plans | `/superadmin/setting/plans` | Old, legacy | none |
| Reports | `/superadmin/reports` | Old, legacy | none |
| Mail list | `/superadmin/mail-list` | Old, legacy | none |
| Settings | `/superadmin/settings` | Old, legacy | none |

Other roles (student, alumni, librarian, receptionist, accountant) are outside this inventory. All their pages are Old.

## Open draft PRs

| PR | Branch | Board | What it changes |
| --- | --- | --- | --- |
| [#1468](https://github.com/KlassApp-Foundation/KlassApp/pull/1468) Redesign report card release | `feat/release-redesign` | R7 | Ledger PR 3. The release form, list and detail use the shared `ka-card`, `ka-table` and `ds-btn` styles. The page-level `marks-releases/_styles.blade.php` and the unused `preview.blade.php` are deleted. It adds Cancel and Change for a scheduled release (cancelling unlocks the marks), shows the release time on the detail page, and lists failed WhatsApp sends one per row, each with its own Try again. Admin and teacher routes. |
| [#1502](https://github.com/KlassApp-Foundation/KlassApp/pull/1502) Toshi closed state follows board T4 | `feat/toshi-closed-t4` | T4 | Closed, Toshi becomes one "Ask Toshi" button in a 64px strip at the foot of every admin and head teacher page. The K edge handle, the Meet Toshi pill, its script and their CSS are deleted. Teachers follow in their own PR. |
| [#1493](https://github.com/KlassApp-Foundation/KlassApp/pull/1493) Parent Marks: each earlier released sitting opens to its full marks table | `fix/parent-earlier-sittings` | R6 | Review finding P5. Each earlier released sitting becomes its own closed card (name and average) that opens to the full marks: division, aggregate, the table on a wide screen and subject rows on a phone. One shared partial for the latest and earlier sittings; the old list goes. |
| [#1495](https://github.com/KlassApp-Foundation/KlassApp/pull/1495) The top-bar year switch changes only what that person views | `fix/year-view-per-person` | none (P2) | Review finding P2. The year switch stores the viewed year in the person's session instead of one school-wide override. Switching back clears it. It accepts only a year of the person's own school. The school's current year is still set only in Settings. |
| [#1494](https://github.com/KlassApp-Foundation/KlassApp/pull/1494) Exam sets: list and set page from boards X1 and X2 | `claude/exam-sets` | X1, X2 | An exam set becomes one exam type in one term (migration adds `exam_type_id`, `starts_on`, `ends_on`; safe to run twice). The list has a term picker, Add exam set, a summary line and one row per set (dates, results, status, actions), with cards on phones. The set page shows status, facts and per-class progress. Old links redirect. |

All five are drafts for Mucu's approval, and all five were in conflict with `main` on 9 December.

## Boards with no page yet

- C1 to C3 (profile cards and the profile page): task 5 builds the student profile as a draft.
- X1, X2 (#1494), R7 (#1468), R6 (#1493), T4 (#1502): drafts above.
