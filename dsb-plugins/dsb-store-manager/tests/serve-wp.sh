#!/usr/bin/env bash
# Serves a sandbox from setup-wp.sh with PHP's built-in server (background).
#   tests/serve-wp.sh <name> <port>
set -euo pipefail
NAME="${1:?name}"; PORT="${2:?port}"
CACHE="${DSB_WP_CACHE:-/tmp/claude-0/s/344374811198/scratchpad/wp}"
ROOT="${DSB_WP_SITES:-$CACHE/sites}/$NAME"
if curl -s -o /dev/null "http://127.0.0.1:$PORT/wp-login.php"; then echo "already serving on $PORT"; exit 0; fi
nohup php -d memory_limit=512M -S "127.0.0.1:$PORT" -t "$ROOT" "$ROOT/router.php" >"$CACHE/serve-$NAME.log" 2>&1 &
for _ in $(seq 1 40); do curl -s -o /dev/null "http://127.0.0.1:$PORT/wp-login.php" && { echo "serving http://127.0.0.1:$PORT (log $CACHE/serve-$NAME.log)"; exit 0; }; sleep 0.25; done
echo "server did not start; see $CACHE/serve-$NAME.log" >&2; exit 1
