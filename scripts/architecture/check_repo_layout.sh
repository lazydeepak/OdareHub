#!/bin/bash
set -uo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
cd "$ROOT_DIR" || exit 1

echo "[architecture] check_repo_layout"
echo "- read-only diagnostic for repository layout rules AST tools do not check"
echo "- known baseline debt warns; new violations fail"

failures=0
warnings=0

warn() {
  warnings=$((warnings + 1))
  echo "  warn: $1"
}

fail() {
  failures=$((failures + 1))
  echo "  FAIL: $1" >&2
}

# --- Loose root files -------------------------------------------------------
# index.php is the sole legitimate root PHP entry point. Known audit debt is
# allowlisted as warnings; any new loose root script/image fails.
known_root_debt=""

for file in *.php *.png *.sh; do
  [ -e "$file" ] || continue
  case "$file" in
    index.php)
      echo "  ok: root entry point $file"
      ;;
    *)
      if printf '%s\n' "$known_root_debt" | grep -Fxq "$file"; then
        warn "known loose root file pending cleanup: $file"
      else
        fail "new loose root file not in baseline allowlist: $file"
      fi
      ;;
  esac
done

# --- Case/naming drift (known pairs warn; generic duplicates fail) ----------
if [ -d app/Locale ] && [ -d app/locales ]; then
  warn "known naming drift: app/Locale/ and app/locales/ both exist (singular vs plural)"
fi

if [ -d apps/Studio/Tests ] && [ -d apps/Studio/tests ]; then
  # On case-insensitive filesystems both names resolve to ONE directory
  # (git tracks only apps/Studio/tests) — that is not drift. Only warn
  # when they are genuinely distinct directories (case-sensitive checks
  # would then carry two divergent test trees).
  if python3 -c "import os,sys; sys.exit(0 if os.path.samefile('apps/Studio/Tests','apps/Studio/tests') else 1)" 2>/dev/null; then
    echo "  ok: apps/Studio/Tests and apps/Studio/tests are the same directory (case-insensitive alias; git tracks tests/)"
  else
    warn "known case drift: apps/Studio/Tests/ and apps/Studio/tests/ are distinct directories differing only by case"
  fi
fi

for parent in app apps/Studio; do
  dupes="$(ls "$parent" 2>/dev/null | tr 'ABCDEFGHIJKLMNOPQRSTUVWXYZ' 'abcdefghijklmnopqrstuvwxyz' | sort | uniq -d)"
  if [ -n "$dupes" ]; then
    for dupe in $dupes; do
      case "$parent:$dupe" in
        app:locale|apps/Studio:tests)
          : # covered by the known-pair warnings above
          ;;
        *)
          fail "case-only duplicate entries under $parent: $dupe"
          ;;
      esac
    done
  fi
done

# --- Tracked case-fold duplicates (index-based; works on any filesystem) -----
if command -v git >/dev/null 2>&1; then
  trackedDupes="$(git ls-files | tr 'ABCDEFGHIJKLMNOPQRSTUVWXYZ' 'abcdefghijklmnopqrstuvwxyz' | sort | uniq -d)"
  if [ -n "$trackedDupes" ]; then
    fail "tracked paths collide when lowercased (breaks case-sensitive checkouts): $trackedDupes"
  else
    echo "  ok: no tracked case-fold duplicate paths"
  fi
fi

# --- Missing owner guidance ---------------------------------------------------
if [ ! -f apps/Procurement/AGENTS.md ]; then
  warn "known gap: apps/Procurement/AGENTS.md is missing (owner guidance not yet authored)"
fi

# --- Overlapping top-level roots ---------------------------------------------
# platform/ and shared/ are namespace roots (Platform\\ and Shared\\) alongside
# apps/Platform and apps/Shared apps. Documented overlap, not a violation.
if [ -d platform ] && [ -d apps/Platform ] && [ -d shared ] && [ -d apps/Shared ]; then
  warn "known overlap: top-level platform/ + shared/ namespace roots coexist with apps/Platform and apps/Shared apps"
fi

# --- Deptrac starter ------------------------------------------------------------
if [ -f deptrac.yaml ]; then
  echo "  ok: deptrac.yaml starter present"
  if [ ! -x vendor/bin/deptrac ]; then
    warn "deptrac binary not installed; starter config is not yet enforced (add dev dependency + baseline)"
  fi
else
  warn "deptrac.yaml starter missing"
fi

echo ""
echo "warnings: $warnings"
echo "failures: $failures"

if [ "$failures" -gt 0 ]; then
  echo "RESULT: FAIL ($failures layout invariant(s) broken)" >&2
  exit 1
fi

echo "RESULT: PASS (known layout debt warnings above; no new violations)"
