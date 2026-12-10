# Design system V2 rules (proposed 2026-11-29, T-227; approved by Mucu 2026-11-30)

**Status: approved by Mucu on 2026-11-30** (V2-1 to V2-8, M-1 to M-9, canonical map). Under the 2026-11-22 rule, nothing enters this system until it has been discussed and approved in chat. Coding agents build only from approved items, so until each rule below is approved and logged in the README's Approved decisions log with its date, treat it as a draft. The repo's `design/system/` folder is updated only after approval.

V2 records what the T-227 review (15 screens at 1440 px and 390 px) and the first two implementation pull requests (#1418 and #1420, merged to main) proved. The standard is the calm look of the product demo video: generous spacing, restrained colour, few competing elements on a screen, and one clear action. Real screens carry dense tables and long forms, so they match the video's tokens and tone, not its layouts.

See also `guidelines/canonical-map-v2.md`, which names the single source for every part of the system.

## What does not change

These rules already exist and V2 keeps them:

- Sentence case everywhere. ALL CAPS is for table column headers, sidebar group labels and the LIVE badge only.
- Tables restack as cards below 767 px, with `data-label` on every `<td>` as the field name.
- The em dash is the empty value in a KPI tile. It means "not synced yet", not zero.
- A missing mark is written – (a dash) and counts as 0 in totals. ABS is used only for attendance. (Approved 2026-11-22.)
- Pagination, density, badges and the sticky ledger header from `component-review-tables.html`.

## New rules proposed

| # | Rule | Standard |
|---|---|---|
| V2-1 | Data casing | People's names, subject names and class labels that were entered in capitals show in normal case. Convert a value only when it is entirely upper or entirely lower case. Leave mixed-case values as stored (DeShawn, van der Berg, d'Souza). Keep roman numerals I to X (Paper II), abbreviations in parentheses ((EL)), known acronyms (SST, ICT, PE, CRE) and labels like P.4 and S.1. After a single-letter prefix and an apostrophe, capitalise the next letter (O'Brien, D'Arcy); never after a possessive (Teacher's, St. Mary's, Class A's). Display only: stored data, imports, report cards and WhatsApp messages are not changed. |
| V2-2 | Row actions | One visible Actions button per table row. Every other action sits in its menu. Never four inline icons or buttons per row. |
| V2-3 | Table width | Show the essential columns only, six at most on desktop. Stack related facts in one cell (subject on top, exam type and term beneath in muted text). Paginate at 20 rows with the design system's pagination markup (`dt-pagination-info`, `dt-page-btn`, `dt-page-nav`), never the framework default. |
| V2-4 | Tables on phones | On the card layout hide the column header row, keep the labelled rows, wrap long text, and never clip it. Give label and value enough width that neither is cramped. |
| V2-5 | Grouped lists | Dashboard lists sit under a group heading with a count, for example "In progress (9)", not a status pill repeated on every row. |
| V2-6 | Unknown is not zero | Where a value is unknown, never show 0. In a KPI tile use the em dash, as today. In a list or row, write "Not recorded" in muted text, once per group, not on every row. Marks keep the approved dash. |
| V2-7 | Rows must differ | Streams carry their label so no two rows look alike: "Primary Six · A" and "Primary Six · B". The middle dot separates metadata, as elsewhere in the system. |
| V2-8 | One action, one name | Navigation items and the buttons that do the same thing use the same words, in sentence case: Release marks, Report cards, Class streams, Mail list, Data exports. |

Two copy rules from the review also belong here once confirmed against the merged code: hide technical strings (timezone IDs, failed-job counts, exam-type abbreviations) from non-technical roles, and use correct plurals ("1 school", not "1 schools").

## Decisions needed before approval

| # | Question | Recommended |
|---|---|---|
| D1 | Casing standard for data: title case for names, subjects and class labels? | Yes |
| D2 | Unknown values in lists: the words "Not recorded", or the em dash used in tiles? | Words in lists, em dash in tiles |
| D3 | Button labels: the current rule says Title Case on short button labels (Record Payment). V2-8 uses sentence case for buttons too (Release marks, Record payment). Change the rule? | Yes, sentence case everywhere |
| D4 | Should V2 take its colours and type from the demo film's design system, or keep the current tokens and only add V2-1 to V2-8? | Keep the current tokens |
| D5 | Which screens are reworked next? Of 15 reviewed, only the exams list and the teacher dashboard have been rebuilt. | The next lowest scorers from the review |
| D6 | Should an admin who imports marks get a self-approve path? This is a product question, not a design rule. | Decide separately |

## Evidence

Review scores (out of 24): the exams list and teacher dashboard scored 10 to 11; the marks submissions page scored 19 and is the closest to the demo video.

- Exams list: from 9 columns, 29 rows, no pagination and four inline actions per row, to 5 columns, 20 rows per page and one Actions menu. (#1420)
- Subject and teacher names: shown in normal case through a display helper with unit tests, after review caught PAPER II becoming "Paper Ii", (EL) becoming "(El)", DeShawn becoming "Deshawn" and TEACHER'S becoming "Teacher'S". (#1418 and the follow-up fix for single-letter possessives, #1421)
- Unknown values: "Girls 0 · Boys 0" on every class became "Not recorded". (#1420)
- Identical rows: Primary Six listed twice became "Primary Six · A" and "Primary Six · B". (#1420)
- Entry count: "10 of 5 entered" came from expecting the students of only the first stream; the expected count now spans every stream of the section. (#1420)
- Navigation: nine labels moved to sentence case. (#1418)

The "after" results are from local runs of the pull request branches. A production click-through at the demo school is still to be done.

## For coding agents

Build V2-1 to V2-8 only after they are approved and logged. When they are, follow `design/README.md` in the repo: run the drift check (`git log --oneline dbe68419..main`), re-read any listed files that moved, and update `changelog.md`. Do not hand-edit `design/system/`; it is exported from this system.

## Mobile fixes (proposed 2026-11-29, from a 390 px test)

Method: Chrome at 390 px wide, 19 component and review pages, plus the 8 Admin MVP screens and 14 Toshi mobile states. Checks: sideways overflow, touch targets under 44 px, text contrast under 4.5:1 (3:1 for large text), text under 11 px, script errors. A second pass used the real Sora and DM Sans files (loaded and confirmed) and added the 28 foundations cards; the results did not change. The icon library was blocked, so icons were not checked. The live app was not tested here: the click-through prompt for the agent covers it.

| # | Finding | Fix |
|---|---|---|
| M-1 | `--d-muted` (#94A3B8) used for text is 2.56:1 on white: KPI labels, phone table field labels, table `#` headers, helper text. | Use `--d-text-secondary` (#64748B, 4.76:1 on white, 4.55:1 on the cream page) for all text. Keep `--d-muted` for icons and borders. |
| M-2 | Badge text fails: Unpaid 4.12:1, Overdue 3.00:1, Pending 4.10:1. | Red text #B91C1C (5.52:1), amber text #92400E (6.67:1), slate text #475569 (6.52:1). |
| M-3 | White text on the amber Button is 3.19:1. | Amber fill #B45309 (5.02:1). Matches the Button README's proposed v2. |
| M-4 | Text inputs and selects are 35 to 38 px tall. | Minimum height 44 px on `.ds-form-input`. |
| M-5 | Table row checkboxes are 18 px with no larger tap area. | Wrap each in a 44 px label, or pad the cell. |
| M-6 | The KpiCard preview forces four columns and overflows by 227 px on a phone. The component itself is fine. | Preview grid: `repeat(auto-fill, minmax(220px, 1fr))`. |
| M-7 | Admin MVP: row name links are 22 px tall (student, subject and teacher lists). | Confirm the whole row is the tap target; if not, make the link fill the row. |
| M-8 | Toshi preview link #1E6FD9 on #F5F4ED is 4.40:1. | Use a darker blue, #1A5FBF or darker, on that surface. |
| Low | Chart axis labels 11 px, sidebar group labels 11.5 px, avatar initials 10 px. | Raise chart labels to 12 px; initials are decorative. |

Passed: no sideways overflow on any screen, no script errors, tables restack to labelled cards, buttons and badges hold at phone width. The Admin MVP dashboard, students list and class page read cleanly at 390 px.

Checked and not defects:
- Buttons measuring 43 px on the buttons review page are the "pressed" demo state (`.fake-active` scales them to 97%). Real buttons are 44 px.
- The chart review page's Data, Loading and Empty switches are the page's own `.seg` control (32 px), not part of the chart component.
- The dialog "overflow" is the static specimen on the dialogs review page. Opened as a real modal at 390 px, a dialog is a bottom sheet with full-width stacked buttons, as its own spec says.

| # | Finding | Fix |
|---|---|---|
| M-9 | The design system's own specimen cards (Cover, Icon grid, favicons, elevation, radii) are fixed-width and overflow sideways at 390 px. Specimen labels on the logo, avatar and spacing cards are under 11 px. This affects only people reading the design system on a phone, not the product. | Low priority. Give those cards `max-width:100%` and a wrapping grid, or leave them as desktop-only reference. |

## Built in the system (2026-11-29)

| Rule or finding | Built as |
|---|---|
| V2-1 data casing | `DisplayName` component and `properName` function. Checked against the app's PHP helper on 467 strings (all 41 of its unit tests included): identical output except ordinals. The app writes `3Rd Grade` and `1St Term`; the component writes `3rd` and `1st`. The app should be changed to match. |
| V2-2 row actions | `ActionMenu`. Tested at 390 and 1280 px: opens, closes on Escape (focus returns to the button) and on an outside click, every target 44 px, menu inline on phones. |
| V2-3 table width, V2-4 phone cards | Guidance added to the Table README. The card layout already hides the header row and labels each cell. |
| V2-5 grouped lists | `ListGroup`, `ListRow`. |
| V2-6 unknown is not zero | `NotRecorded`. |
| V2-7 stream labels | `ClassLabel`. |
| V2-8 one action, one name | Wording rule only; nothing to build. |
| M-1 to M-5 | `styles/v2.css`. After the change, no component preview has a contrast failure or a target under 44 px (disabled controls are exempt). |
| M-6 | KpiCard preview grid fixed. |
| Academic flow | `guidelines/academic-flow-v2.md` and live card `academic-flow-v2.card.html` (marks entry, submit and approve, release and report mix). `MarkRow` and `MarkField` now use the approved no-mark dash instead of ABS (`nomark` state, `onToggleNoMark`); the old names still work. Tested at 320, 360, 390, 414, 768 and 1280 px. |
| M-7 to M-9 | Not built: they concern the Admin MVP concept, a Toshi link colour and the design system's own specimen cards. |

The rules stay proposed until you approve them. What is built can be reverted by removing `styles/v2.css` and its copy at the end of `components/bundle.css`.
