# Archived one-off scripts

Moved here from `scripts/` on 2026-12-03 (repo hygiene, PR 2). Nothing was edited or deleted.

- `_*.sh`, `_*.php`, `provision-evolution.sh`, `check-133-students.php`: DigitalOcean droplet-era diagnostics and provisioning. The droplet is retired.
- `deploy-manual.sh`: the old manual deploy. **Do not run it.** Production is Laravel Cloud (see AGENTS.md, Deploy).
- `live-verify-*.mjs`: one-off verification scripts for shipped PRs.
- `generate-pitch-*`: generators for the pitch deck and workbook.

These are kept for reference only and are not maintained. Paths inside them (for example the old local checkout location) are historical. This folder is not served publicly (`DocsController` denies `archive/`).
