#!/usr/bin/env bash
# Runs every automated suite in tests/ and reports one line per suite.
#
# This exists because there was no runner: suites were invoked ad hoc from
# whatever command happened to be in a doc, which is how
# tests/sonic-controller-behavior.js ended up passing but unreferenced by any
# script, workflow, or document for months.
#
# Exits non-zero if any suite fails, so it can gate a merge.
#
# The Node suite needs `node` on PATH. If node is missing it is reported as
# SKIPPED rather than silently omitted — an unrun suite must never look like
# a passing one.
#
# Usage: scripts/run-tests.sh
set -uo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$ROOT"

# Suites whose steering/hand-frame cases require a visible tab refuse to
# report rather than producing a meaningless result; see tests/
# sonic-controller-behavior.js requireVisibleTab().
PHP_SUITES=(
  ai-provider-client
  art-piece-generation
  art-piece-ordering
  env
  feature-flags
  magic-link-domain
  mail-rate-limit
  media-kind
  rate-limit
  reorder
  search
  serve-local
  system-page-identity
  system-page-navigation
  three-runtime-consistency
  mediapipe-offline-export
)

failed=0
skipped=0
passed=0

run_suite() {
  local label="$1"
  shift
  local output
  if output="$("$@" 2>&1)"; then
    local summary
    summary="$(printf '%s\n' "$output" | grep -E '^[0-9]+ passed|^Passed:|passed, ' | tail -1)"
    printf '  ✓ %-32s %s\n' "$label" "${summary:-ok}"
    passed=$((passed + 1))
  else
    printf '  ✗ %-32s FAILED\n' "$label"
    printf '%s\n' "$output" | tail -20 | sed 's/^/      /'
    failed=$((failed + 1))
  fi
}

echo "PHP suites"
for suite in "${PHP_SUITES[@]}"; do
  run_suite "$suite" php "tests/${suite}.php"
done

echo
echo "Node suites"
if command -v node >/dev/null 2>&1; then
  run_suite "sonic-controller-behavior" node tests/sonic-controller-behavior.js
  run_suite "main-js-reorder" node tests/main-js-reorder.js
  run_suite "media-registry" node tests/media-registry.js
else
  for suite in sonic-controller-behavior main-js-reorder; do
    printf '  ⊘ %-32s SKIPPED: node not found on PATH\n' "$suite"
    skipped=$((skipped + 1))
  done
fi

echo
echo "${passed} suite(s) passed, ${failed} failed, ${skipped} skipped"
[ "$failed" -eq 0 ] || exit 1
