#!/bin/bash
set -euo pipefail

cd "$(dirname "$0")/../.."

pkill -f 'bin/operator-realtime-server' || true

# OPERATOR_REALTIME_SESSION_SAVE_PATH must match the FPM SAPI serving pages
# (ServBay on macOS defaults to /var/tmp); override for other setups.
exec env OPERATOR_REALTIME_SHOW_DEPRECATIONS="${OPERATOR_REALTIME_SHOW_DEPRECATIONS:-0}" \
  OPERATOR_REALTIME_SESSION_SAVE_PATH="${OPERATOR_REALTIME_SESSION_SAVE_PATH:-/var/tmp}" \
  /opt/homebrew/bin/php \
  bin/operator-realtime-server \
  --host="${OPERATOR_REALTIME_HOST:-127.0.0.1}" \
  --port="${OPERATOR_REALTIME_PORT:-8001}"