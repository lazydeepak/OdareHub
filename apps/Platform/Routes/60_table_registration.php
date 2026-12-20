<?php
declare(strict_types=1);

use Apps\Platform\Services\BaseSchemaBuilderService;

// ------------------------------------------------------
// Admin Builder (Base Schema Governance) + App Tools
// Route registration owned by Platform; controllers remain in Base/AdminTools plugins.
// ------------------------------------------------------
$router->get('/admin/base', function() use ($view) {
    BaseSchemaBuilderService::requireSystemBuilder();
    BaseSchemaBuilderService::ensureTables();

    $modules = \App\Core\DB::fetchAll(
        'SELECT m.*, COALESCE(f.total_fields, 0) AS total_fields, COALESCE(f.active_fields, 0) AS active_fields
         FROM base_module_registry m
         LEFT JOIN (
            SELECT module_key,
                   COUNT(*) AS total_fields,
                   SUM(CASE WHEN status = \'active\' THEN 1 ELSE 0 END) AS active_fields
            FROM base_field_registry
            GROUP BY module_key
         ) f ON f.module_key = m.module_key
         ORDER BY m.label ASC'
    );

    $moduleKey = trim((string)($_GET['module'] ?? 'products'));
    $module = \App\Core\DB::fetchOne('SELECT * FROM base_module_registry WHERE module_key=? LIMIT 1', [$moduleKey]);
    if (!$module) {
        $module = $modules[0] ?? null;
        $moduleKey = (string)($module['module_key'] ?? '');
    }

    $fields = [];
    $dbColumns = [];
    $editingField = null;
    if ($module) {
        $fields = \App\Core\DB::fetchAll('SELECT * FROM base_field_registry WHERE module_key=? ORDER BY sort_order ASC, id ASC', [$moduleKey]);
        $editFieldId = (int)($_GET['field_id'] ?? 0);
        if ($editFieldId > 0) {
            $editingField = \App\Core\DB::fetchOne('SELECT * FROM base_field_registry WHERE id=? AND module_key=? LIMIT 1', [$editFieldId, $moduleKey]);
        }

        $tableName = (string)($module['table_name'] ?? '');
        if ($tableName !== '') {
            $quotedTable = '`' . str_replace('`', '``', $tableName) . '`';
            $dbColumns = \App\Core\DB::fetchAll("SHOW COLUMNS FROM {$quotedTable}");
        }
    }

    $auditRows = \App\Core\DB::fetchAll('SELECT * FROM base_schema_audit_log ORDER BY id DESC LIMIT 80');

    $dbTables = BaseSchemaBuilderService::tableList();
    $registeredByTable = [];
    $syncPlans = [];
    foreach ($modules as $m) {
        $registeredByTable[(string)($m['table_name'] ?? '')] = true;
        $syncPlans[(string)($m['module_key'] ?? '')] = BaseSchemaBuilderService::syncPlanForModule($m);
    }

    $unregisteredTables = [];
    foreach ($dbTables as $tbl) {
        if (!isset($registeredByTable[$tbl])) {
            $unregisteredTables[] = $tbl;
        }
    }

    $view->render('Base::admin/base_builder.php', [
        'pageTitle' => 'Base',
        'modules' => $modules,
        'module' => $module,
        'fields' => $fields,
        'editingField' => $editingField,
        'dbColumns' => $dbColumns,
        'syncPlans' => $syncPlans,
        'allDbTables' => $dbTables,
        'unregisteredTables' => $unregisteredTables,
        'auditRows' => $auditRows,
        'ok' => (string)($_GET['ok'] ?? ''),
        'err' => (string)($_GET['err'] ?? ''),
    ]);
    return null;
});

$router->post('/admin/base/modules/register', function() {
    BaseSchemaBuilderService::requireSystemBuilder();
    \App\Core\Auth::bootSession();
    \App\Core\Auth::requireCsrf((string)($_POST['csrf'] ?? ''));
    BaseSchemaBuilderService::ensureTables();

    $tables = $_POST['tables'] ?? [];
    $tables = is_array($tables) ? $tables : [];
    $tables = array_values(array_unique(array_filter(array_map(static fn($v) => trim((string)$v), $tables), static fn($v) => $v !== '')));
    if (empty($tables)) {
        header('Location: /admin/base?err=' . urlencode('Select at least one table to register.'));
        exit;
    }

    $available = array_flip(BaseSchemaBuilderService::tableList());
    $added = 0;
    foreach ($tables as $tableName) {
        if (!isset($available[$tableName])) {
            continue;
        }
        if (!preg_match('/^[a-zA-Z0-9_]+$/', $tableName)) {
            continue;
        }

        $exists = \App\Core\DB::fetchOne('SELECT id FROM base_module_registry WHERE table_name=? LIMIT 1', [$tableName]);
        if ($exists) {
            continue;
        }

        $baseKey = BaseSchemaBuilderService::makeModuleKey($tableName);
        $moduleKey = $baseKey;
        $i = 2;
        while (\App\Core\DB::fetchOne('SELECT id FROM base_module_registry WHERE module_key=? LIMIT 1', [$moduleKey])) {
            $moduleKey = $baseKey . '_' . $i;
            $i++;
        }

        \App\Core\DB::query(
            'INSERT INTO base_module_registry (module_key, label, table_name, is_active) VALUES (?,?,?,1)',
            [$moduleKey, BaseSchemaBuilderService::makeLabel($tableName), $tableName]
        );
        BaseSchemaBuilderService::audit('module_registered', $moduleKey, null, ['table' => $tableName]);
        $added++;
    }

    header('Location: /admin/base?ok=' . urlencode('Registered modules: ' . $added));
    exit;
});
