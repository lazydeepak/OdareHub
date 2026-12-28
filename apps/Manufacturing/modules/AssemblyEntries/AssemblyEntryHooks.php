<?php

declare(strict_types=1);

namespace Apps\Manufacturing\Modules\AssemblyEntries;

use App\Core\EntityContext;

/**
 * Responsibility: Entity lifecycle hooks for AssemblyEntry —
 * create/update defaulting and audit capture for the EntityStore.
 * Layer: Apps\Manufacturing\Modules\AssemblyEntries
 * Dependencies: App\Core\EntityContext.
 * Key Side Effects: mutates only the in-flight entity data array
 * (defaults/derivations); persistence remains with the gateway.
 * Tables: none directly.
 */
class AssemblyEntryHooks
{
    private static array $auditLog = [];

    public static function reset(): void
    {
        self::$auditLog = [];
    }

    public static function getAuditLog(): array
    {
        return self::$auditLog;
    }

    public static function beforeCreate(array &$data, ?array $original, EntityContext $context): void
    {
        if (!isset($data['status'])) {
            $data['status'] = 'draft';
        }
        self::$auditLog[] = [
            'stage' => 'before_create',
            'data' => $data,
            'user_id' => $context->userId,
        ];
    }

    public static function afterCreate(array &$data, ?array $original, EntityContext $context): void
    {
        self::$auditLog[] = [
            'stage' => 'after_create',
            'data' => $data,
            'user_id' => $context->userId,
        ];
    }

    public static function beforeUpdate(array &$data, ?array $original, EntityContext $context): void
    {
        self::$auditLog[] = [
            'stage' => 'before_update',
            'data' => $data,
            'original' => $original,
            'user_id' => $context->userId,
        ];
    }

    public static function afterUpdate(array &$data, ?array $original, EntityContext $context): void
    {
        self::$auditLog[] = [
            'stage' => 'after_update',
            'data' => $data,
            'original' => $original,
            'user_id' => $context->userId,
        ];
    }
}
