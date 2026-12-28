<?php

declare(strict_types=1);

namespace Plugins\Base\Services;

use App\Core\DB;

/**
 * Operational scope resolution for dashboard assignments (extracted
 * Pass 258 from UserDashboardAssignmentService; behavior verbatim).
 * Owns scope-for-user reads, read-only preflight scope shaping and
 * table scope filters; the assignment service delegates here.
 */
final class UserScopeResolutionService
{
    public static function scopeForUser(int $userId): array
    {
        $rows = DB::fetchAll('SELECT * FROM user_operational_scopes WHERE user_id=? AND is_active=1', [$userId]);
        if (!$rows) {
            return self::emptyScope();
        }

        $scope = self::emptyScope();
        foreach ($rows as $row) {
            $machineId = (int)($row['machine_id'] ?? 0);
            $partId = (int)($row['part_id'] ?? 0);
            $taskType = trim((string)($row['task_type'] ?? ''));
            if ($machineId > 0) {
                $scope['machine_ids'][$machineId] = $machineId;
            }
            if ($partId > 0) {
                $scope['part_ids'][$partId] = $partId;
            }
            if ($taskType !== '') {
                $scope['task_types'][$taskType] = $taskType;
            }

            if ($scope['department_code'] === '' && trim((string)($row['department_code'] ?? '')) !== '') {
                $scope['department_code'] = trim((string)$row['department_code']);
            }
            if ($scope['branch_code'] === '' && trim((string)($row['branch_code'] ?? '')) !== '') {
                $scope['branch_code'] = trim((string)$row['branch_code']);
            }
            if ($scope['ownership_role'] === '' && trim((string)($row['ownership_role'] ?? '')) !== '') {
                $scope['ownership_role'] = trim((string)$row['ownership_role']);
            }
        }

        $scope['machine_ids'] = array_values($scope['machine_ids']);
        $scope['part_ids'] = array_values($scope['part_ids']);
        $scope['task_types'] = array_values($scope['task_types']);
        return $scope;
    }

    public static function emptyScope(): array
    {
        return [
            'machine_ids' => [],
            'part_ids' => [],
            'task_types' => [],
            'department_code' => '',
            'branch_code' => '',
            'ownership_role' => '',
        ];
    }

    public static function readOnlyScopeFromRows(array $rows): array
    {
        $scope = self::emptyScope();
        foreach ($rows as $row) {
            foreach (['machine_id' => 'machine_ids', 'part_id' => 'part_ids'] as $column => $key) {
                $value = $row[$column] ?? null;
                if ($value === null || $value === '') {
                    continue;
                }
                if (!is_int($value) && !(is_string($value) && preg_match('/^-?[0-9]+$/', trim($value)) === 1)) {
                    throw new \UnexpectedValueException('Malformed operational scope identifier');
                }
                $id = (int)$value;
                if ($id === -1 || $id > 0) {
                    $scope[$key][] = $id;
                } else {
                    throw new \UnexpectedValueException('Malformed operational scope identifier');
                }
            }

            $taskType = $row['task_type'] ?? null;
            if ($taskType !== null && $taskType !== '') {
                if (!is_string($taskType) || trim($taskType) === '') {
                    throw new \UnexpectedValueException('Malformed operational task scope');
                }
                $scope['task_types'][] = trim($taskType);
            }

            foreach (['department_code', 'branch_code', 'ownership_role'] as $key) {
                $value = $row[$key] ?? null;
                if ($value === null || $value === '') {
                    continue;
                }
                if (!is_string($value) || trim($value) === '') {
                    throw new \UnexpectedValueException('Malformed operational scope attribute');
                }
                $value = trim($value);
                if ($scope[$key] !== '' && $scope[$key] !== $value) {
                    throw new \UnexpectedValueException('Conflicting operational scope evidence');
                }
                $scope[$key] = $value;
            }
        }

        foreach (['machine_ids', 'part_ids', 'task_types'] as $key) {
            $scope[$key] = array_values(array_unique($scope[$key], SORT_REGULAR));
        }
        return $scope;
    }

    public static function readOnlyScopeState(array $scope): string
    {
        foreach (['machine_ids', 'part_ids', 'task_types'] as $key) {
            if (!array_key_exists($key, $scope) || !is_array($scope[$key])) {
                return 'unavailable';
            }
        }
        foreach (['machine_ids', 'part_ids'] as $key) {
            foreach ($scope[$key] as $value) {
                if ((is_int($value) && $value === -1) || (is_string($value) && trim($value) === '-1')) {
                    return 'restricted';
                }
            }
        }
        foreach ($scope['task_types'] as $value) {
            if (trim((string)$value) === '-1') {
                return 'restricted';
            }
        }
        foreach (['department_code', 'branch_code', 'ownership_role'] as $key) {
            if (!array_key_exists($key, $scope) || !is_string($scope[$key])) {
                return 'unavailable';
            }
            if (trim($scope[$key]) !== '') {
                return 'restricted';
            }
        }
        foreach (['machine_ids', 'part_ids', 'task_types'] as $key) {
            if ($scope[$key] !== []) {
                return 'restricted';
            }
        }
        return 'unrestricted';
    }

    public static function scopeFiltersForTable(array $scope, string $table, array $columnToScopeKey): array
    {
        \Plugins\Base\Services\UserDashboardAssignmentService::ensureSchema();

        $sql = '';
        $params = [];
        foreach ($columnToScopeKey as $column => $scopeKey) {
            if (!self::columnExists($table, $column)) {
                continue;
            }

            if (in_array($scopeKey, ['machine_ids', 'part_ids'], true)) {
                $values = array_values(array_filter(array_map('intval', (array)($scope[$scopeKey] ?? [])), static fn (int $v): bool => $v > 0));
                if (!$values) {
                    continue;
                }
                $holders = implode(',', array_fill(0, count($values), '?'));
                $sql .= " AND {$column} IN ({$holders})";
                foreach ($values as $v) {
                    $params[] = $v;
                }
                continue;
            }

            if (in_array($scopeKey, ['department_code', 'branch_code'], true)) {
                $value = trim((string)($scope[$scopeKey] ?? ''));
                if ($value === '') {
                    continue;
                }
                $sql .= " AND {$column} = ?";
                $params[] = $value;
            }
        }

        return ['sql' => $sql, 'params' => $params];
    }

    private static function columnExists(string $table, string $column): bool
    {
        try {
            $safeTable = DB::conn()->real_escape_string($table);
            $safeColumn = DB::conn()->real_escape_string($column);
            $row = DB::fetchOne("SHOW COLUMNS FROM {$safeTable} LIKE '{$safeColumn}'");
            return (bool)$row;
        } catch (\Throwable $e) {
            return false;
        }
    }

    public static function moduleVisibilityForUser(int $userId): array
    {
        $rows = DB::fetchAll('SELECT module_key FROM user_module_visibility WHERE user_id=? AND is_enabled=1 ORDER BY module_key ASC', [$userId]);
        $keys = [];
        foreach ($rows as $row) {
            $module = trim((string)($row['module_key'] ?? ''));
            if ($module !== '') {
                $keys[] = $module;
            }
        }
        return $keys;
    }
}
