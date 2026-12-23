#!/usr/bin/env bash
# Fails when frontend sources changed in a push/pull request but the committed build in
# backend/public was not updated. The build is committed because the server serves it.
# Usage: check-public-build.sh <base-sha> [head-sha]
set -euo pipefail

base="${1:-}"
head="${2:-HEAD}"

if [ -z "$base" ] || [ "$base" = "0000000000000000000000000000000000000000" ]; then
  echo "No base commit to compare with; skipping."
  exit 0
fi
if ! git cat-file -e "$base^{commit}" 2>/dev/null; then
  echo "Base commit $base is not available; skipping."
  exit 0
fi

changed="$(git diff --name-only "$base" "$head")"
frontend="$(printf '%s\n' "$changed" | grep -E '^frontend/(src/|public/|index\.html|package(-lock)?\.json|vite\.config\.)' || true)"
built="$(printf '%s\n' "$changed" | grep -E '^backend/public/(assets/|index\.html)' || true)"

if [ -n "$frontend" ] && [ -z "$built" ]; then
  echo "Frontend files changed but the committed build in backend/public was not updated:"
  printf '%s\n' "$frontend" | sed 's/^/  /'
  echo
  echo "Run: cd frontend && npm run build && rm -rf ../backend/public/assets && cp -R dist/. ../backend/public/"
  echo "then commit backend/public."
  exit 1
fi

echo "OK: the committed frontend build is in step with the frontend sources."
