# Design coverage, 9 December 2026

Updated 10 December 2026: statuses refreshed to `main` at `a10b072e`, and every page now points at its board folder in `design/system/screens/` (the 10 December pack, mirrored into the repo in the design-system PR).

Every page each role reaches from its menu, and whether it is on the new Ledger design. Sources: the menus in `config/navigation.php` and the routes, views and layouts they resolve to on `main` at `a10b072e`, plus a look-only walk through the admin menu on production (commit `18a4d752`, a demo school). Boards live in `design/system/screens/` unless the column says otherwise.

**Status values**

- **Ledger**: built from a December Ledger board and merged on `main`.
- **Old, admin-mvp**: the October admin-mvp redesign (`x-ka-*`, `ka-screen`, `people-list` components). Not yet on a Ledger board.
- **Old, legacy**: the forked GeGoK12 pages with the shared `ds-*` styles or older markup.
- **Draft**: a Ledger version exists in an open draft PR (listed at the end), waiting for Mucu's approval.

The Ledger shell (sidebar, top bar, page swap) is on for the teacher layout only (`@section('shell-class', 'ledger-shell')` in `layouts/teacher/layout.blade.php`). Admin, head teacher, parent and super admin pages use the earlier shell around their content. The shell board is `design/system/screens/admin-shell/` (Shell-1440, Shell-Phone).

## Everyone (signed out)

Boards: `design/system/screens/account-access/`.

| Page | Path | Status | Board |
| --- | --- | --- | --- |
| Log in | `/login` | Ledger | `screens/account-access/1-Log-in-*` |
| Request early access | `/early-access` | Ledger | `screens/account-access/2-Request-early-access-*` |
| Accept invite | `/invite/{kind}/{token}` | Ledger | `screens/account-access/3-Accept-invite-*` |
| Forgot password (email, code, new password) | `/password/reset`, `/password/reset-code`, `/password/reset/{token}` | Ledger | `screens/account-access/4-Forgot-password-*` |
| Verify email | `/register/verify` | Ledger | `screens/account-access/5-Verify-email-*` |
| Change password | `/account/password`, `/password/force-change` | Ledger | `screens/account-access/6-Change-password-*` |
| System pages (404, 403, 419, 500, logged out) | errors, `/logged-out` | Ledger | `screens/account-access/7-System-pages-*` |

## Admin

