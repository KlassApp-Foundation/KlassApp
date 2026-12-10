# Canonical map V2 (proposed 2026-11-29, approved by Mucu 2026-11-30)

**Status: approved by Mucu on 2026-11-30.** Goal: for every part of the system there is exactly one source. Everything else is marked Superseded and is not built from. Nothing is deleted by this map. Files are removed only when you choose to, in the page's Files.

How to read it: **Canonical** is the one place to build from and to edit. **Superseded** is kept as history only. Where a Superseded file disagrees with the Canonical one, the Canonical one wins.

## 1. Foundations

| Part | Canonical | Superseded (do not build from) |
|---|---|---|
| Colour, type, spacing, radius, shadow values | `tokens.json` (edit here or on the page) | `tokens/*.css` and any literal hex in a guideline or handoff |
| Token stylesheet | `tokens.css` (generated from `tokens.json`) | hand-edited copies |
| Component styles | `components/bundle.css` plus `styles/tables-v2.css`, `styles/controls-v2.css`, `styles/feedback-v2.css` and, last, `styles/v2.css` (wins where it overrides) | none |
| The app's original stylesheet | `styles/classes.css`, reference for what production ships today | not for new work |
| Brand marks and logos | `assets/brand/` | logo copies inside handoff folders, `Toshi Tower.html`, `KlassApp Social Media Kit.html` |
| Voice and wording | README sections Content fundamentals, plus rules V2-1 to V2-8 once approved | wording in older handoffs |

## 2. Components: one folder each

Canonical: `components/<Name>/` (README, preview, types) and the single `components/bundle.js`. These twenty-four are the only components: Button, Card, Badge, FormGroup, Checkbox, KpiCard, Table, Icon, Logo, WhatsAppMark, GoogleDriveMark, SlackMark, the seven marks components (MarkRow, MarkField, StatusBanner, ExamSetTabs, ReportMix, Timeline, LockPill) and the five V2 components built 2026-11-29 (DisplayName, ActionMenu, ListGroup, NotRecorded, ClassLabel).

Superseded: the grouped duplicates `components/actions/`, `components/brand/`, `components/core/`, `components/data-display/`, `components/forms/`, `components/surfaces/` (the same components as .jsx, .prompt.md and .card.html). Where a grouped file says something the folder README does not, move that line into the folder README first, then treat the grouped file as history.

Known conflicts inside the canonical folders, to settle at approval:

| Conflict | Where | Proposed single answer |
|---|---|---|
| Button labels in Title Case ("Save Changes") vs sentence case | Button README and content fundamentals vs V2-8 | Sentence case everywhere ("Save changes") |
| `success` button variant | listed in the variants line, also marked retired | Retired (renders as primary); keep the other five: primary, danger, warning, outline, ghost |
| Button `loading` and `v2` | marked "proposed" | Approve into the Button, or drop |
| Icon set | Heroicons v1 now, "to be re-pointed at Lucide" | Decide once; until then Heroicons v1 |
| Table | `Table` component, `.ds-table-ledger`, and the tables-v2 pagination classes | One Table: ledger style, `dt-*` pagination, card layout under 767 px |


## Academic flow

Canonical: `guidelines/academic-flow-v2.md` (rules) and `guidelines/academic-flow-v2.card.html` (live reference). Both are built only from the components above. Approved 2026-11-30; imported-marks review rule added 2026-12-01. There is no second version of the flow anywhere else in the system.

## 3. Screens and templates

| Area | Canonical | Superseded |
|---|---|---|
| Admin pages | `concepts/admin-mvp` with `guidelines/handoff-2026-10-08-admin-mvp-combined.md` | `ui_kits/school-dashboard`, `templates/school-dashboard`, `concepts/profiles/account-dashboard.html`, `concepts/profiles/dashboard-v2.html` |
| Marks and report screens | the seven marks components and their READMEs | marks layouts inside older handoffs |
| Toshi panel | the approved decisions in the README (docked, green, top-bar launcher) | `Toshi Tower.html`, `concepts/toshi-tower`, `concepts/toshi-orbit`, `ui_kits/toshi-assistant`, `concepts/toshi-mobile` unless a decision says otherwise |
| Onboarding | `ui_kits/onboarding-wizard` until a redesign is approved | none yet |
| Emails | `concepts/emails` | duplicates under `klassapp-handoff-*` folders |
| Public pages and landing | `concepts/public-pages` | `concepts/landing-*`, `concepts/hero-*`, landing audit files |
| Formal documents, pitch deck, records page | `templates/formal-document`, `templates/pitch-deck`, `templates/records-page` | copies of their `ds-base.js` and `support.js` inside each template are one shared file and should become one |

## 4. Specs and handoffs

The roughly 25 dated files in `guidelines/` and the 10 `klassapp-handoff-*` folders overlap: the same handoff appears in `guidelines/` and in a `klassapp-handoff-*` folder. (A third copy under `klassapp-handoff-2026-09-29/specs/` was removed as an exact duplicate on 2026-12-01; see `guidelines/packaging-2026-12-01.md`.) Proposed:

- Canonical: the README's Approved decisions log, the admin MVP combined handoff, and `guidelines/handoff-2026-11-29-v2-rules.md` once approved.
- Superseded: every other dated handoff, every `klassapp-handoff-*` folder, `usage-audit`, `task-c-progress`, `landing-polish-*`. They stay as history. Their approved content should be carried into the log, with a date, as each is next needed.

## 5. What the repo mirrors

`design/system/` in the repo mirrors the Canonical column only. Superseded items stay in the repo marked "Not approved" and are not built from. After approval, the mirror is updated with the drift check and a changelog line, as `design/README.md` says.

## Maintenance rule

Adding something new means: say which Canonical item it replaces or extends. If it replaces one, mark the old one Superseded in this map in the same change. A part may never have two Canonical entries.
