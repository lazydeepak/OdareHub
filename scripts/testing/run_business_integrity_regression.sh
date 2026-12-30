#!/usr/bin/env bash
set -u

# OH-AUTO1-033 governed regression orchestrator.
# Existing behavioral probes own their assertions; this script owns only
# isolated process provisioning, authorizer invocation, teardown, and reporting.

set -o pipefail

REPO=$(CDPATH='' cd -- "$(dirname -- "$0")/../.." && pwd)
PHP_BIN=${PHP_BIN:-php}
MYSQL_BIN=${MYSQL_BIN:-/opt/homebrew/bin/mysql}
MYSQLD_BIN=${MYSQLD_BIN:-/opt/homebrew/bin/mysqld}
MYSQLADMIN_BIN=${MYSQLADMIN_BIN:-/opt/homebrew/bin/mysqladmin}
MYSQL_BASEDIR=${MYSQL_BASEDIR:-/opt/homebrew/opt/mysql}
TMP_BASE=${OH_TEST_TMP_BASE:-/private/var/folders/_w/4wgfpvdd1_55pjmgt2yt99740000gn/T}

if [ ! -d "$TMP_BASE" ]; then
    echo "FAIL: disposable test temp root is unavailable: $TMP_BASE" >&2
    exit 2
fi

INSTALLED_PID=$(lsof -nP -t -iTCP:3306 -sTCP:LISTEN 2>/dev/null | head -n1 || true)
TOTAL=0
FAILED=0

run_static() {
    label=$1
    script=$2
    TOTAL=$((TOTAL + 1))
    if "$PHP_BIN" "$REPO/$script"; then
        echo "SUITE PASS $label"
    else
        echo "SUITE FAIL $label" >&2
        FAILED=$((FAILED + 1))
    fi
}

