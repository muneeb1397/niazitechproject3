#!/usr/bin/env bash
# Lint all PHP under wp-content/ with WASM PHP (native php is unavailable in the sandbox).
set -euo pipefail
ROOT="$(cd "$(dirname "$0")/.." && pwd)"
export HOME="${HOME_OVERRIDE:-${TMPDIR:-/tmp}/olympia-home}"; mkdir -p "$HOME"
if command -v php >/dev/null 2>&1 && php -v >/dev/null 2>&1; then
  rc=0; while IFS= read -r f; do php -l "$f" >/dev/null || rc=1; done < <(find "$ROOT/wp-content" -name '*.php'); exit $rc
fi
npx -y @wp-playground/cli@latest php --mount="$ROOT:/repo" -- /repo/scripts/lint-php.php 2>&1 | grep -v '^npm '
exit "${PIPESTATUS[0]}"
