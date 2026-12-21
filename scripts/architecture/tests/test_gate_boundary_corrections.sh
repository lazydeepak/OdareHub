#!/usr/bin/env bash
# Focused positive and negative regression cases for the architecture gate
# boundary corrections (OH-ARCH-GATE-BOUNDARIES-FIX-01).
#
# Runs the corrected gates in a disposable clone so fixture files never touch
# the working repository. Positive cases must pass; negative fixtures must be
# rejected; documentation-only and guarded-bridge false positives must pass.
set -uo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/../../.." && pwd)"
TMP_DIR="$(mktemp -d /tmp/gate-boundary-regressions-XXXXXX)"
cleanup() { rm -rf "$TMP_DIR"; }
trap cleanup EXIT

REPO="$TMP_DIR/repo"
git clone -q --no-hardlinks "$ROOT_DIR" "$REPO"
ln -s "$ROOT_DIR/vendor" "$REPO/vendor"

for gate in \
  check_capability_ownership_boundaries.sh \
  check_platform_style_registry_boundaries.sh \
  check_operator_focus_declaration_parity.sh \
  check_studio_boundary.sh; do
  cp "$ROOT_DIR/scripts/architecture/$gate" "$REPO/scripts/architecture/$gate"
done
cp "$ROOT_DIR/scripts/architecture/probe_operator_focus_declaration_parity.php" \
  "$REPO/scripts/architecture/probe_operator_focus_declaration_parity.php"

cd "$REPO"

passed=0
failed=0
record() {
  local state="$1"
  local label="$2"
  if [[ "$state" == "pass" ]]; then
    passed=$((passed + 1))
    echo "PASS: $label"
  else
    failed=$((failed + 1))
    echo "FAIL: $label"
  fi
}
run_expect_exit() {
  local expected="$1"
  local label="$2"
  shift 2
  local out="$TMP_DIR/out.txt"
  "$@" > "$out" 2>&1
  local rc=$?
  if [[ "$rc" == "$expected" ]]; then
    record pass "$label"
  else
    record fail "$label (exit $rc, expected $expected)"
    tail -6 "$out" | sed 's/^/    /'
  fi
}

# --- Positive controls ---
run_expect_exit 0 "capability gate passes on the corrected repository" \
  bash scripts/architecture/check_capability_ownership_boundaries.sh
run_expect_exit 0 "style registry gate passes on the corrected repository" \
  bash scripts/architecture/check_platform_style_registry_boundaries.sh
run_expect_exit 0 "operator focus parity passes with declared permissions" \
  bash scripts/architecture/check_operator_focus_declaration_parity.sh

# Studio gate still reports its genuine remaining violation, but no longer the
# route-map metadata, guarded dashboard bridge or documented legacy route.
bash scripts/architecture/check_studio_boundary.sh > "$TMP_DIR/studio.txt" 2>&1 || true
if grep -Eq "split-map\.json|90_dashboard_shell\.php|40_platform_ops_b\.php" "$TMP_DIR/studio.txt"; then
  record fail "studio gate no longer reports metadata/guarded/legacy false positives"
else
  record pass "studio gate no longer reports metadata/guarded/legacy false positives"
fi
if grep -q "10_generated_modules_runtime.php" "$TMP_DIR/studio.txt"; then
  record pass "studio gate still reports the genuine generated-runtime Studio dependency"
else
  record fail "studio gate still reports the genuine generated-runtime Studio dependency"
fi
if grep -q "AnalyticsProvider" "$TMP_DIR/studio.txt"; then
  record fail "Platform no longer references the Studio analytics provider"
else
  record pass "Platform no longer references the Studio analytics provider"
fi

# --- Negative controls ---
mkdir -p plugins/Base/Views
printf '<?php\n' > plugins/Base/Views/__gate_fixture_pdf.php
run_expect_exit 1 "capability gate rejects a PDF-named view outside an app/module owner" \
  bash scripts/architecture/check_capability_ownership_boundaries.sh
rm -f plugins/Base/Views/__gate_fixture_pdf.php

registry_fixture=apps/Studio/Tools/CustomizationStudio/Services/__GateFixtureRegistry.php
printf '<?php\n$registry = new ApprovedStyleRegistry();\n' > "$registry_fixture"
run_expect_exit 1 "style gate rejects an executable registry dependency" \
  bash scripts/architecture/check_platform_style_registry_boundaries.sh
printf '<?php\n/** new ApprovedStyleRegistry(); */\n' > "$registry_fixture"
run_expect_exit 0 "style gate ignores a documentation-only mention" \
  bash scripts/architecture/check_platform_style_registry_boundaries.sh
rm -f "$registry_fixture"

studio_fixture=apps/Platform/Routes/__GateFixtureStudio.php
printf '<?php\nuse Apps\\Studio\\Services\\GuiStudioService;\n' > "$studio_fixture"
run_expect_exit 1 "studio gate rejects an unguarded Platform Studio dependency" \
  bash scripts/architecture/check_studio_boundary.sh
rm -f "$studio_fixture"

php -r '
define("APP_ROOT", getcwd());
require "apps/Procurement/Services/OperatorSurfaceContributionService.php";
$make = static fn(array $ctx): array => ["surface" => "operator", "region" => "focus_views", "context" => $ctx];
$base = ["assigned_apps" => ["procurement"], "active_assigned_apps" => ["procurement"]];
$without = Apps\Procurement\Services\OperatorSurfaceContributionService::contribute($make($base));
$with = Apps\Procurement\Services\OperatorSurfaceContributionService::contribute($make($base + ["permissions" => ["procurement.view"]]));
echo "without=", json_encode($without), " with=", isset($with["view_map"]["procurement"]) ? "present" : "missing", "\n";
' > "$TMP_DIR/provider.txt" 2>&1
if grep -q 'without=\[\] with=present' "$TMP_DIR/provider.txt"; then
  record pass "procurement provider still denies without its permission and admits with it"
else
  record fail "procurement provider still denies without its permission and admits with it"
  cat "$TMP_DIR/provider.txt" | sed 's/^/    /'
fi

echo "Gate boundary regressions: ${passed} passed, ${failed} failed"
exit $((failed == 0 ? 0 : 1))
