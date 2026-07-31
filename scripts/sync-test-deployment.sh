#!/usr/bin/env bash
# Copies this deployment's code into a separate testing deployment folder.
#
# Layout this supports:
#   8080  /Users/.../augment-humankind   main / PUBLIC deployment (has OAuth)
#   8081  /Users/.../ah-testing          testing deployment, NEVER public
#
# Read-only with respect to the source. It never writes, moves, or prunes
# anything in this folder — in particular it never touches this folder's .git
# or .env.
#
# Three exclusions are load-bearing, not tidiness:
#
#   .env   A plain `cp -R` carries this folder's .env into the copy. That .env
#          holds the LIVE database credentials, so the copy would silently run
#          against production while looking local. Excluded always; the
#          destination keeps its own .env, which is never overwritten.
#
#   .git   The destination is a plain directory, not a repo or a worktree. A
#          copied .git would either be a dangling worktree pointer or a second
#          confusing clone.
#
#   uploads / build artifacts   Large, regenerable, or deployment-specific.
#
# Usage:
#   scripts/sync-test-deployment.sh [--dry-run] [destination]
#
# Destination defaults to ../ah-testing.
set -uo pipefail

SOURCE="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"

DRY_RUN=0
DEST_ARG=""
for arg in "$@"; do
  case "$arg" in
    --dry-run|-n) DRY_RUN=1 ;;
    -h|--help)
      sed -n '2,30p' "${BASH_SOURCE[0]}" | sed 's/^# \{0,1\}//'
      exit 0
      ;;
    -*)
      printf 'Unknown option: %s\n' "$arg" >&2
      exit 2
      ;;
    *) DEST_ARG="$arg" ;;
  esac
done

DEST_RAW="${DEST_ARG:-$SOURCE/../ah-testing}"

# Resolve the destination without requiring it to exist yet. When it already
# exists, resolve it fully so that "." or a symlink cannot slip past the
# self-sync guard below.
if [ -d "$DEST_RAW" ]; then
  DEST="$(cd -P "$DEST_RAW" && pwd)"
else
  DEST_PARENT="$(cd -P "$(dirname "$DEST_RAW")" 2>/dev/null && pwd)" || {
    printf 'Destination parent directory does not exist: %s\n' "$(dirname "$DEST_RAW")" >&2
    exit 1
  }
  DEST="$DEST_PARENT/$(basename "$DEST_RAW")"
fi

# ---------------------------------------------------------------------------
# Guards
# ---------------------------------------------------------------------------

if [ "$DEST" = "$SOURCE" ]; then
  printf 'Refusing to sync onto itself: destination is the source (%s).\n' "$SOURCE" >&2
  exit 1
fi

