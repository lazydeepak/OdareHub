<?php
declare(strict_types=1);

use Apps\Platform\Services\BaseSchemaBuilderService;

$router->post('/admin/base/field/save', function() {
    BaseSchemaBuilderService::requireSystemBuilder();
    \App\Core\Auth::bootSession();
    \App\Core\Auth::requireCsrf((string)($_POST['csrf'] ?? ''));
    BaseSchemaBuilderService::ensureTables();

    try {
        $moduleKey = trim((string)($_POST['module_key'] ?? ''));
        $fieldId = (int)($_POST['field_id'] ?? 0);
        $fieldKey = trim((string)($_POST['field_key'] ?? ''));
        $columnName = trim((string)($_POST['column_name'] ?? ''));
        $label = trim((string)($_POST['label'] ?? ''));
        $dataType = strtolower(trim((string)($_POST['data_type'] ?? 'varchar')));
        $maxLength = (int)($_POST['max_length'] ?? 0);
        $precision = (int)($_POST['precision_value'] ?? 0);
        $scale = (int)($_POST['scale_value'] ?? 0);
        $isRequired = (int)((string)($_POST['is_required'] ?? '0') === '1' ? 1 : 0);
        $isVisible = (int)((string)($_POST['is_visible'] ?? '1') === '1' ? 1 : 0);
        $defaultValue = trim((string)($_POST['default_value'] ?? ''));
        $optionsText = trim((string)($_POST['options_text'] ?? ''));
        $sortOrder = max(1, (int)($_POST['sort_order'] ?? 100));

        if ($moduleKey === '' || $fieldKey === '' || $columnName === '' || $label === '') {
            throw new \RuntimeException('Module, field key, column name, and label are required.');
        }
        if (!preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/', $columnName)) {
            throw new \RuntimeException('Column name must be a valid SQL identifier.');
        }
        if (!preg_match('/^[a-zA-Z_][a-zA-Z0-9_\.:-]*$/', $fieldKey)) {
            throw new \RuntimeException('Field key contains invalid characters.');
        }

        $allowedTypes = ['varchar', 'text', 'int', 'integer', 'bigint', 'decimal', 'date', 'datetime', 'tinyint', 'boolean', 'bool', 'json'];
        if (!in_array($dataType, $allowedTypes, true)) {
            throw new \RuntimeException('Unsupported data type.');
        }

        $module = \App\Core\DB::fetchOne('SELECT module_key FROM base_module_registry WHERE module_key=? LIMIT 1', [$moduleKey]);
        if (!$module) {
            throw new \RuntimeException('Unknown module key.');
        }

        $db = \App\Core\DB::conn();
        $db->begin_transaction();
        if ($fieldId > 0) {
            \App\Core\DB::query(
                'UPDATE base_field_registry
                 SET field_key=?, column_name=?, label=?, data_type=?, max_length=?, precision_value=?, scale_value=?,
                     is_required=?, default_value=?, options_text=?, is_visible=?, sort_order=?, updated_by=?, updated_at=NOW()
                 WHERE id=? LIMIT 1',
                [
                    $fieldKey,
                    $columnName,
                    $label,
                    $dataType,
                    $maxLength > 0 ? $maxLength : null,
                    $precision > 0 ? $precision : null,
                    $scale > 0 ? $scale : null,
                    $isRequired,
                    $defaultValue !== '' ? $defaultValue : null,
                    $optionsText !== '' ? $optionsText : null,
                    $isVisible,
                    $sortOrder,
                    BaseSchemaBuilderService::currentUserEmail(),
                    $fieldId,
                ]
            );
            BaseSchemaBuilderService::audit('field_updated', $moduleKey, $fieldId, [
                'field_key' => $fieldKey,
                'column_name' => $columnName,
                'label' => $label,
                'data_type' => $dataType,
                'is_required' => $isRequired,
                'is_visible' => $isVisible,
            ]);
        } else {
            \App\Core\DB::query(
                'INSERT INTO base_field_registry
                 (module_key, field_key, column_name, label, data_type, max_length, precision_value, scale_value,
                  is_required, default_value, options_text, is_visible, sort_order, status, created_by, updated_by)
                 VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
                [
                    $moduleKey,
                    $fieldKey,
                    $columnName,
                    $label,
                    $dataType,
                    $maxLength > 0 ? $maxLength : null,
                    $precision > 0 ? $precision : null,
                    $scale > 0 ? $scale : null,
                    $isRequired,
                    $defaultValue !== '' ? $defaultValue : null,
                    $optionsText !== '' ? $optionsText : null,
                    $isVisible,
                    $sortOrder,
                    'active',
                    BaseSchemaBuilderService::currentUserEmail(),
                    BaseSchemaBuilderService::currentUserEmail(),
                ]
            );
            $newId = (int)$db->insert_id;
            BaseSchemaBuilderService::audit('field_added', $moduleKey, $newId, [
                'field_key' => $fieldKey,
                'column_name' => $columnName,
                'label' => $label,
                'data_type' => $dataType,
                'is_required' => $isRequired,
                'is_visible' => $isVisible,
            ]);
        }
        $db->commit();
        header('Location: /admin/base?module=' . urlencode($moduleKey) . '&ok=' . urlencode('Field metadata saved.'));
        exit;
    } catch (\Throwable $e) {
        try {
            \App\Core\DB::conn()->rollback();
        } catch (\Throwable $ignored) {
        }
        header('Location: /admin/base?module=' . urlencode((string)($_POST['module_key'] ?? '')) . '&err=' . urlencode($e->getMessage()));
        exit;
    }
});

$router->post('/admin/base/field/disable', function() {
    BaseSchemaBuilderService::requireSystemBuilder();
    \App\Core\Auth::bootSession();
    \App\Core\Auth::requireCsrf((string)($_POST['csrf'] ?? ''));
    BaseSchemaBuilderService::ensureTables();

    $fieldId = (int)($_POST['field_id'] ?? 0);
    $moduleKey = trim((string)($_POST['module_key'] ?? ''));
    if ($fieldId <= 0 || $moduleKey === '') {
        header('Location: /admin/base?module=' . urlencode($moduleKey) . '&err=' . urlencode('Invalid field selection.'));
        exit;
    }

    \App\Core\DB::query(
        "UPDATE base_field_registry SET status='disabled', is_visible=0, updated_by=?, updated_at=NOW() WHERE id=? AND module_key=? LIMIT 1",
        [BaseSchemaBuilderService::currentUserEmail(), $fieldId, $moduleKey]
    );
    BaseSchemaBuilderService::audit('field_soft_disabled', $moduleKey, $fieldId, ['status' => 'disabled']);

    header('Location: /admin/base?module=' . urlencode($moduleKey) . '&ok=' . urlencode('Field soft-disabled.'));
    exit;
});
