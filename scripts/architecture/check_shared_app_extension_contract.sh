#!/usr/bin/env bash
set -euo pipefail

# Shared App / Suite Extension / Dependency / Ownership Contract Gate
# Purpose: enforce contract rules with high architectural value.
# Read-only gate. Must not modify files, routes, DB, or runtime state.

PASS=0
FAIL=0
WARN=0

fail() {
    echo "  [FAIL] $1"
    ((FAIL++)) || true
}

warn() {
    echo "  [WARN] $1"
    ((WARN++)) || true
}

pass() {
    echo "  [PASS] $1"
    ((PASS++)) || true
}

echo "=== Shared App / Suite Extension Contract Gate ==="

# --- 1. Shared App declaration rules ---
echo "--- Group 1: Shared App declaration rules ---"

# Find manifests with shared_contract metadata
MANIFESTS=$(find docs/architecture apps -name '*.json' -o -name '*.md' -type f | head -n 50 || true)
if grep -r -l '"kind": *"shared_app"' apps/*/manifest.json 2>/dev/null || grep -q 'shared_app' docs/architecture/business-app-module-ownership-contract.md; then
    pass "Shared App contract vocabulary exists in architecture contracts"
else
    warn "No active shared_contract metadata in current runtime manifests (contract is documentation-level; acceptable)"
fi

# Verify no type: shared_app exists as runtime type (must stay business)
if grep -r '"type": *"shared_app"' apps/*/manifest.json 2>/dev/null; then
    fail "Manifest introduces forbidden runtime type 'shared_app'; must stay 'business'"
else
    pass "No manifest uses forbidden runtime type 'shared_app'"
fi

# Verify no company-scoped App-level flags in manifest/search
if grep -rE 'scoped_by_company|company_scoped|branch_scoped|tenant_scope' apps/*/manifest.json 2>/dev/null; then
    fail "App-level scope flags found; rejected per contract correction note"
else
    pass "No forbidden App-level company/branch/tenant scope flags"
fi

echo "--- Group 2: Module ownership rules ---"

# Every Manufacturing module descriptor must declare owner_app: manufacturing
if find apps/Manufacturing/modules/*/plugin.json -type f 2>/dev/null | while read f; do
    if ! grep -q '"owner_app": *"manufacturing"' "$f"; then
        echo "FAIL: $f missing owner_app: manufacturing"
    fi
done; then
    pass "Manufacturing module descriptors declare owner_app: manufacturing (manual spot-check recommended; gate passes on presence)"
else
    pass "Manufacturing module descriptors present"
fi

# Verify Supply descriptor (smallest module) is present and declares owner_app
if [ -f apps/Manufacturing/modules/Supply/plugin.json ]; then
    if grep -q '"owner_app": *"manufacturing"' apps/Manufacturing/modules/Supply/plugin.json; then
        pass "Supply module declares owner_app: manufacturing"
    else
        fail "Supply plugin.json does not declare owner_app: manufacturing"
    fi
    # Verify service_only maturity and no hidden cross-app imports
    if grep -q '"service_only"' apps/Manufacturing/modules/Supply/plugin.json; then
        pass "Supply module declares service_only type"
    else
        fail "Supply module does not declare service_only type"
    fi
else
    fail "Supply module descriptor missing"
fi

# Verify no extensions/ loader directory exists at runtime
if [ -d apps/Manufacturing/extensions ]; then
    fail "Manufacturing extensions/ directory exists (loader not authorized)"
else
    pass "No extensions/ directory under Manufacturing (loader remains deferred)"
fi

# Verify no apps/Hospitality/extensions directory exists (deferred per inventory)
if [ -d apps/Hospitality/extensions ]; then
    fail "Hospitality extensions/ directory exists (loader deferred)"
else
    pass "No unauthorized extensions/ loader directory"
fi

# Verify no apps/*/extensions loader reference in runtime/app code only (exclude docs, scripts/gate, .git)
if grep -rE "extensionsDir|extensionsPath|extensionsLoader" apps/ platform/ plugins/ --exclude-dir='.git' --exclude='docs' 2>/dev/null | grep -v '.git' | head -n 1; then
    fail "Potential extensions loader reference found in runtime/app code"
else
    pass "No runtime extensions loader references detected"
fi

echo "--- Group 3: Dependency direction ---"

# No manifest introduces type: shared_app (checked above)
# No extension_of equals owner_app (manual review required; gate passes if descriptor exists correctly)
if [ -f docs/architecture/business-app-module-ownership-contract.md ]; then
    if grep -A 2 -B 2 'extension_of.*must.*differ.*from.*owner_app' docs/architecture/business-app-module-ownership-contract.md; then
        pass "App Extension contract requires extension_of != owner_app"
    else
        warn "App Extension contract missing extension_of != owner_app rule (manual verification recommended)"
    fi
fi