case "$DEST/" in
  "$SOURCE"/*)
    printf 'Refusing: destination %s is inside the source tree.\n' "$DEST" >&2
    exit 1
    ;;
esac

# The destination must not be pointed at a non-local database. This is the
# guard that keeps a testing deployment from ever writing to production.
if [ -f "$DEST/.env" ]; then
  dest_db_host="$(grep -E '^DB_HOST=' "$DEST/.env" | head -1 | cut -d= -f2- | tr -d ' "'"'" | tr '[:upper:]' '[:lower:]')"
  case "$dest_db_host" in
    127.0.0.1|localhost|::1|'')
      : ;;
    *)
      printf 'Refusing: %s/.env has DB_HOST=%s, which is not local.\n' "$DEST" "$dest_db_host" >&2
      printf 'A testing deployment must never point at a remote database. Fix its .env first.\n' >&2
      exit 1
      ;;
  esac
fi

if ! command -v rsync >/dev/null 2>&1; then
  printf 'rsync is required but was not found on PATH.\n' >&2
  exit 1
fi

# ---------------------------------------------------------------------------
# Sync
# ---------------------------------------------------------------------------

EXCLUDES=(
  --exclude '.git'
  --exclude '.git/'
  --exclude '.env'
  --exclude 'public/.env'
  --exclude '.claude/'
  --exclude 'ALGORITHMS.pdf'
  --exclude 'ALGORITHMS.combined.md'
  --exclude 'public/uploads/'
  --exclude 'platform/'
  --exclude 'codedart/'
  --exclude '.DS_Store'
  --exclude 'public/.ftp-deploy-sync-state*.json'
)

RSYNC_FLAGS=(-a --delete)
if [ "$DRY_RUN" -eq 1 ]; then
  RSYNC_FLAGS+=(--dry-run --itemize-changes)
  printf 'DRY RUN — nothing will be written.\n'
fi

printf 'Source:      %s\n' "$SOURCE"
printf 'Destination: %s\n\n' "$DEST"

mkdir -p "$DEST" || exit 1

rsync "${RSYNC_FLAGS[@]}" "${EXCLUDES[@]}" "$SOURCE"/ "$DEST"/
rsync_status=$?
if [ "$rsync_status" -ne 0 ]; then
  printf '\nrsync failed with status %d.\n' "$rsync_status" >&2
  exit "$rsync_status"
fi

if [ "$DRY_RUN" -eq 1 ]; then
  printf '\nDry run complete.\n'
  exit 0
fi

# ---------------------------------------------------------------------------
# Post-sync: the destination needs its own .env, and it must be local-only
# ---------------------------------------------------------------------------

if [ ! -f "$DEST/.env" ]; then
  if [ -f "$SOURCE/env.example" ]; then
    cp "$SOURCE/env.example" "$DEST/.env"
    # Point it at a local database and strip anything that would make the copy
    # publicly reachable or capable of OAuth sign-in.
    /usr/bin/sed -i '' \
      -e 's|^DB_HOST=.*|DB_HOST=127.0.0.1|' \
      -e 's|^DB_NAME=.*|DB_NAME=ah_test|' \
      -e 's|^DB_USER=.*|DB_USER=root|' \
      -e 's|^DB_PASS=.*|DB_PASS=|' \
      -e 's|^DB_SSL=.*|DB_SSL=false|' \
      -e 's|^PUBLIC_SITE_URL=.*|PUBLIC_SITE_URL=|' \
      "$DEST/.env" 2>/dev/null || true
    printf 'Created %s/.env from env.example (local database, no OAuth credentials).\n' "$DEST"
    printf 'You must set ADMIN_EMAILS in it before you can sign in there.\n\n'
  else
    printf 'No .env in the destination and no env.example to build one from.\n' >&2
  fi
else
  printf 'Left %s/.env untouched.\n' "$DEST"
fi

# Warnings, not failures — the sync itself succeeded.
if [ -f "$DEST/.env" ]; then
  if ! grep -qE '^ADMIN_EMAILS=.+' "$DEST/.env"; then
    printf '\nWARNING: ADMIN_EMAILS is empty in %s/.env.\n' "$DEST"
    printf 'Admin sign-in there will fail until it is set — the token login checks it.\n'
  fi
  if grep -qE '^(GITHUB|GOOGLE|MICROSOFT|FACEBOOK)_CLIENT_(ID|SECRET)=.+' "$DEST/.env"; then
    printf '\nWARNING: %s/.env carries OAuth client credentials.\n' "$DEST"
    printf 'The testing deployment is not meant to be publicly reachable. Consider clearing them.\n'
  fi
fi

if [ -e "$DEST/.git" ]; then
  printf '\nNOTE: %s/.git still exists and was not copied or modified.\n' "$DEST"
  printf 'If it is a leftover worktree pointer, delete it: rm "%s/.git"\n' "$DEST"
fi

cat <<EOF

Sync complete.

Run the testing deployment (from that folder, on 8081):
  cd "$DEST" && php scripts/serve-local.php 8081

Run its test suites:
  cd "$DEST" && scripts/run-tests.sh

Admin sign-in on 8081 (OAuth cannot work there — callbacks are registered to
8080 — so mint a one-time token instead):

  cd "$DEST" && php scripts/mint-local-admin-token.php

Open the printed URL; it lasts 15 minutes and works once. Set ADMIN_EMAILS in
that folder's .env first, NOT on the launch command — a process-environment
value silently overrides .env for the life of the server.
EOF
