#!/usr/bin/env bash
# Build installable zips into dist/. Top-level folders: olympia-cleaning/ and olympia-booking/.
set -euo pipefail
ROOT="$(cd "$(dirname "$0")/.." && pwd)"
DIST="$ROOT/dist"
mkdir -p "$DIST"
rm -f "$DIST/olympia-cleaning-theme.zip" "$DIST/olympia-booking-plugin.zip"

build() { # <parent dir> <folder> <output zip>
  if command -v zip >/dev/null 2>&1; then
    (cd "$1" && zip -qr -X "$3" "$2" -x '*/.DS_Store' '*/tests/*')
  else
    node "$ROOT/scripts/zip.js" "$1" "$2" "$3"
  fi
}

build "$ROOT/wp-content/themes" olympia-cleaning "$DIST/olympia-cleaning-theme.zip"
build "$ROOT/wp-content/plugins" olympia-booking "$DIST/olympia-booking-plugin.zip"
ls -l "$DIST"/*.zip