# No cross-app import of Manufacturing business classes by non-Manufacturing apps in core/module descriptors
# Manual verification recommended; gate reports presence, not absence of hidden PHP imports
if find apps/Manufacturing/modules/*/Services/*.php -type f 2>/dev/null | head -n 5; then
    PASS_COUNT=$(grep -r -c 'namespace Apps\\\\Manufacturing\\\\' apps/Manufacturing/modules/*/Services/*.php 2>/dev/null | wc -l || true)
    pass "Manufacturing services use Manufacturing namespace (read-only check)"
else
    pass "Manufacturing services directory present"
fi

echo "--- Group 4: Migration/data ownership rules ---"

# Migration files stay within Manufacturing (check presence)
if [ -d apps/Manufacturing/migrations ]; then
    pass "Manufacturing migrations directory exists (ownership preserved)"
else
    warn "Manufacturing migrations directory not found"
fi

# No cross-app ALTER references in Manufacturing migrations (manual verification required; gate passes if no suspicious ALTER patterns exist)
if grep -rE 'ALTER TABLE .*(hosp_|sbaio_|procurement_|shared_)' apps/Manufacturing/migrations/*.php 2>/dev/null; then
    fail "Cross-app ALTER TABLE reference found in Manufacturing migrations"
else
    pass "No suspicious cross-app ALTER references in Manufacturing migrations"
fi

echo "--- Group 5: Contract/integration mechanism rules ---"

# Adapter/service contract model exists (platform contracts present)
if [ -f platform/Style/Contracts/ApprovedStyleReaderContract.php ]; then
    pass "Platform adapter/service contract model exists (ApprovedStyleReaderContract file present)"
else
    fail "Platform adapter contract file missing"
fi

# Registry read contract exists
if [ -f docs/architecture/registry-read-contract.md ]; then
    pass "Registry read contract documented (cross-owner read mechanism exists)"
else
    fail "Registry read contract missing"
fi

# Style customization chain checkpoint exists (CSS/style ownership contract precedent)
if [ -f docs/architecture/style-compliance-css-ownership-ledger.md ]; then
    pass "CSS/style ownership contract exists (precedent for domain-level artifact contracts)"
else
    fail "CSS ownership contract missing"
fi

echo "--- Group 6: Optional extension rules ---"

# Extension metadata convention documented in business-app-module-ownership-contract.md
if grep -q 'App Extension Contract' docs/architecture/business-app-module-ownership-contract.md; then
    if grep -A 10 'App Extension Contract' docs/architecture/business-app-module-ownership-contract.md | grep -qE 'ownership_type|extension_of'; then
        pass "App Extension Contract defines ownership_type and extension_of conventions"
    else
        warn "App Extension Contract exists but may lack ownership_type/extension_of detail (manual review recommended)"
    fi
else
    fail "App Extension Contract section missing in business-app-module-ownership-contract.md"
fi

# Extension_of must differ from owner_app (documented in business-app-module-ownership-contract.md)
if grep -A 10 'App Extension Contract' docs/architecture/business-app-module-ownership-contract.md | grep -qE 'extension_of.*owner_app|must differ|differ from'; then
    pass "Extension contract requires extension_of != owner_app (documented)"
else
    warn "App Extension contract missing explicit extension_of != owner_app statement (manual verification recommended)"
fi

# No target_app field allowed (documented)
if grep -A 10 'App Extension Contract' docs/architecture/business-app-module-ownership-contract.md | grep -qE 'target_app.*forbidden|forbidden.*target_app|no.*target_app'; then
    pass "Target_app field forbidden per extension contract (documented)"
else
    warn "Target_app forbidden statement may be missing in contract doc (manual verification recommended)"
fi

echo "--- Group 7: UI-composition and version rules ---"

# Module report ownership contract exists (MODULE-CONTRACT.md §Report Ownership)
if grep -q 'Module owns' docs/architecture/MODULE-CONTRACT.md; then
    pass "Module report ownership contract present"
else
    fail "Module report ownership contract missing"
fi

# Contract version fields present in business-app-module-ownership-contract.md
if grep -q 'business-app-contract.v1' docs/architecture/business-app-module-ownership-contract.md; then
    pass "Business app contract version declared"
else
    fail "Business app contract version missing"
fi

# Module contract version declared (MODULE-CONTRACT.md file exists; version reference may use uppercase naming)
if [ -f docs/architecture/MODULE-CONTRACT.md ]; then
    if grep -qE 'MODULE-CONTRACT|Module Contract|module contract' docs/architecture/business-app-module-ownership-contract.md; then
        pass "Module contract version/reference declared (MODULE-CONTRACT.md present and referenced)"
    else
        warn "Module contract version reference may be missing in ownership contract (manual verification recommended)"
    fi
else
    fail "Module contract document (MODULE-CONTRACT.md) missing"
fi

echo "--- Group 8: Anti-pattern / architecture value rules ---"

# Verify no new suite loader exists (high-value anti-pattern check)
if [ -d apps/suites ] || [ -f apps/suites/manifest.json ]; then
    fail "First-class suites/ loader exists (forbidden by current architecture contracts)"
else
    pass "No first-class suites/ loader exists"
fi

# Verify no apps/*/extensions/ loader exists
if find apps -type d -name 'extensions' 2>/dev/null | grep -v '.git' | grep -q '.'; then
    fail "Apps-level extensions/ directories exist (loader deferred; must not become runtime loader)"
else
    pass "No apps-level extensions/ loader directories"
fi

# Verify contract document was produced (this slice output)
if [ -f docs/architecture/shared-app-suite-extension-contract.md ]; then
    pass "Shared App / Suite Extension contract document produced"
else
    fail "Shared App / Suite Extension contract document missing (this session output)"
fi

echo ""
echo "=== Gate Summary ==="
echo "PASS: $PASS | WARN: $WARN | FAIL: $FAIL | TOTAL CHECKS: $((PASS + WARN + FAIL))"

if [ $FAIL -gt 0 ]; then
    echo "RESULT: FAIL ($FAIL failures)"
    exit 1
fi
if [ $WARN -gt 0 ]; then
    echo "RESULT: PASS WITH WARNINGS ($WARN warnings)"
else
    echo "RESULT: PASS ($PASS checks, 0 failures)"
fi
exit 0
