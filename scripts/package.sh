#!/usr/bin/env bash
# Builds dist/kuyoto-v<version>-<YYYYMMDD>.zip from the committed tree (git archive),
# so .env, vendor, node_modules, build output and anything untracked are never included.
set -euo pipefail
cd "$(dirname "$0")/.."
VERSION="${1:-1.0.0}"
OUT="dist/kuyoto-v${VERSION}-$(date +%Y%m%d).zip"
mkdir -p dist
if ! git diff --quiet || ! git diff --cached --quiet; then
  echo "⚠  Uncommitted changes are NOT included. Commit first if you want them." >&2
fi
git archive --format=zip --prefix="kuyoto/" -o "$OUT" HEAD
# Safety net: refuse to ship secrets.
if unzip -l "$OUT" | grep -E '(^|/)\.env$|/vendor/|/node_modules/' >/dev/null; then
  echo "✖ Secret or dependency folder found in archive — aborting." >&2; rm -f "$OUT"; exit 1
fi
echo "✔ $OUT ($(du -h "$OUT" | cut -f1))"
