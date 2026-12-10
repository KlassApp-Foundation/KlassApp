# Academic flow (approved by Mucu 2026-11-30 with V2; imported-marks rule added 2026-12-01)

How marks move from a teacher's phone to a released report card. Live reference: `guidelines/academic-flow-v2.card.html` (card "Academic flow (proposed)"). Built only from existing components. Where the app differs, the app is changed to match this, one screen per pull request.

## The first rule: keep the flow as simple as possible (Mucu, 2026-12-01)

Fewest steps, taps and screens. If two screens can be one, make them one. If a step can happen by itself, it does, and the result is shown in words. One primary action per screen. Nothing rare on the main path: it lives behind one "More" or "Details" control. A teacher finishes marks entry without reading instructions. Where a rule below makes a screen more complicated, this rule wins and the rule is simplified.

## The four steps and the one component for each

| Step | Who | Screen parts (Canonical) |
|---|---|---|
| 1. Marks entry | Subject teacher | `ExamSetTabs`, `StatusBanner`, `MarkRow` on phones, `MarkField` + `SaveStatus` in a table on desktop |
| 2. Submit | Subject teacher | `Button` primary "Submit marks", `Badge` per subject |
| 3. Approve or send back | Class teacher | `Badge`, `Button` "Approve {subject}" and "Send back with a note", `Timeline` |
| 4. Release and report mix | Admin | `LockPill`, `StatusBanner` verified, `Button` "Release {exam set}", `ReportMix` |

## Rules (marks decisions already approved on 2026-11-22 are marked A)

1. A mark is "Saved" only after the server confirms it; until then "Not saved yet". A failed save never clears what was typed. (A)
2. A missing mark is an en dash and counts as 0. ABS is for attendance only and never appears on a marks screen. The control is `onToggleNoMark`; `absent`, `showAbs` and `onToggleAbsent` are retired names that still work. (A)
3. Every marks preview shows Total, grade points, Aggregate and Division. (A)
4. A subject that is not approved shows "Pending" on the learner's preview. (A)
5. Learners show the KLS number, never an internal id. Names follow V2-1 (`DisplayName`). Streams follow V2-6 ("Primary Five · E").
6. Phones use `MarkRow` with 48px controls; desktop uses `MarkField size="desktop"` (44px) in a table of six columns or fewer (V2-3). No table on phones: rows only.
7. Status is always in words. Colour and icon only support the words.
8. The class teacher sends a subject back only with a note, and the note shows in the `Timeline`. Resubmitting records the changed marks as "57 → 75".
9. Release locks the marks (`LockPill`), runs the record check, and tells parents. A released report keeps the report mix it was released with; changing the mix applies from the next release.
10. Offline: `StatusBanner variant="offline"` says how many marks are not saved yet. Marks stay on the phone and save by themselves.
11. Imported marks are reviewed before release (Mucu, 2026-12-01). Marks that an admin imports (for recording or any other reason) enter the same Approve step as submitted marks: they show in the class teacher's Approvals as "Imported by Admin" with the import date, and the class teacher approves or sends back like any subject. If the class has no class teacher, an admin other than the importer reviews. Release stays off for a subject until its imported marks are approved. There is no second path to release.
12. The audit line names the person and the action in words: "Imported by Grace Achieng · 28 Oct" and "Approved by Daniel Otieno · 29 Oct" for imported marks; "Released by Grace Achieng (Admin)" at release. The reason is written by the system, not typed, so Release stays one tap.
13. Record check: the main view says in words that the marks match the saved copy. The check code sits behind a "Details" control.
14. Tables: write rows with the design system's own table classes (`ds-table-ledger`). Rows written inside the `Table` tag are dropped by the browser. Logged as a gap.

## Verified

Card tested at 320, 360, 390, 414, 768 and 1280 px: no sideways overflow, no tap target under 44px, no script errors. Designs for all six screens exist on the canvas "KlassApp academic flow" (https://claude.ai/artifact/VbHJQRT2jDDkLZL4HExVWd). Not tested on real devices or in the live app.

## Open

- Specialist review before implementation (requested by Mucu 2026-12-01).
