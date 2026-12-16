#!/usr/bin/env bash
# Check PHP-CS-Fixer style only for PHP files changed relative to a base ref.
# Usage: scripts/dev/check_changed_php_style.sh [base-ref]   (default: origin/main)
set -euo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
cd "$ROOT_DIR"

BASE="${1:-origin/main}"
FIXER="$ROOT_DIR/vendor/bin/php-cs-fixer"

if [[ ! -x "$FIXER" ]]; then
  echo "php-cs-fixer not installed; run composer install" >&2
  exit 2
fi

files=()
while IFS= read -r f; do
  case "$f" in
    vendor/*|storage/*) continue ;;
  esac
  [[ -f "$f" ]] && files+=("$f")
done < <(git diff --name-only --diff-filter=ACMR "$BASE" -- '*.php' 2>/dev/null || true)

if [[ ${#files[@]} -eq 0 ]]; then
  echo "PHP-CS-Fixer: no changed PHP files against $BASE"
  exit 0
fi

"$FIXER" fix --dry-run --diff --path-mode=intersection --config="$ROOT_DIR/.php-cs-fixer.dist.php" "${files[@]}"
