#!/usr/bin/env bash
# PR gate: a pull request that changes app/ or resources/ must either change
# knowledge.md or say so in the PR description (standing rule #50).
#
# Escape hatch: a line in the PR description that STARTS with
#   No knowledge change
# (case-insensitive), ideally followed by the reason. The PR template's
# checkbox text does not contain that phrase, so leaving the template as-is
# does not pass the check.
#
# Inputs (environment):
#   BASE_REF  base to diff against (default origin/main)
#   PR_BODY   the pull request description (read from the environment, never
#             interpolated into a shell command)
set -euo pipefail

BASE_REF="${BASE_REF:-origin/main}"
PR_BODY="${PR_BODY:-}"

changed="$(git diff --name-only "${BASE_REF}...HEAD")"

if ! printf '%s\n' "$changed" | grep -qE '^(app|resources)/'; then
  echo "PASS: no changes under app/ or resources/."
  exit 0
fi

if printf '%s\n' "$changed" | grep -qx 'knowledge.md'; then
  echo "PASS: knowledge.md is changed in this PR."
  exit 0
fi

if printf '%s\n' "$PR_BODY" | grep -qiE '^[[:space:]]*no knowledge change'; then
  echo "PASS: the PR description says \"No knowledge change\"."
  exit 0
fi

echo "FAIL: this PR changes app/ or resources/ but not knowledge.md."
echo "Add a short dated Session Log entry to knowledge.md (what changed, why, what the next agent must know),"
echo "or put a line starting with \"No knowledge change\" (plus the reason) in the PR description."
echo "See AGENTS.md standing rule #50."
exit 1
