<?php
declare(strict_types=1);

namespace Plugins\ProductionEntries;

use App\Core\EntityRegistry;

function register_production_entry_entity(): void
{
    EntityRegistry::register('ProductionEntry', [
        'fields' => [
            'id' => ['type' => 'int', 'primary' => true],
            'production_plan_id' => ['type' => 'int'],
            'organization_id' => ['type' => 'int'],
            'submission_identity' => ['type' => 'string'],
            'submission_fingerprint' => ['type' => 'string'],
            'planned_machine_id' => ['type' => 'int'],
            'planned_qty_snapshot' => ['type' => 'decimal'],
            'execution_reference_state' => ['type' => 'string'],
            'ipm_mold_id' => ['type' => 'int'],
            'ipm_mold_revision_id' => ['type' => 'int'],
            'ipm_mold_revision_no' => ['type' => 'int'],
            'ipm_contract_version' => ['type' => 'string'],
            'ipm_engineering_snapshot' => ['type' => 'text'],
            'ipm_assumptions_snapshot' => ['type' => 'text'],
            'ipm_calculation_snapshot' => ['type' => 'text'],
            'production_date' => ['type' => 'date', 'required' => true],
            'shift' => ['type' => 'string', 'default' => 'Day'],
            'start_at' => ['type' => 'datetime'],
            'finish_at' => ['type' => 'datetime'],
            'duration_minutes' => ['type' => 'decimal'],
            'setup_minutes' => ['type' => 'decimal'],
            'changeover_minutes' => ['type' => 'decimal'],
            'downtime_minutes' => ['type' => 'decimal'],
            'recorded_cycles' => ['type' => 'decimal'],
            'machine_id' => ['type' => 'int', 'required' => true],
            'product_id' => ['type' => 'int', 'required' => true],
            'produced_qty' => ['type' => 'decimal', 'default' => 0],
            'rejected_qty' => ['type' => 'decimal', 'default' => 0],
            'good_qty' => ['type' => 'decimal', 'default' => 0],
            'rejection_reason' => ['type' => 'text'],
            'exception_notes' => ['type' => 'text'],
            'status' => ['type' => 'string', 'default' => 'Draft'],
            'notes' => ['type' => 'text'],
            'created_at' => ['type' => 'datetime'],
            'updated_at' => ['type' => 'datetime'],
        ],
        'workflow' => [
            'states' => ['Draft', 'Open', 'Posted', 'Cancelled'],
            'transitions' => [
                'Draft' => ['Open', 'Cancelled'],
                'Open' => ['Posted', 'Cancelled'],
                'Posted' => [],
                'Cancelled' => [],
            ],
            'field' => 'status',
        ],
        'permissions' => [
            'rules' => [
                'can_edit_row' => [[\Plugins\ProductionEntries\ProductionEntryPolicies::class, 'canEdit']],
            ],
        ],
        'hooks' => [
            'before_create' => [[\Plugins\ProductionEntries\ProductionEntryHooks::class, 'beforeCreate']],
            'after_create' => [[\Plugins\ProductionEntries\ProductionEntryHooks::class, 'afterCreate']],
            'before_update' => [[\Plugins\ProductionEntries\ProductionEntryHooks::class, 'beforeUpdate']],
            'after_update' => [[\Plugins\ProductionEntries\ProductionEntryHooks::class, 'afterUpdate']],
        ],
    ]);
}