| Menu | Page | Path | Status | Board |
| --- | --- | --- | --- | --- |
| Dashboard | Dashboard | `/admin/dashboard` | Ledger | `screens/dashboards/D1-HT-*` |
| People | Students | `/admin/students` | Old, admin-mvp (people list); empty state Ledger since #1518 | `screens/student-profile/` (list rows) |
| People | Student profile (from the list) | `/admin/students/{id}` | Ledger (#1513 header, #1520 tabs) | `screens/student-profile/` (C1–C3) |
| Students | Admissions | `/admin/admissions` | Old, legacy | none |
| Students | Health records | `/admin/health` | Old, legacy | none |
| People | Teachers and staff | `/admin/teachers` | Old, admin-mvp (people list); empty state Ledger since #1518 | `screens/student-profile/` (list rows) |
| People | Parents | `/admin/parents` | Old, admin-mvp (people list); count includes WhatsApp parents since #1517, empty state Ledger since #1518 | `screens/parents/` |
| Classes and subjects | Classes and streams | `/admin/classes` | Old, admin-mvp | none |
| Classes and subjects | Subjects | `/admin/subjects` | Old, legacy | none |
| Classes and subjects | Timetable | `/admin/timetable` | Old, legacy | none |
| Classes and subjects | Calendar | `/admin/calendar` | Old, legacy | none |
| Academics | Attendance | `/admin/attendance` | Old, legacy | none |
| Exams and reports | Exams | `/admin/exams` | Old, legacy | none |
| Exams and reports | Exam sets | `/admin/exams/sets` | Ledger (#1494, #1519) | `screens/exam-sets/` (X1, X2) |
| Exams and reports | Exams and marks | `/admin/marks` | Old, admin-mvp | none |
| Exams and reports | Release marks | `/admin/marks/releases/new` | Ledger (#1468) | `screens/release/R7-*` |
| Exams and reports | Mark submissions | `/admin/marks/submissions` | Ledger (shared with teacher Review marks, PR 2) | `screens/academic-flow/` (2-Submit, 3-Approve) |
| Exams and reports | Grading | `/admin/grades` | Old, legacy | none |
| Exams and reports | Report cards | `/admin/reports/cards` | Old, admin-mvp | none |
| Academics | Library | `/admin/library/books` | Old, legacy | none |
| Money | Fees | `/admin/fees/payments` | Old, admin-mvp | none |
| Money | Unmatched payments | `/admin/fees/payments/unmatched` | Old, legacy | none |
| School | WhatsApp | `/admin/whatsapp/dashboard` | Old, admin-mvp | none |
| School | Approvals | `/admin/approvals` | Old, admin-mvp | `screens/approvals/` |
| School | Transport | `/admin/transport` | Old, legacy | none |
| Settings | Settings | `/admin/settings` | Old, admin-mvp (settings cards) | none |
| Settings | School details | `/admin/schooldetails` | Old, legacy | none |
| Settings | Academic years and terms | `/admin/academics` | Old, legacy | none |
| Settings | Data exports | `/admin/reports` | Old, legacy | none |
| (every page) | Toshi, closed | strip at the foot of each page | Ledger (#1502, #1515): one Ask Toshi launcher | `screens/toshi/` (T4) |
| (top bar) | Year switch | every page | Per-person viewed year (#1495, #1515) | none (review finding P2) |
| (shell) | Sidebar, top bar, page swap | every page | Old; teacher shell is Ledger | `screens/admin-shell/` |

## Head teacher

The head teacher (sub-admin) gets the admin menu above, with the same pages and statuses. Their dashboard is `/subadmin/dashboard`, which renders the same D1 partial as the admin dashboard: **Ledger**, `screens/dashboards/D1-HT-*`. Shell board: `screens/admin-shell/`.

## Class teacher

Teacher layout, on the Ledger shell (`screens/admin-shell/`).

| Menu | Page | Path | Status | Board |
| --- | --- | --- | --- | --- |
| Dashboard | Class teacher dashboard | `/teacher/dashboard` | Ledger | `screens/dashboards/D2-CT-*` |
| Classes | My classes | `/teacher/classes` | Old, legacy (inside the Ledger shell) | none |
| Timetable | Timetable | `/teacher/timetable` | Old, legacy | none |
| Attendance | Register | `/teacher/attendance` | Old, legacy | none |
| Exams | Create exam | `/teacher/exam/create` | Old, legacy | none |
| Homework | Homework | `/teacher/homeworks` | Old, legacy | none |
| Marks | Marks list | `/teacher/exam/marks` | Old, admin-mvp | none |
| Marks | Marks entry sheet | `/teacher/exam/{exam}/marks/enter` (from the list) | Ledger (PR 1) | `screens/academic-flow/` (1-Marks) |
| Review marks | Review marks list and review | `/teacher/marks/approvals` | Ledger (PR 2) | `screens/academic-flow/` (3-Approve) |
| Report cards | Report cards | `/teacher/reports/cards` | Old, admin-mvp | none |
| Class streams | Class streams | `/teacher/class-streams` | Old, legacy | none |
| Notices | Notices | `/teacher/notices` | Old, legacy | none |
| Events | Events | `/teacher/events` | Old, legacy | none |
| (every page) | Toshi, closed | | Old on teacher pages; admin/head teacher Ledger since #1502/#1515 | `screens/toshi/` (T4 CT, T4 Marks) |

## Subject teacher

The same teacher menu without Exams, Review marks and Report cards (those are class teacher only). Everything else is as for the class teacher. The dashboard is the subject teacher view at `/teacher/dashboard`: **Ledger**, `screens/dashboards/D3-ST-*`.

## Parent

| Menu | Page | Path | Status | Board |
| --- | --- | --- | --- | --- |
| Dashboard | Home | `/parent/dashboard` | Ledger | `screens/dashboards/D4-PA-*` |
| Marks | Child's marks and report | `/parent/children/{id}/grades` | Ledger (#1493) | `screens/release/R6-*` |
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

The five drafts listed on 9 December all merged by 10 December: #1468 (release, R7), #1502 (Toshi closed, T4), #1493 (parent marks, R6), #1495 (per-person year switch), #1494 (exam sets, X1 and X2).

## Boards with no page yet

- `screens/admin-shell/` — the Ledger shell for admin and head teacher pages.
- `screens/approvals/` — the Approvals inbox (parent link and change requests, leave, lesson plans, tasks; marks stay on their own pages).
- `screens/parents/` — the Parents list, add and import.
- `screens/landing-d1/` — landing boards, built section by section in the landing PRs.
