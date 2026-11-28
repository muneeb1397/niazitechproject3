#!/usr/bin/env bash
# Boot WordPress (WordPress Playground, SQLite, WASM PHP) with the theme and plugin mounted.
# Usage: scripts/dev.sh [port]   (default 9400). Needs Node 22+.
set -euo pipefail
ROOT="$(cd "$(dirname "$0")/.." && pwd)"
PORT="${1:-9400}"
export HOME="${HOME_OVERRIDE:-${TMPDIR:-/tmp}/olympia-home}"; mkdir -p "$HOME"  # Playground needs a writable $HOME
exec npx -y @wp-playground/cli@latest server --port="$PORT" --wp=latest \
  --mount="$ROOT/wp-content/themes/olympia-cleaning:/wordpress/wp-content/themes/olympia-cleaning" \
  --mount="$ROOT/wp-content/plugins/olympia-booking:/wordpress/wp-content/plugins/olympia-booking" \
  ${BLUEPRINT:+--blueprint="$BLUEPRINT"}
