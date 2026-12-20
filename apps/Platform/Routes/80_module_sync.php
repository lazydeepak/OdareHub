<?php
declare(strict_types=1);

use Apps\Platform\Services\BaseSchemaBuilderService;

$router->post('/admin/base/schema-sync', function() {
    BaseSchemaBuilderService::requireSystemBuilder();
    \App\Core\Auth::bootSession();
    \App\Core\Auth::requireCsrf((string)($_POST['csrf'] ?? ''));
    BaseSchemaBuilderService::ensureTables();

    $moduleKey = trim((string)($_POST['module_key'] ?? ''));
    $confirm = trim((string)($_POST['confirm_sync'] ?? ''));
    $syncMode = (string)($_POST['sync_mode'] ?? 'apply');
    $isDryRun = $syncMode === 'dry_run';
    if ($moduleKey === '') {
        header('Location: /admin/base?err=' . urlencode('Module key is required for schema sync.'));
        exit;
    }
    if (!$isDryRun && $confirm !== 'SYNC') {
        header('Location: /admin/base?module=' . urlencode($moduleKey) . '&err=' . urlencode('Type SYNC to confirm schema sync.'));
        exit;
    }

    try {
        $module = \App\Core\DB::fetchOne('SELECT * FROM base_module_registry WHERE module_key=? LIMIT 1', [$moduleKey]);
        if (!$module) {
            throw new \RuntimeException('Unknown module key.');
        }

        $plan = BaseSchemaBuilderService::syncPlanForModule($module);
        if (($plan['error'] ?? null) !== null) {
            throw new \RuntimeException((string)$plan['error']);
        }

        $tableName = (string)($plan['table_name'] ?? '');
        $quotedTable = '`' . str_replace('`', '``', $tableName) . '`';
        $applied = 0;
        $appliedColumns = [];

        if ($isDryRun) {
            BaseSchemaBuilderService::audit('schema_sync_dry_run', $moduleKey, null, [
                'table' => $tableName,
                'pending_columns' => array_values(array_map(static fn($r) => (string)($r['column_name'] ?? ''), (array)($plan['pending'] ?? []))),
                'pending_count' => (int)($plan['pending_count'] ?? 0),
            ]);
            header('Location: /admin/base?module=' . urlencode($moduleKey) . '&ok=' . urlencode('Dry run complete. Pending columns: ' . (int)($plan['pending_count'] ?? 0)));
            exit;
        }

        $db = \App\Core\DB::conn();
        $db->begin_transaction();
        foreach ((array)($plan['pending'] ?? []) as $pending) {
            $colName = (string)($pending['column_name'] ?? '');
            $definition = (string)($pending['definition'] ?? '');
            if ($colName === '' || $definition === '') {
                continue;
            }
            $quotedColumn = '`' . str_replace('`', '``', $colName) . '`';
            $sql = 'ALTER TABLE ' . $quotedTable . ' ADD COLUMN ' . $quotedColumn . ' ' . $definition;
            \App\Core\DB::query($sql);
            \App\Core\DB::query('UPDATE base_field_registry SET last_synced_at=NOW(), updated_by=?, updated_at=NOW() WHERE id=? LIMIT 1', [
                BaseSchemaBuilderService::currentUserEmail(),
                (int)($pending['field_id'] ?? 0),
            ]);
            $applied++;
            $appliedColumns[] = $colName;
        }

        BaseSchemaBuilderService::audit('schema_sync', $moduleKey, null, [
            'table' => $tableName,
            'applied_columns' => $appliedColumns,
            'applied_count' => $applied,
        ]);

        $db->commit();
        header('Location: /admin/base?module=' . urlencode($moduleKey) . '&ok=' . urlencode('Schema sync complete. Added columns: ' . $applied));
        exit;
    } catch (\Throwable $e) {
        try {
            \App\Core\DB::conn()->rollback();
        } catch (\Throwable $ignored) {
        }
        header('Location: /admin/base?module=' . urlencode($moduleKey) . '&err=' . urlencode($e->getMessage()));
        exit;
    }
});