run_disposable_probe() {
    label=$1
    prefix=$2
    probe=$3
    TOTAL=$((TOTAL + 1))

    # MySQL limits Unix socket paths to 103 bytes; keep the random temp root
    # intentionally short while retaining the logical suite label in reports.
    root=$(mktemp -d "$TMP_BASE/o33.XXXXXX") || {
        echo "SUITE FAIL $label: cannot create temp root" >&2
        FAILED=$((FAILED + 1))
        return
    }
    data="$root/datadir"
    socket="$root/mysql.sock"
    pidfile="$root/mysql.pid"
    errorlog="$root/mysql.err"
    source_workspace="$root/source-workspace"
    app_root=''
    mkdir -m 700 "$data" || {
        echo "SUITE FAIL $label: cannot create isolated directories" >&2
        rm -rf "$root"
        FAILED=$((FAILED + 1))
        return
    }
    chmod 700 "$root"

    prepared_json=$("$PHP_BIN" "$REPO/scripts/testing/prepare_isolated_source_root.php" "$source_workspace") || {
        echo "SUITE FAIL $label: isolated source-root preparation failed" >&2
        rm -rf "$root"
        FAILED=$((FAILED + 1))
        return
    }
    app_root=$(printf '%s' "$prepared_json" | "$PHP_BIN" -r '$v=json_decode(stream_get_contents(STDIN),true); if (!is_array($v) || !is_string($v["source_root"] ?? null)) exit(1); echo $v["source_root"];') || {
        echo "SUITE FAIL $label: isolated source-root path was not reported" >&2
        rm -rf "$root"
        FAILED=$((FAILED + 1))
        return
    }
    mkdir -p "$app_root/storage"
    port=$(python3 -c 'import socket;s=socket.socket();s.bind(("127.0.0.1",0));print(s.getsockname()[1]);s.close()')
    safe_label=$(printf '%s' "$label" | tr -c 'A-Za-z0-9_' '_')
    db="oh_test_033_${safe_label}_$(openssl rand -hex 6)"
    user="o33_$(openssl rand -hex 10)"
    pass="ohpass$(openssl rand -hex 16)"

    cat > "$app_root/storage/db_config.php" <<PHP
<?php return ['host'=>'127.0.0.1','port'=>$port,'name'=>'$db','user'=>'$user','pass'=>'$pass','charset'=>'utf8mb4','timezone'=>'UTC'];
PHP

    pid=''
    shutdown_done=0
    cleanup() {
        set +e
        if [ "$shutdown_done" -eq 0 ] && [ -f "$pidfile" ]; then
            "$MYSQLADMIN_BIN" --no-defaults --protocol=SOCKET --socket="$socket" -uroot shutdown >/dev/null 2>&1 || true
            pid_from_file=$(cat "$pidfile" 2>/dev/null || true)
            [ -z "$pid_from_file" ] || kill "$pid_from_file" 2>/dev/null || true
        fi
        if [ -d "$source_workspace" ]; then
            "$PHP_BIN" "$REPO/scripts/testing/cleanup_isolated_source_root.php" "$source_workspace" >/dev/null 2>&1 || true
        fi
        rm -rf "$root"
    }

    "$MYSQLD_BIN" --no-defaults --initialize-insecure --basedir="$MYSQL_BASEDIR" --datadir="$data" --log-error="$errorlog" >/dev/null 2>&1 || {
        echo "SUITE FAIL $label: MySQL initialization failed" >&2
        cleanup
        FAILED=$((FAILED + 1))
        return
    }
    "$MYSQLD_BIN" --no-defaults --basedir="$MYSQL_BASEDIR" --datadir="$data" --socket="$socket" --pid-file="$pidfile" --log-error="$errorlog" --bind-address=127.0.0.1 --port="$port" --skip-name-resolve --skip-log-bin --mysqlx=0 --secure-file-priv=NULL >"$root/server.stdout" 2>&1 &
    pid=$!
    ready=0
    for _ in $(seq 1 120); do
        if "$MYSQLADMIN_BIN" --no-defaults --protocol=SOCKET --socket="$socket" -uroot ping >/dev/null 2>&1; then
            ready=1
            break
        fi
        kill -0 "$pid" 2>/dev/null || break
        sleep .25
    done
    if [ "$ready" -ne 1 ]; then
        echo "SUITE FAIL $label: disposable MySQL did not become ready" >&2
        echo "--- $label MySQL error log ---" >&2
        cat "$errorlog" >&2 2>/dev/null || true
        echo "--- $label MySQL stdout ---" >&2
        cat "$root/server.stdout" >&2 2>/dev/null || true
        cleanup
        FAILED=$((FAILED + 1))
        return
    fi

    if ! "$PHP_BIN" -r 'require $argv[1]; try { DisposableDbTestConfigurationGuard::authorize(["repo"=>$argv[2],"app_root"=>$argv[3],"resource_root"=>$argv[4],"host"=>"127.0.0.1","port"=>$argv[5],"name"=>$argv[6],"user"=>$argv[7]]); echo "configuration-guard=PASS\n"; } catch (Throwable $e) { fwrite(STDERR, "configuration-guard=FAIL: " . $e->getMessage() . "\n"); exit(1); }' \
        "$REPO/scripts/testing/DisposableDbTestConfigurationGuard.php" "$REPO" "$app_root" "$root" "$port" "$db" "$user"
    then
        echo "SUITE FAIL $label: disposable configuration identity rejected before SQL" >&2
        cleanup
        FAILED=$((FAILED + 1))
        return
    fi

    if ! "$PHP_BIN" -r 'require $argv[1];$r=DisposableDbExecutionAuthorizer::authorize((int)$argv[2],$argv[3],$argv[4],$argv[5],(int)$argv[6]);if(!$r["authorized"]){fwrite(STDERR,json_encode($r,JSON_UNESCAPED_SLASHES));exit(1);}echo "authorizer=PASS checks=",count($r["checks"]),"\n";' \
        "$REPO/scripts/testing/DisposableDbExecutionAuthorizer.php" "$pid" "$socket" "$data" "$root" "$port"
    then
        echo "SUITE FAIL $label: isolation authorizer rejected instance before SQL" >&2
        cleanup
        FAILED=$((FAILED + 1))
        return
    fi

    config_hash_before=$($PHP_BIN -r 'echo hash_file("sha256", $argv[1]);' "$app_root/storage/db_config.php")

    if ! "$MYSQL_BIN" --no-defaults --protocol=SOCKET --socket="$socket" -uroot <<SQL >/dev/null
CREATE DATABASE \`$db\`;
CREATE USER '$user'@'127.0.0.1' IDENTIFIED BY '$pass';
GRANT ALL PRIVILEGES ON \`$db\`.* TO '$user'@'127.0.0.1';
SQL
    then
        echo "SUITE FAIL $label: disposable database creation failed" >&2
        cleanup
        FAILED=$((FAILED + 1))
        return
    fi

    started=$(date +%s)
    set +e
    if [ "$prefix" = "OH_PROC" ]; then
        OH_PROC_REPO="$REPO" OH_PROC_APP_ROOT="$app_root" OH_PROC_DB_PID="$pid" OH_PROC_DB_SOCKET="$socket" OH_PROC_DB_DATADIR="$data" OH_PROC_DB_RESOURCE_ROOT="$root" OH_PROC_DB_PORT="$port" OH_PROC_DB_NAME="$db" OH_PROC_DB_USER="$user" "$PHP_BIN" "$app_root/$probe"
        rc=$?
    elif [ "$prefix" = "OH_SBAIO" ]; then
        OH_SBAIO_REPO="$REPO" OH_SBAIO_APP_ROOT="$app_root" OH_SBAIO_DB_PID="$pid" OH_SBAIO_DB_SOCKET="$socket" OH_SBAIO_DB_DATADIR="$data" OH_SBAIO_DB_RESOURCE_ROOT="$root" OH_SBAIO_DB_PORT="$port" OH_SBAIO_DB_NAME="$db" OH_SBAIO_DB_USER="$user" "$PHP_BIN" "$app_root/$probe"
        rc=$?
    elif [ "$prefix" = "OH_MFG_BOM" ]; then
        OH_MFG_BOM_REPO="$REPO" OH_MFG_BOM_APP_ROOT="$app_root" OH_MFG_BOM_DB_PID="$pid" OH_MFG_BOM_DB_SOCKET="$socket" OH_MFG_BOM_DB_DATADIR="$data" OH_MFG_BOM_DB_RESOURCE_ROOT="$root" OH_MFG_BOM_DB_PORT="$port" OH_MFG_BOM_DB_NAME="$db" OH_MFG_BOM_DB_USER="$user" "$PHP_BIN" "$app_root/$probe"
        rc=$?
    elif [ "$prefix" = "OH_EXACT" ]; then
        OH_EXACT_REPO="$REPO" OH_EXACT_APP_ROOT="$app_root" OH_EXACT_DB_PID="$pid" OH_EXACT_DB_SOCKET="$socket" OH_EXACT_DB_DATADIR="$data" OH_EXACT_DB_RESOURCE_ROOT="$root" OH_EXACT_DB_PORT="$port" OH_EXACT_DB_NAME="$db" OH_EXACT_DB_USER="$user" "$PHP_BIN" "$app_root/$probe"
        rc=$?
    elif [ "$prefix" = "OH_HOSP" ]; then
        OH_HOSP_REPO="$REPO" OH_HOSP_APP_ROOT="$app_root" OH_HOSP_DB_PID="$pid" OH_HOSP_DB_SOCKET="$socket" OH_HOSP_DB_DATADIR="$data" OH_HOSP_DB_RESOURCE_ROOT="$root" OH_HOSP_DB_PORT="$port" OH_HOSP_DB_NAME="$db" OH_HOSP_DB_USER="$user" "$PHP_BIN" "$app_root/$probe"
        rc=$?
    elif [ "$prefix" = "OH_IPM" ]; then
        OH_IPM_REPO="$REPO" OH_IPM_APP_ROOT="$app_root" OH_IPM_DB_PID="$pid" OH_IPM_DB_SOCKET="$socket" OH_IPM_DB_DATADIR="$data" OH_IPM_DB_RESOURCE_ROOT="$root" OH_IPM_DB_PORT="$port" OH_IPM_DB_NAME="$db" OH_IPM_DB_USER="$user" "$PHP_BIN" "$app_root/$probe" ${4:+"$4"}
        rc=$?
    else
        OH_MFG_REPO="$REPO" OH_MFG_APP_ROOT="$app_root" OH_MFG_DB_PID="$pid" OH_MFG_DB_SOCKET="$socket" OH_MFG_DB_DATADIR="$data" OH_MFG_DB_RESOURCE_ROOT="$root" OH_MFG_DB_PORT="$port" OH_MFG_DB_NAME="$db" OH_MFG_DB_USER="$user" "$PHP_BIN" "$app_root/$probe"
        rc=$?
    fi
    set -e
    config_hash_after=$($PHP_BIN -r 'echo hash_file("sha256", $argv[1]);' "$app_root/storage/db_config.php")
    if [ "$config_hash_before" != "$config_hash_after" ]; then
        echo "SUITE FAIL $label: disposable configuration changed during probe" >&2
        rc=1
    fi
    if ! "$PHP_BIN" -r 'require $argv[1];$m=json_decode((string)file_get_contents($argv[3]),true,512,JSON_THROW_ON_ERROR);IsolatedSourceRootTestRunner::assertManifestUnchanged($argv[2],$m);' \
        "$REPO/scripts/testing/IsolatedSourceRootTestRunner.php" "$app_root" "$source_workspace/source-manifest.json"; then
        echo "SUITE FAIL $label: staged source manifest changed during probe" >&2
        rc=1
    fi
    elapsed=$(( $(date +%s) - started ))

    "$MYSQLADMIN_BIN" --no-defaults --protocol=SOCKET --socket="$socket" -uroot shutdown >/dev/null 2>&1 || true
    shutdown_done=1
    for _ in $(seq 1 60); do
        kill -0 "$pid" 2>/dev/null || break
        sleep .2
    done
    stopped=1
    kill -0 "$pid" 2>/dev/null && stopped=0
    socket_removed=1
    [ -S "$socket" ] && socket_removed=0
    cleanup

    installed_ok=1
    if [ -n "$INSTALLED_PID" ]; then
        kill -0 "$INSTALLED_PID" 2>/dev/null || installed_ok=0
        lsof -nP -iTCP:3306 -sTCP:LISTEN 2>/dev/null | grep -F 3306 >/dev/null || installed_ok=0
    fi
    if [ "$rc" -eq 0 ] && [ "$stopped" -eq 1 ] && [ "$socket_removed" -eq 1 ] && [ "$installed_ok" -eq 1 ]; then
        echo "SUITE PASS $label duration=${elapsed}s cleanup=true installed_service_preserved=true"
    else
        echo "SUITE FAIL $label duration=${elapsed}s rc=$rc stopped=$stopped socket_removed=$socket_removed installed_service_preserved=$installed_ok" >&2
        FAILED=$((FAILED + 1))
    fi
}

run_static "authorizer-safety" "scripts/testing/probe_disposable_db_execution_authorizer.php"
run_static "procurement-transaction-audit" "apps/Procurement/Tests/probe_transaction_contract_audit.php"
run_static "procurement-method-boundaries" "apps/Procurement/Tests/probe_order_receipt_method_boundaries.php"
run_static "ipm033-process-configuration" "apps/Manufacturing/modules/InjectionMolding/Tests/probe_ipm033_process_configuration.php"
run_static "ipm034-material-bom" "apps/Manufacturing/modules/InjectionMolding/Tests/probe_ipm034_material_bom.php"
run_static "ipm040-qualification-contract" "apps/Manufacturing/modules/QCEntries/Tests/probe_ipm040_qualification_contract.php"
run_static "work-entry-creation-admission" "apps/Shell/Tests/probe_work_entry_creation_admission.php"
run_static "served-bootstrap-loading" "scripts/testing/probe_served_bootstrap_loading.php"
run_static "report-hub-route-drift" "apps/Shell/Tests/probe_report_hub_route_drift.php"
run_static "work-entry-receipt-contract" "apps/Shell/Tests/probe_work_entry_receipt_contract.php"
run_static "defect-report-admission" "apps/Manufacturing/modules/QCEntries/Tests/probe_defect_report_admission.php"
run_static "work-entry-status-contract" "apps/Shell/Tests/probe_work_entry_status_contract.php"
run_static "machine-issue-admission" "apps/Manufacturing/modules/Machines/Tests/probe_machine_issue_admission.php"
run_static "assembly-progress-auth" "apps/Manufacturing/Tests/probe_assembly_progress_auth.php"
run_static "qr-ledger-delegation" "apps/Platform/modules/QRCode/Tests/probe_qr_ledger_delegation.php"
run_static "qr-product-options-contract" "apps/Manufacturing/modules/Products/Tests/probe_qr_product_options_contract.php"
run_static "manufacturing-manifest-alignment" "apps/Manufacturing/Tests/probe_manifest_alignment.php"

case "${OH_TEST_ONLY:-}" in
    '')
        run_disposable_probe "procurement-concurrency" "OH_PROC" "apps/Procurement/Tests/probe_procurement_concurrency.php"
        run_disposable_probe "procurement-organization-migration" "OH_PROC" "apps/Procurement/Tests/probe_procurement_organization_migration.php"
        run_disposable_probe "sbaio-sales-status" "OH_SBAIO" "apps/SBAIO/Tests/probe_behavioral_sales_status.php"
        run_disposable_probe "manufacturing-transaction" "OH_MFG" "apps/Manufacturing/Tests/probe_upstream_supply_transaction.php"
        run_disposable_probe "manufacturing-concurrency" "OH_MFG" "apps/Manufacturing/Tests/probe_upstream_supply_concurrency.php"
        ;;
    manufacturing-transaction)
        run_disposable_probe "manufacturing-transaction" "OH_MFG" "apps/Manufacturing/Tests/probe_upstream_supply_transaction.php"
        ;;
    manufacturing-concurrency)
        run_disposable_probe "manufacturing-concurrency" "OH_MFG" "apps/Manufacturing/Tests/probe_upstream_supply_concurrency.php"
        ;;
    manufacturing-posting-concurrency)
        run_disposable_probe "manufacturing-posting-concurrency" "OH_MFG" "scripts/testing/probe_posting_concurrency_database.php"
        ;;
    mfg-posting-operator)
        run_disposable_probe "mfg-posting-operator" "OH_MFG" "scripts/testing/probe_posting_operator_concurrency_database.php"
        ;;
    mfg-inventory-schema)
        run_disposable_probe "mfg-inventory-schema" "OH_IPM" "scripts/testing/probe_inventory_schema_normalization_database.php"
        ;;
    mfg-inventory-delegation)
        run_disposable_probe "mfg-inventory-delegation" "OH_IPM" "scripts/testing/probe_inventory_delegation_50k_database.php"
        ;;
    material-consumption-concurrency)
        run_disposable_probe "material-consumption-concurrency" "OH_IPM" "scripts/testing/probe_material_consumption_concurrency_database.php"
        ;;
    disruption-impact)
        run_disposable_probe "disruption-impact" "OH_IPM" "scripts/testing/probe_disruption_impact_database.php"
        ;;
    shift-handoff-isolation)
        run_disposable_probe "shift-handoff-isolation" "OH_IPM" "scripts/testing/probe_shift_handoff_isolation_database.php"
        ;;
    work-entry-entry-persistence)
        run_disposable_probe "work-entry-entry-persistence" "OH_IPM" "scripts/testing/probe_work_entry_production_persistence_database.php"
        ;;
    processing-mutations)
        run_disposable_probe "processing-mutations" "OH_IPM" "scripts/testing/probe_processing_mutations_database.php"
        ;;
    procurement-read-contract)
        run_disposable_probe "procurement-read-contract" "OH_IPM" "scripts/testing/probe_procurement_read_contract_database.php"
        ;;
    sbaio-submission-contracts)
        run_disposable_probe "sbaio-submission-contracts" "OH_SBAIO" "scripts/testing/probe_sbaio_submission_contracts_database.php"
        ;;
    assembly-plan-link)
        run_disposable_probe "assembly-plan-link" "OH_IPM" "scripts/testing/probe_assembly_plan_link_database.php"
        ;;
    personnel-assignment-link)
        run_disposable_probe "personnel-assignment-link" "OH_IPM" "scripts/testing/probe_personnel_assignment_link_database.php"
        ;;
    procurement-receipt-stock)
        run_disposable_probe "procurement-receipt-stock" "OH_IPM" "scripts/testing/probe_procurement_receipt_stock_database.php"
        ;;
    dispatch-execution)
        run_disposable_probe "dispatch-execution" "OH_IPM" "scripts/testing/probe_dispatch_execution_database.php"
        ;;
    machine-setup-recording)
        run_disposable_probe "machine-setup-recording" "OH_IPM" "scripts/testing/probe_machine_setup_recording_database.php"
        ;;
    manufacturing-e2e-cycle)
        run_disposable_probe "manufacturing-e2e-cycle" "OH_IPM" "scripts/testing/probe_manufacturing_e2e_cycle_database.php"
        ;;
    plant-performance)
        run_disposable_probe "plant-performance" "OH_IPM" "scripts/testing/probe_plant_performance_database.php"
        ;;
    sbaio-independence)
        run_disposable_probe "sbaio-independence" "OH_IPM" "scripts/testing/probe_sbaio_independence_database.php"
        ;;
    sbaio-workbook-demo-seed)
        run_disposable_probe "sbaio-workbook-demo-seed" "OH_IPM" "scripts/testing/probe_sbaio_workbook_demo_seed_database.php"
        ;;
    studio-controller-http)
        run_disposable_probe "studio-controller-http" "OH_IPM" "apps/Studio/tests/probe_studio_controller_http_harness.php"
        ;;
    catalog-independence)
        run_disposable_probe "catalog-independence" "OH_IPM" "scripts/testing/probe_catalog_independence_database.php"
        ;;
    ledger-source-boundary)
        run_disposable_probe "ledger-source-boundary" "OH_IPM" "scripts/testing/probe_ledger_source_boundary_database.php"
        ;;
    ledger-location-foundation)
        run_disposable_probe "ledger-location-foundation" "OH_IPM" "scripts/testing/probe_ledger_location_foundation_database.php"
        ;;
    ledger-transfer)
        run_disposable_probe "ledger-transfer" "OH_IPM" "scripts/testing/probe_ledger_transfer_database.php"
        ;;
    ledger-multi-transfer)
        run_disposable_probe "ledger-multi-transfer" "OH_IPM" "scripts/testing/probe_ledger_transfer_document_database.php"
        ;;
    ledger-cycle-count)
        run_disposable_probe "ledger-cycle-count" "OH_IPM" "scripts/testing/probe_ledger_cycle_count_database.php"
        ;;
    ledger-count-blind)
        run_disposable_probe "ledger-count-blind" "OH_IPM" "scripts/testing/probe_ledger_stock_count_blind_database.php"
        ;;
    lifecycle-decisions)
        run_disposable_probe "lifecycle-decisions" "OH_IPM" "scripts/testing/probe_production_lifecycle_decisions_database.php"
        ;;
    procurement-organization-migration)
        run_disposable_probe "procurement-organization-migration" "OH_PROC" "apps/Procurement/Tests/probe_procurement_organization_migration.php"
        ;;
    procurement-concurrency)
        run_disposable_probe "procurement-concurrency" "OH_PROC" "apps/Procurement/Tests/probe_procurement_concurrency.php"
        ;;
    procurement-mutation-authority)
        run_disposable_probe "procurement-mutation-authority" "OH_PROC" "scripts/testing/probe_procurement_mutation_authority_database.php"
        ;;
    procurement-report-acceptance)
        run_disposable_probe "procurement-report-acceptance" "OH_PROC" "apps/Procurement/Tests/probe_procurement_report_acceptance.php"
        ;;
    sbaio-sales-status)
        run_disposable_probe "sbaio-sales-status" "OH_SBAIO" "apps/SBAIO/Tests/probe_behavioral_sales_status.php"
        ;;
    sbaio-lifecycle)
        run_disposable_probe "sbaio-lifecycle" "OH_SBAIO" "apps/SBAIO/Tests/probe_lifecycle_execution_boundary.php"
        ;;
    manufacturing-bom)
        run_disposable_probe "manufacturing-bom" "OH_MFG_BOM" "apps/Manufacturing/modules/Bom/Tests/probe_bom_contract.php"
        ;;
    ipm-product-item-mapping)
        run_disposable_probe "ipm-map" "OH_IPM" "apps/Manufacturing/modules/Products/Tests/probe_product_item_mapping_database.php"
        ;;
    ipm-consolidated)
        run_disposable_probe "ipm-consolidated" "OH_IPM" "apps/Manufacturing/modules/InjectionMolding/Tests/probe_ipm020_consolidated_database_qualification.php"
        ;;
    ipm044a-read-evidence)
        run_disposable_probe "ipm044a-read-evidence" "OH_IPM" "scripts/testing/probe_ipm044a_database_qualification.php"
        ;;
    leader-plan-intake)
        run_disposable_probe "leader-plan-intake" "OH_IPM" "scripts/testing/probe_leader_plan_intake_database_qualification.php"
        ;;
    leader-dashboard-admission)
        run_disposable_probe "leader-dashboard-admission" "OH_IPM" "scripts/testing/probe_leader_dashboard_admission_database.php"
        ;;
    p1-demand-org-isolation)
        run_disposable_probe "p1-demand-org-isolation" "OH_IPM" "scripts/testing/probe_p1_demand_org_isolation_database.php"
        ;;
    lp-p0-route-adapter)
        run_disposable_probe "lp-p0-route-adapter" "OH_IPM" "scripts/testing/probe_lp_p0_route_adapter_database.php"
        ;;
    coverage-draft-route)
        run_disposable_probe "coverage-draft-route" "OH_IPM" "scripts/testing/probe_coverage_draft_route_database.php"
        ;;
    qc-authorization-route)
        run_disposable_probe "qc-authorization-route" "OH_IPM" "scripts/testing/probe_qc_authorization_route_database.php"
        ;;
    workentry-approval-route)
        run_disposable_probe "workentry-approval-route" "OH_IPM" "scripts/testing/probe_workentry_approval_route_database.php"
        ;;
    planning-draft-submit)
        run_disposable_probe "planning-draft-submit" "OH_IPM" "scripts/testing/probe_planning_draft_submit_route_database.php"
        ;;
    planning-draft-edit)
        run_disposable_probe "planning-draft-edit" "OH_IPM" "scripts/testing/probe_planning_draft_edit_route_database.php"
        ;;
    qc-plan-linkage)
        run_disposable_probe "qc-plan-linkage" "OH_IPM" "scripts/testing/probe_qc_plan_linkage_route_database.php"
        ;;
    r12-management-workspace)
        run_disposable_probe "r12-management-workspace" "OH_IPM" "scripts/testing/probe_r12_management_workspace_database.php"
        ;;
    org-selector-isolation)
        run_disposable_probe "org-selector-isolation" "OH_IPM" "scripts/testing/probe_org_selector_isolation_database.php"
        ;;
    dailyorders-mutation-isolation)
        run_disposable_probe "dailyorders-mutation-isolation" "OH_IPM" "scripts/testing/probe_dailyorders_mutation_isolation_database.php"
        ;;
    dailyorders-import-isolation)
        run_disposable_probe "dailyorders-import-isolation" "OH_IPM" "scripts/testing/probe_dailyorders_import_isolation_database.php"
        ;;
    preorders-mutation-isolation)
        run_disposable_probe "preorders-mutation-isolation" "OH_IPM" "scripts/testing/probe_preorders_mutation_isolation_database.php"
        ;;
    preorders-import-isolation)
        run_disposable_probe "preorders-import-isolation" "OH_IPM" "scripts/testing/probe_preorders_import_isolation_database.php"
        ;;
    part360-admission)
        run_disposable_probe "part360-admission" "OH_IPM" "scripts/testing/probe_part360_admission_database.php"
        ;;
    ledger-rebuild-atomicity)
        run_disposable_probe "ledger-rebuild-atomicity" "OH_IPM" "scripts/testing/probe_ledger_rebuild_atomicity_database.php"
        ;;
    ledger-global-rebuild-atomicity)
        run_disposable_probe "ledger-global-rebuild-atomicity" "OH_IPM" "scripts/testing/probe_ledger_global_rebuild_atomicity_database.php"
        ;;
    ledger-writer-locking)
        run_disposable_probe "ledger-writer-locking" "OH_IPM" "scripts/testing/probe_ledger_writer_locking_database.php"
        ;;
    ledger-global-concurrency)
        run_disposable_probe "ledger-global-concurrency" "OH_IPM" "scripts/testing/probe_ledger_global_concurrency_database.php"
        ;;
    ledger-scale)
        run_disposable_probe "ledger-scale" "OH_IPM" "scripts/testing/probe_ledger_scale_database.php"
        ;;
    ledger-schema-variants)
        run_disposable_probe "ledger-schema-variants-a" "OH_IPM" "scripts/testing/probe_ledger_schema_variants_database.php" "a"
        run_disposable_probe "ledger-schema-variants-b" "OH_IPM" "scripts/testing/probe_ledger_schema_variants_database.php" "b"
        ;;
    ledger-phase-timing)
        run_disposable_probe "ledger-phase-timing-a" "OH_IPM" "scripts/testing/probe_ledger_phase_timing_database.php" "a"
        run_disposable_probe "ledger-phase-timing-b" "OH_IPM" "scripts/testing/probe_ledger_phase_timing_database.php" "b"
        ;;
    ledger-phantom-reassignment)
        run_disposable_probe "ledger-phantom-reassignment-a" "OH_IPM" "scripts/testing/probe_ledger_phantom_reassignment_database.php" "a"
        run_disposable_probe "ledger-phantom-reassignment-b" "OH_IPM" "scripts/testing/probe_ledger_phantom_reassignment_database.php" "b"
        ;;
    ledger-recalc-skip)
        run_disposable_probe "ledger-recalc-skip" "OH_IPM" "scripts/testing/probe_ledger_recalc_skip_database.php"
        ;;
    ledger-kpi-delayed)
        run_disposable_probe "ledger-kpi-delayed" "OH_IPM" "scripts/testing/probe_kpi_delayed_jobs_database.php"
        ;;
    ledger-kpi-qc-evidence)
        run_disposable_probe "ledger-kpi-qc-evidence" "OH_IPM" "scripts/testing/probe_kpi_qc_evidence_database.php"
        ;;
    ledger-kpi-plan-create)
        run_disposable_probe "ledger-kpi-plan-create" "OH_IPM" "scripts/testing/probe_kpi_plan_create_database.php"
        ;;
    ledger-kpi-workboard-prefill)
        run_disposable_probe "ledger-kpi-workboard-prefill" "OH_IPM" "scripts/testing/probe_kpi_workboard_prefill_database.php"
        ;;
    ledger-kpi-entry-form)
        run_disposable_probe "ledger-kpi-entry-form" "OH_IPM" "scripts/testing/probe_kpi_entry_form_database.php"
        ;;
    ledger-kpi-u-navigation)
        run_disposable_probe "ledger-kpi-u-navigation" "OH_IPM" "scripts/testing/probe_kpi_u_navigation_database.php"
        ;;
    ipm-qc-progress-ownership)
        run_disposable_probe "ipm-qc-progress-ownership" "OH_IPM" "scripts/testing/probe_qc_progress_ownership_database.php"
        ;;
    ipm040-qc-traceability)
        run_disposable_probe "ipm040-qc-traceability" "OH_IPM" "apps/Manufacturing/modules/QCEntries/Tests/probe_ipm040_database_qualification.php"
        ;;
    ipm-controller-acceptance)
        run_disposable_probe "ipm-controller-acceptance" "OH_IPM" "apps/Manufacturing/modules/InjectionMolding/Tests/probe_ipm023_controller_acceptance.php"
        ;;
    ipm029-controller-acceptance)
        run_disposable_probe "ipm029-controller-acceptance" "OH_IPM" "apps/Manufacturing/modules/InjectionMolding/Tests/probe_ipm029_controller_acceptance.php"
        ;;
    ipm030-controller-acceptance)
        run_disposable_probe "ipm030-controller-acceptance" "OH_IPM" "apps/Manufacturing/modules/InjectionMolding/Tests/probe_ipm030_controller_acceptance.php"
        ;;
    ipm-plugin-lifecycle)
        run_disposable_probe "ipm-plugin-lifecycle" "OH_IPM" "apps/Manufacturing/modules/InjectionMolding/Tests/probe_ipm024_plugin_manager_lifecycle.php"
        ;;
    ipm025-mold-projection)
        run_disposable_probe "ipm025-mold-projection" "OH_IPM" "apps/Manufacturing/modules/Products/Tests/probe_ipm025_part360_mold_projection_database.php"
        ;;
    preparation-containment)
        run_disposable_probe "preparation-containment" "OH_IPM" "scripts/testing/probe_preparation_containment_route_database.php"
        ;;
    coverage-realtime-adapter)
        run_disposable_probe "coverage-realtime-adapter" "OH_IPM" "scripts/testing/probe_coverage_realtime_adapter_database.php"
        ;;
    materials-adapter-isolation)
        run_disposable_probe "materials-adapter-isolation" "OH_IPM" "scripts/testing/probe_materials_adapter_database.php"
        ;;
    dispatch-adapter-isolation)
        run_disposable_probe "dispatch-adapter-isolation" "OH_IPM" "scripts/testing/probe_dispatch_adapter_database.php"
        ;;
    preparation-read-isolation)
        run_disposable_probe "preparation-read-isolation" "OH_IPM" "scripts/testing/probe_preparation_read_isolation_database.php"
        ;;
    machine-availability)
        run_disposable_probe "machine-availability" "OH_IPM" "scripts/testing/probe_machine_availability_database.php"
        ;;
    hospitality-probes)
        run_disposable_probe "hospitality-probes" "OH_HOSP" "apps/Hospitality/Tests/run_all_hospitality_probes.php"
        ;;
    exact-step-migrations)
        run_disposable_probe "exact-step-migrations" "OH_EXACT" "platform/Updates/tests/probe_controlled_exact_step_migrations.php"
        ;;
    *)
        echo "Unknown OH_TEST_ONLY value: ${OH_TEST_ONLY}" >&2
        exit 2
        ;;
esac

if [ -n "$INSTALLED_PID" ]; then
    kill -0 "$INSTALLED_PID" 2>/dev/null && echo "installed_mysql_pid=$INSTALLED_PID preserved"
fi

echo "REGRESSION RESULTS suites=$TOTAL failed=$FAILED"
[ "$FAILED" -eq 0 ]
