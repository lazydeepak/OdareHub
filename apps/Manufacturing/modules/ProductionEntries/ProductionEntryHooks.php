<?php
declare(strict_types=1);

namespace Plugins\ProductionEntries;

use App\Core\EntityContext;
use Plugins\ProductionEntries\Services\ProductionEntryPlanReferenceService;

require_once __DIR__ . '/Services/ProductionEntryPlanReferenceService.php';

class ProductionEntryHooks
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
        if (!isset($data['production_date']) || $data['production_date'] === '') {
            $data['production_date'] = date('Y-m-d');
        }
        if (!isset($data['shift']) || $data['shift'] === '') {
            $data['shift'] = 'Day';
        }
        if (!isset($data['status']) || $data['status'] === '') {
            $data['status'] = 'Draft';
        }
        if (!isset($data['produced_qty'])) {
            $data['produced_qty'] = 0;
        }
        if (!isset($data['rejected_qty'])) {
            $data['rejected_qty'] = 0;
        }
        if ((int)($data['production_plan_id'] ?? 0) > 0) {
            $data = array_merge(
                $data,
                ProductionEntryPlanReferenceService::validateQuantities(
                    $data['produced_qty'],
                    $data['rejected_qty']
                )
            );
        }
        
        self::$auditLog[] = [
            'stage' => 'before_create',
            'data' => $data,
            'user_id' => $context->userId,
        ];
    }

    public static function afterCreate(array &$data, ?array $original, EntityContext $context): void
    {
        if ((int)($data['production_plan_id'] ?? 0) <= 0
            && isset($data['produced_qty']) && isset($data['rejected_qty'])) {
            $data['good_qty'] = max(0, (float)$data['produced_qty'] - (float)$data['rejected_qty']);
        }
        
        self::$auditLog[] = [
            'stage' => 'after_create',
            'data' => $data,
            'user_id' => $context->userId,
        ];
    }

    public static function beforeUpdate(array &$data, ?array $original, EntityContext $context): void
    {
        if (is_array($original)) {
            ProductionEntryPlanReferenceService::assertReferenceImmutable($data, $original);
            if ((int)($original['production_plan_id'] ?? 0) > 0
                && array_key_exists('product_id', $data)
                && (int)$data['product_id'] !== (int)($original['product_id'] ?? 0)) {
                throw new \RuntimeException('The Product on an IPM-linked production entry is immutable.');
            }
        }
        if ((int)($original['production_plan_id'] ?? 0) > 0) {
            $data = array_merge(
                $data,
                ProductionEntryPlanReferenceService::validateQuantities(
                    $data['produced_qty'] ?? null,
                    $data['rejected_qty'] ?? null
                )
            );
        } elseif (isset($data['produced_qty']) && isset($data['rejected_qty'])) {
            $data['good_qty'] = max(0, (float)$data['produced_qty'] - (float)$data['rejected_qty']);
        }
        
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
