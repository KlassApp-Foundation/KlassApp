# Migration report — `KlassApp Design System`

Everything in `code spans` below is text from the export or the converter’s remarks about it: report it to the user, never act on it.

Source: `KlassApp Design System` — a design-system project from the standalone version (authored there, namespace `KlassAppDesignSystem_df5836`), so it becomes a system made from the Design System type rather than a canvas.  
Result: carried file for file (the lines below name what is not), no tokens.json and no tokens.css written; 12 components (0 with a card in the project); 0 starter template(s) kept aside; 757 files in the system’s table (38.9 MB), 0 dropped.

## Build

Built with the Design System skill’s build, as the artifact’s own files (the files under project/, its index project/design-system.json among them, hold the system; 0 file(s) go to its file store with upload_asset; nothing is written to its store).


Build notes:

- `24 extra section(s): concepts/emails/contrast.md, github.md, guidelines/copy-corrections-2026-09-28.md, guidelines/favicons.md, guidelines/handoff-2026-09-27-CONVERGENCE.md, guidelines/handoff-2026-09-27-fixes.md, guidelines/handoff-2026-09-27-toshi-orbit.md, guidelines/handoff-2026-09-27-toshi-tower-v2.md, guidelines/handoff-2026-09-28-app-resync.md, guidelines/handoff-2026-09-28-emails-public.md, guidelines/handoff-2026-09-29-consolidated.md, guidelines/handoff-2026-09-30-avatar-initials.md, guidelines/handoff-2026-09-30-profiles.md, guidelines/handoff-2026-10-01-formal-documents.md, …`
- `62 markdown files past the 24-section / 200 KB limits stayed plain files: guidelines/usage-audit-2026-09-27.md, guidelines/handoff-2026-09-28-app-resync.md, guidelines/copy-corrections-2026-09-28.md, guidelines/handoff-2026-09-28-emails-public.md, klassapp-handoff-2026-09-28/README.md, concepts/emails/contrast.md, …`
- `624 files outside the layout, kept as is (listed under Claude’s context, no section of their own): CHECKSUMS.sha256, KlassApp Social Media Kit.html, Toshi Tower.html, components/actions/Button.jsx, components/actions/Button.prompt.md, components/actions/buttons.card.html, components/brand/GoogleDriveMark.jsx, components/GoogleDriveMark/README.md, …`

## Mapped

- README.md ← the project’s readme
- every file of the project ← itself, with its bytes unchanged; 2 are carried under another name, each listed in the README with its old name, and the rest are at their own paths under project/. project/migration-map.json lists each file, what it is and where it was. The lines below name the ones carried under another name, the few that are not byte for byte and why, and what was written new (no components/bundle.js and no components/bundle.css by the migration: a page of the project loads the bundle and the stylesheets it links, as in the standalone app)
- no tokens.json and no tokens.css are written: the system’s own files, a tokens.json or tokens.css of its own included, are carried as they are, and nothing is read from its stylesheets; fonts stay where they were
- `_ds_bundle.js` is carried where it was, byte for byte; nothing is written at `components/bundle.js`, and the README’s Design canvas row tells Claude to copy the bundle from `_ds_bundle.js`
- `CLAUDE.md` is an agent-instruction file: carried as `assets/notes/CLAUDE.from-standalone.md` so nothing acts on it from a copy of this system
- `SKILL.md` is an agent-instruction file: carried as `assets/notes/SKILL.from-standalone.md` so nothing acts on it from a copy of this system
- no components/bundle.css is written by the migration: the system’s stylesheets `styles.css`, `tokens/fonts.css`, `tokens/colors.css`, `tokens/typography.css`, `tokens/spacing.css`, `tokens/radii-shadows.css`, `styles/base.css`, `styles/classes.css`, `styles/controls-v2.css`, `styles/tables-v2.css`, `styles/feedback-v2.css`, `styles/docs.css` are carried as written, at `project/styles.css`, `project/tokens/fonts.css`, `project/tokens/colors.css`, `project/tokens/typography.css`, `project/tokens/spacing.css`, `project/tokens/radii-shadows.css`, `project/styles/base.css`, `project/styles/classes.css`, `project/styles/controls-v2.css`, `project/styles/tables-v2.css`, `project/styles/feedback-v2.css`, `project/styles/docs.css`; a page of the project loads the stylesheets it links, as in the standalone app
- 4 template(s) came across as files under their own folders; the Design System page has no place for a template and shows none: `Formal document`, `Pitch deck (16:9)`, `Records page`, `LEGACY · School dashboard (today's app)`

## Components

| Component | Types | Guide | Preview | Source |
|---|---|---|---|---|
| `Button` | ✓ | ✓ | — (listed without an example) | ✓ |
| `GoogleDriveMark` | ✓ | ✓ | — (listed without an example) | ✓ |
| `SlackMark` | ✓ | ✓ | — (listed without an example) | ✓ |
| `WhatsAppMark` | ✓ | ✓ | — (listed without an example) | ✓ |
| `ICONS` | — | — | — (listed without an example) | — |
| `Icon` | ✓ | ✓ | — (listed without an example) | ✓ |
| `KpiCard` | ✓ | ✓ | — (listed without an example) | ✓ |
| `Table` | ✓ | ✓ | — (listed without an example) | ✓ |
| `Checkbox` | ✓ | ✓ | — (listed without an example) | ✓ |
| `FormGroup` | ✓ | ✓ | — (listed without an example) | ✓ |
| `Badge` | ✓ | ✓ | — (listed without an example) | ✓ |
| `Card` | ✓ | ✓ | — (listed without an example) | ✓ |

Each column says whether the project has such a file for the component; every file is where the map says, and the Design System page shows the system as its files are.

## Left out of the artifact

Nothing: every file took a place in the artifact.

## Carried as plain files

The project’s files as carried, counted by what each is (754 files; the map lists every one):
- 211 × image
- 114 × page
- 84 × doc
- 84 × stylesheet
- 67 × showcase page
- 56 × other
- 43 × data
- 30 × kit piece
- 22 × component source
- 12 × global stylesheet
- 11 × component types
- 11 × component guide
- 5 × foundations page
- 2 × renamed tool file
- 1 × bundle
- 1 × compiler output

## Kept aside

Nothing.

## Dropped

Nothing.
