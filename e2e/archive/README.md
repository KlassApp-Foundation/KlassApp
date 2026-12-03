# Archived one-off e2e scripts

Moved here from the `e2e/` root on 2026-12-03 (repo hygiene, PR 2). Nothing was edited or deleted.

These `*-verify.cjs`, `*-smoke*.cjs`, `landing-*`, `wizard-*` and similar scripts were written to verify one shipped pull request each, mostly by taking screenshots. They are not part of the Playwright suite (`playwright.config.js` only runs `*.spec.js`, `onboarding/`, `polish/`, `regression/`, `whatsapp-sim/`).

They are kept for reference and are not maintained. The `node e2e/<name>.cjs` lines in their header comments and their `__dirname/screenshots` output paths are historical: from this folder they write to `e2e/archive/screenshots/`. Copy a script out and adjust it before reusing it.

For new work, write a real spec in `e2e/` and keep evidence on the pull request, not in the repo.