$router->post('/admin/base/schema-sync-bulk', function() {
    BaseSchemaBuilderService::requireSystemBuilder();
    \App\Core\Auth::bootSession();
    \App\Core\Auth::requireCsrf((string)($_POST['csrf'] ?? ''));
    BaseSchemaBuilderService::ensureTables();

    $moduleKeys = $_POST['module_keys'] ?? [];
    $moduleKeys = is_array($moduleKeys) ? $moduleKeys : [];
    $moduleKeys = array_values(array_unique(array_filter(array_map(static fn($v) => trim((string)$v), $moduleKeys), static fn($v) => $v !== '')));
    $syncMode = (string)($_POST['sync_mode'] ?? 'dry_run');
    $isDryRun = $syncMode === 'dry_run';
    $confirm = trim((string)($_POST['confirm_sync'] ?? ''));

    if (empty($moduleKeys)) {
        header('Location: /admin/base?err=' . urlencode('Select at least one module for sync.'));
        exit;
    }
    if (!$isDryRun && $confirm !== 'SYNC') {
        header('Location: /admin/base?err=' . urlencode('Type SYNC to apply selected module sync.'));
        exit;
    }

    $plans = [];
    $pendingTotal = 0;
    foreach ($moduleKeys as $moduleKey) {
        $module = \App\Core\DB::fetchOne('SELECT * FROM base_module_registry WHERE module_key=? LIMIT 1', [$moduleKey]);
        if (!$module) {
            continue;
        }
        $plan = BaseSchemaBuilderService::syncPlanForModule($module);
        $plans[] = $plan;
        $pendingTotal += (int)($plan['pending_count'] ?? 0);
    }

    if ($isDryRun) {
        foreach ($plans as $plan) {
            BaseSchemaBuilderService::audit('schema_sync_dry_run', (string)($plan['module_key'] ?? 'unknown'), null, [
                'table' => (string)($plan['table_name'] ?? ''),
                'pending_columns' => array_values(array_map(static fn($r) => (string)($r['column_name'] ?? ''), (array)($plan['pending'] ?? []))),
                'pending_count' => (int)($plan['pending_count'] ?? 0),
                'bulk' => true,
            ]);
        }
        header('Location: /admin/base?ok=' . urlencode('Bulk dry run complete. Pending columns: ' . $pendingTotal));
        exit;
    }

    $db = \App\Core\DB::conn();
    $db->begin_transaction();
    try {
        $appliedTotal = 0;
        foreach ($plans as $plan) {
            if (($plan['error'] ?? null) !== null) {
                continue;
            }

            $moduleKey = (string)($plan['module_key'] ?? '');
            $tableName = (string)($plan['table_name'] ?? '');
            if ($moduleKey === '' || $tableName === '') {
                continue;
            }
            $quotedTable = '`' . str_replace('`', '``', $tableName) . '`';
            $appliedColumns = [];
            foreach ((array)($plan['pending'] ?? []) as $pending) {
                $colName = (string)($pending['column_name'] ?? '');
                $definition = (string)($pending['definition'] ?? '');
                if ($colName === '' || $definition === '') {
                    continue;
                }

                $quotedColumn = '`' . str_replace('`', '``', $colName) . '`';
                \App\Core\DB::query('ALTER TABLE ' . $quotedTable . ' ADD COLUMN ' . $quotedColumn . ' ' . $definition);
                \App\Core\DB::query('UPDATE base_field_registry SET last_synced_at=NOW(), updated_by=?, updated_at=NOW() WHERE id=? LIMIT 1', [
                    BaseSchemaBuilderService::currentUserEmail(),
                    (int)($pending['field_id'] ?? 0),
                ]);
                $appliedColumns[] = $colName;
                $appliedTotal++;
            }

            BaseSchemaBuilderService::audit('schema_sync', $moduleKey, null, [
                'table' => $tableName,
                'applied_columns' => $appliedColumns,
                'applied_count' => count($appliedColumns),
                'bulk' => true,
            ]);
        }

        $db->commit();
        header('Location: /admin/base?ok=' . urlencode('Bulk sync complete. Added columns: ' . $appliedTotal));
        exit;
    } catch (\Throwable $e) {
        $db->rollback();
        header('Location: /admin/base?err=' . urlencode($e->getMessage()));
        exit;
    }
});
