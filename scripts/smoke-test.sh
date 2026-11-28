#!/usr/bin/env bash
# Boots the site via scripts/dev.sh, curls key URLs, expects HTTP 200.
set -uo pipefail
ROOT="$(cd "$(dirname "$0")/.." && pwd)"
PORT="${PORT:-9400}"; BASE="http://127.0.0.1:$PORT"
"$ROOT/scripts/dev.sh" "$PORT" >/tmp/olympia-dev.log 2>&1 &
PID=$!; trap 'kill $PID 2>/dev/null; pkill -P $PID 2>/dev/null' EXIT
for _ in $(seq 1 60); do
  [ "$(curl -s -o /dev/null -w '%{http_code}' -L "$BASE/")" = 200 ] && break; sleep 4
done
fail=0
for p in / /book/ /services/ /wp-json/; do
  c=$(curl -s -o /dev/null -w '%{http_code}' -L "$BASE$p"); echo "$c $p"
  [ "$c" = 200 ] || fail=1
done
exit $fail
