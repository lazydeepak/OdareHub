<?php
declare(strict_types=1);

namespace Plugins\InjectionMolding\Services;

use App\Core\AuditLogService;
use App\Core\AclPolicy;
use App\Core\DB;
use Apps\Platform\Services\OrganizationMembershipContext;
use Plugins\MaterialManagement\Services\MaterialMappingReadService;
use Plugins\Products\Services\ProductMoldMutationAdmission;
use Plugins\Products\Services\ProductMoldOwnership;
use Plugins\InjectionMolding\Services\MoldRevisionReadService;

require_once __DIR__ . '/MoldRevisionMutationException.php';
require_once __DIR__ . '/MoldRevisionReadService.php';
require_once APP_ROOT . '/apps/Platform/Services/OrganizationMembershipContext.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/Products/Services/ProductMoldOwnership.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/Products/Services/ProductMoldMutationAdmission.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/MaterialManagement/Services/MaterialMappingReadService.php';
require_once APP_ROOT . '/app/Core/AclPolicy.php';

/**
 * InjectionMolding-owned revision lifecycle mutation seam.
 *
 * Release, supersession, and archival are bounded to the approved four-state
 * lifecycle. Hard deletion and production references remain outside this
 * service. Every mutation is gated by the existing Products ownership
 * activation boundary.
 */
final class MoldRevisionMutationService
{
    /** @var array<int,string> */
    private const EDITABLE_FIELDS = [
        'cavity_count',
        'effective_cavity_count',
        'is_family_mold',
        'tool_weight_kg',
        'mold_width_mm',
        'mold_height_mm',
        'mold_thickness_mm',
        'min_clamp_ton_required',
        'min_shot_g_required',
        'runner_type',
        'cycle_time_sec',
        'setup_duration_sec',
        'mold_changeover_duration_sec',
        'expected_process_loss_pct',
        'part_weight_g',
        'runner_sprue_weight_g',
        'material_mapping_id',
        'material_loss_mode',
        'material_rejection_pct',
        'material_regrind_ratio_pct',
        'preferred_machine_group',
        'preferred_machine_type',
        'spec_notes',
        'effective_from',
        'effective_to',
    ];

    public static function isRuntimeMutationEnabled(): bool
    {
        return ProductMoldMutationAdmission::isRuntimeActivationEnabled();
    }

    /**
     * @param array<string,mixed> $input
     * @return array{revision_id:int,mold_id:int,revision_no:int,status:string}
     */
    public static function createDraft(
        int $moldId,
        array $input,
        OrganizationMembershipContext $context,
        ?array $actor
    ): array {
        self::assertActivation();
        $fields = self::normalizeEditableFields($input);
        $conn = null;
        $transactionOpen = false;
        $revisionId = 0;
        $nextNo = 0;

        try {
            $conn = DB::conn();
            AuditLogService::ensureSchema();
            self::begin($conn, $transactionOpen);
            $mold = self::lockMold($moldId, $context);
            self::assertCanEdit($mold, $actor);
            self::assertMaterialMapping($mold, $fields, $context);

            $nextNo = self::nextRevisionNumber($moldId);
            DB::query(
                'INSERT INTO ipm_mold_revisions
                 (mold_id, organization_id, revision_no, status, cavity_count,
                   effective_cavity_count, is_family_mold, tool_weight_kg, mold_width_mm, mold_height_mm,
                  mold_thickness_mm, min_clamp_ton_required, min_shot_g_required,
                   runner_type, cycle_time_sec, setup_duration_sec,
                   mold_changeover_duration_sec, expected_process_loss_pct,
                   part_weight_g, runner_sprue_weight_g, material_mapping_id,
                   material_loss_mode, material_rejection_pct, material_regrind_ratio_pct,
                   preferred_machine_group,
                   preferred_machine_type, spec_notes, effective_from, effective_to,
                   created_by_user_id)
                  VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
                [
                    $moldId,
                    $context->organizationId(),
                    $nextNo,
                    'draft',
                    $fields['cavity_count'],
                    $fields['effective_cavity_count'],
                    $fields['is_family_mold'],
                    $fields['tool_weight_kg'],
                    $fields['mold_width_mm'],
                    $fields['mold_height_mm'],
                    $fields['mold_thickness_mm'],
                    $fields['min_clamp_ton_required'],
                    $fields['min_shot_g_required'],
                    $fields['runner_type'],
                    $fields['cycle_time_sec'],
                    $fields['setup_duration_sec'],
                    $fields['mold_changeover_duration_sec'],
                    $fields['expected_process_loss_pct'],
                    $fields['part_weight_g'],
                    $fields['runner_sprue_weight_g'],
                    $fields['material_mapping_id'],
                    $fields['material_loss_mode'],
                    $fields['material_rejection_pct'],
                    $fields['material_regrind_ratio_pct'],
                    $fields['preferred_machine_group'],
                    $fields['preferred_machine_type'],
                    $fields['spec_notes'],
                    $fields['effective_from'],
                    $fields['effective_to'],
                    $context->userId(),
                ]
            );
            $revisionId = (int)DB::conn()->insert_id;
            self::assertAffectedRows(1, 'Revision insert did not affect exactly one row.');
            if ($revisionId <= 0) {
                throw new MoldRevisionMutationException('Revision identity was not returned.');
            }
            $verified = MoldRevisionReadService::findByRevisionId($revisionId, $moldId, $context);
            if (!is_array($verified) || (int)($verified['revision_no'] ?? 0) !== $nextNo
                || (string)($verified['status'] ?? '') !== 'draft') {
                throw new MoldRevisionMutationException('Created revision could not be verified.');
            }
            self::audit(
                $revisionId,
                AuditLogService::ACTION_CREATED,
                $actor,
                null,
                $fields + ['status' => 'draft', 'revision_no' => $nextNo]
            );
            self::commit($conn, $transactionOpen);
        } catch (\Throwable $e) {
            self::rollback($conn, $transactionOpen);
            if ($e instanceof MoldRevisionMutationException) {
                throw $e;
            }
            throw new MoldRevisionMutationException('Draft revision creation failed.', 0, $e);
        }

        return [
            'revision_id' => $revisionId,
            'mold_id' => $moldId,
            'revision_no' => $nextNo,
            'status' => 'draft',
        ];
    }

    /**
     * @param array<string,mixed> $input
     * @return array{revision_id:int,mold_id:int,revision_no:int,status:string,no_change:bool}
     */
    public static function updateDraft(
        int $revisionId,
        int $moldId,
        array $input,
        OrganizationMembershipContext $context,
        ?array $actor
    ): array {
        self::assertActivation();
        $fields = self::normalizeEditableFields($input);
        $conn = null;
        $transactionOpen = false;
        $before = null;

        try {
            $conn = DB::conn();
            AuditLogService::ensureSchema();
            self::begin($conn, $transactionOpen);
            $mold = self::lockMold($moldId, $context);
            self::assertCanEdit($mold, $actor);
            self::assertMaterialMapping($mold, $fields, $context);
            $before = self::lockDraft($revisionId, $moldId, $context);
            if ((string)$before['status'] !== 'draft') {
                throw new MoldRevisionMutationException('Only draft revisions can be edited.');
            }

            $changed = self::changedEditableFields($before, $fields);
            if ($changed) {
                DB::query(
                    'UPDATE ipm_mold_revisions
                     SET cavity_count=?, effective_cavity_count=?, is_family_mold=?, tool_weight_kg=?,
                         mold_width_mm=?, mold_height_mm=?, mold_thickness_mm=?,
                         min_clamp_ton_required=?, min_shot_g_required=?,
                         runner_type=?, cycle_time_sec=?, setup_duration_sec=?,
                         mold_changeover_duration_sec=?, expected_process_loss_pct=?,
                         part_weight_g=?, runner_sprue_weight_g=?,
                         material_mapping_id=?, material_loss_mode=?,
                         material_rejection_pct=?, material_regrind_ratio_pct=?,
                         preferred_machine_group=?, preferred_machine_type=?, spec_notes=?, effective_from=?,
                         effective_to=?, updated_at=CURRENT_TIMESTAMP
                     WHERE revision_id=? AND mold_id=? AND organization_id=?
                       AND status=? LIMIT 1',
                    [
                        $fields['cavity_count'],
                        $fields['effective_cavity_count'],
                        $fields['is_family_mold'],
                        $fields['tool_weight_kg'],
                        $fields['mold_width_mm'],
                        $fields['mold_height_mm'],
                        $fields['mold_thickness_mm'],
                        $fields['min_clamp_ton_required'],
                        $fields['min_shot_g_required'],
                        $fields['runner_type'],
                        $fields['cycle_time_sec'],
                        $fields['setup_duration_sec'],
                        $fields['mold_changeover_duration_sec'],
                        $fields['expected_process_loss_pct'],
                        $fields['part_weight_g'],
                        $fields['runner_sprue_weight_g'],
                        $fields['material_mapping_id'],
                        $fields['material_loss_mode'],
                        $fields['material_rejection_pct'],
                        $fields['material_regrind_ratio_pct'],
                        $fields['preferred_machine_group'],
                        $fields['preferred_machine_type'],
                        $fields['spec_notes'],
                        $fields['effective_from'],
                        $fields['effective_to'],
                        $revisionId,
                        $moldId,
                        $context->organizationId(),
                        'draft',
                    ]
                );
                self::assertAffectedRows(1, 'Draft revision update did not affect exactly one row.');
            }
            $verified = MoldRevisionReadService::findByRevisionId($revisionId, $moldId, $context);
            if (!is_array($verified) || (int)($verified['revision_no'] ?? 0) !== (int)$before['revision_no']
                || (string)($verified['status'] ?? '') !== 'draft') {
                throw new MoldRevisionMutationException('Updated revision could not be verified.');
            }
            self::audit(
                $revisionId,
                AuditLogService::ACTION_UPDATED,
                $actor,
                $before,
                $fields + ['status' => 'draft']
            );
            self::commit($conn, $transactionOpen);
        } catch (\Throwable $e) {
            self::rollback($conn, $transactionOpen);
            if ($e instanceof MoldRevisionMutationException) {
                throw $e;
            }
            throw new MoldRevisionMutationException('Draft revision update failed.', 0, $e);
        }

        return [
            'revision_id' => $revisionId,
            'mold_id' => $moldId,
            'revision_no' => (int)$before['revision_no'],
            'status' => 'draft',
            'no_change' => !$changed,
        ];
    }

    /**
     * Atomically release one draft and supersede the existing current release.
     *
     * @return array{revision_id:int,mold_id:int,revision_no:int,status:string,superseded_revision_id:int|null}
     */
    public static function releaseDraft(
        int $revisionId,
        int $moldId,
        OrganizationMembershipContext $context,
        ?array $actor
    ): array {
        self::assertActivation();
        $conn = null;
        $transactionOpen = false;
        $supersededId = null;
        $selected = null;

        try {
            $conn = DB::conn();
            AuditLogService::ensureSchema();
            self::begin($conn, $transactionOpen);
            $mold = self::lockMold($moldId, $context);
            self::assertCanRelease($mold, $actor);
            $rows = self::lockAllRevisions($moldId, $context);
            $selected = self::findLockedRevision($rows, $revisionId);
            if (!$selected || (string)$selected['status'] !== 'draft') {
                throw new MoldRevisionMutationException('Only draft revisions can be released.');
            }
            self::validateReleaseSnapshot($selected);
            self::assertMaterialMapping($mold, $selected, $context);

            $current = array_values(array_filter(
                $rows,
                static fn (array $row): bool => (string)$row['status'] === 'released'
            ));
            if (count($current) > 1) {
                throw new MoldRevisionMutationException('Mold revision lifecycle is inconsistent.');
            }
            if ($current !== []) {
                $superseded = $current[0];
                $supersededId = (int)$superseded['revision_id'];
                self::transition(
                    $supersededId,
                    $moldId,
                    $context,
                    'released',
                    'superseded',
                    null
                );
                self::audit(
                    $supersededId,
                    'superseded',
                    $actor,
                    $superseded,
                    $superseded + ['status' => 'superseded']
                );
            }

            DB::query(
                'UPDATE ipm_mold_revisions
                 SET status=?, released_at=CURRENT_TIMESTAMP, released_by_user_id=?,
                     updated_at=CURRENT_TIMESTAMP
                 WHERE revision_id=? AND mold_id=? AND organization_id=? AND status=?
                 LIMIT 1',
                [
                    'released',
                    $context->userId(),
                    $revisionId,
                    $moldId,
                    $context->organizationId(),
                    'draft',
                ]
            );
            self::assertAffectedRows(1, 'Draft release did not affect exactly one row.');

            $verified = self::findLockedRevision(
                self::lockAllRevisions($moldId, $context),
                $revisionId
            );
            $released = array_values(array_filter(
                self::lockAllRevisions($moldId, $context),
                static fn (array $row): bool => (string)$row['status'] === 'released'
            ));
            if (!$verified || (string)$verified['status'] !== 'released'
                || (int)($verified['released_by_user_id'] ?? 0) !== $context->userId()
                || count($released) !== 1
                || (int)$released[0]['revision_id'] !== $revisionId) {
                throw new MoldRevisionMutationException('Released revision could not be verified.');
            }
            self::audit(
                $revisionId,
                'released',
                $actor,
                $selected,
                $verified
            );
            self::commit($conn, $transactionOpen);
        } catch (\Throwable $e) {
            self::rollback($conn, $transactionOpen);
            if ($e instanceof MoldRevisionMutationException) {
                throw $e;
            }
            throw new MoldRevisionMutationException('Revision release failed.', 0, $e);
        }

        return [
            'revision_id' => $revisionId,
            'mold_id' => $moldId,
            'revision_no' => (int)$selected['revision_no'],
            'status' => 'released',
            'superseded_revision_id' => $supersededId,
        ];
    }

    /**
     * Archive an abandoned draft or a superseded revision.
     *
     * @return array{revision_id:int,mold_id:int,revision_no:int,status:string}
     */
    public static function archiveRevision(
        int $revisionId,
        int $moldId,
        OrganizationMembershipContext $context,
        ?array $actor
    ): array {
        self::assertActivation();
        $conn = null;
        $transactionOpen = false;

        try {
            $conn = DB::conn();
            AuditLogService::ensureSchema();
            self::begin($conn, $transactionOpen);
            $mold = self::lockMold($moldId, $context);
            self::assertCanRelease($mold, $actor);
            $row = self::lockRevision($revisionId, $moldId, $context);
            $status = (string)$row['status'];
            if (!in_array($status, ['draft', 'superseded'], true)) {
                throw new MoldRevisionMutationException('Only abandoned drafts or superseded revisions can be archived.');
            }
            self::transition($revisionId, $moldId, $context, $status, 'archived', null);
            $verified = self::lockRevision($revisionId, $moldId, $context);
            if ((string)($verified['status'] ?? '') !== 'archived'
                || (int)($verified['revision_no'] ?? 0) !== (int)$row['revision_no']) {
                throw new MoldRevisionMutationException('Archived revision could not be verified.');
            }
            self::audit(
                $revisionId,
                'archived',
                $actor,
                $row,
                $verified
            );
            self::commit($conn, $transactionOpen);
        } catch (\Throwable $e) {
            self::rollback($conn, $transactionOpen);
            if ($e instanceof MoldRevisionMutationException) {
                throw $e;
            }
            throw new MoldRevisionMutationException('Revision archival failed.', 0, $e);
        }

        return [
            'revision_id' => $revisionId,
            'mold_id' => $moldId,
            'revision_no' => (int)$row['revision_no'],
            'status' => 'archived',
        ];
    }

    /**
     * @param array<string,mixed> $input
     * @return array<string,mixed>
     */
    public static function normalizeEditableFields(array $input): array
    {
        foreach ([
            'revision_id', 'revision_no', 'mold_id', 'organization_id', 'status',
            'created_by_user_id', 'released_by_user_id', 'released_at',
        ] as $identityField) {
            if (array_key_exists($identityField, $input)) {
                throw new MoldRevisionMutationException('Revision identity and lifecycle fields are not editable.');
            }
        }

        $unknown = array_diff(array_keys($input), self::EDITABLE_FIELDS);
        if ($unknown !== []) {
            throw new MoldRevisionMutationException('Unsupported revision field.');
        }

        $fields = [
            'cavity_count' => self::nullableInteger($input['cavity_count'] ?? null, 'cavity_count', 1, 100000),
            'effective_cavity_count' => self::nullableInteger($input['effective_cavity_count'] ?? null, 'effective_cavity_count', 1, 100000),
            'is_family_mold' => self::nullableBoolean($input['is_family_mold'] ?? null, 'is_family_mold'),
            'tool_weight_kg' => self::nullableDecimal($input['tool_weight_kg'] ?? null, 'tool_weight_kg', 0),
            'mold_width_mm' => self::nullableDecimal($input['mold_width_mm'] ?? null, 'mold_width_mm', 0),
            'mold_height_mm' => self::nullableDecimal($input['mold_height_mm'] ?? null, 'mold_height_mm', 0),
            'mold_thickness_mm' => self::nullableDecimal($input['mold_thickness_mm'] ?? null, 'mold_thickness_mm', 0),
            'min_clamp_ton_required' => self::nullableDecimal($input['min_clamp_ton_required'] ?? null, 'min_clamp_ton_required', 0),
            'min_shot_g_required' => self::nullableDecimal($input['min_shot_g_required'] ?? null, 'min_shot_g_required', 0),
            'runner_type' => self::nullableString($input['runner_type'] ?? null, 'runner_type', 80),
            'cycle_time_sec' => self::nullableDecimal($input['cycle_time_sec'] ?? null, 'cycle_time_sec', 0),
            'setup_duration_sec' => self::nullableDecimal($input['setup_duration_sec'] ?? null, 'setup_duration_sec', 0),
            'mold_changeover_duration_sec' => self::nullableDecimal($input['mold_changeover_duration_sec'] ?? null, 'mold_changeover_duration_sec', 0),
            'expected_process_loss_pct' => self::nullableDecimal($input['expected_process_loss_pct'] ?? null, 'expected_process_loss_pct', 0, 4),
            'part_weight_g' => self::nullableDecimal($input['part_weight_g'] ?? null, 'part_weight_g', 0, 4),
            'runner_sprue_weight_g' => self::nullableDecimal($input['runner_sprue_weight_g'] ?? null, 'runner_sprue_weight_g', 0, 4),
            'material_mapping_id' => self::nullableInteger($input['material_mapping_id'] ?? null, 'material_mapping_id', 1, 2147483647),
            'material_loss_mode' => self::nullableEnum($input['material_loss_mode'] ?? null, 'material_loss_mode', ['combined', 'decomposed']),
            'material_rejection_pct' => self::nullableDecimal($input['material_rejection_pct'] ?? null, 'material_rejection_pct', 0, 4),
            'material_regrind_ratio_pct' => self::nullableDecimal($input['material_regrind_ratio_pct'] ?? null, 'material_regrind_ratio_pct', 0, 4),
            'preferred_machine_group' => self::nullableString($input['preferred_machine_group'] ?? null, 'preferred_machine_group', 50),
            'preferred_machine_type' => self::nullableString($input['preferred_machine_type'] ?? null, 'preferred_machine_type', 80),
            'spec_notes' => self::nullableString($input['spec_notes'] ?? null, 'spec_notes', 65535),
            'effective_from' => self::nullableDate($input['effective_from'] ?? null, 'effective_from'),
            'effective_to' => self::nullableDate($input['effective_to'] ?? null, 'effective_to'),
        ];

        if ($fields['effective_from'] !== null && $fields['effective_to'] !== null
            && $fields['effective_from'] > $fields['effective_to']) {
            throw new MoldRevisionMutationException('Effective dates are invalid.');
        }
        if ($fields['effective_cavity_count'] !== null && $fields['cavity_count'] !== null
            && $fields['effective_cavity_count'] > $fields['cavity_count']) {
            throw new MoldRevisionMutationException('Effective cavity count cannot exceed cavity count.');
        }
        if ($fields['expected_process_loss_pct'] !== null
            && (float)$fields['expected_process_loss_pct'] > 100.0) {
            throw new MoldRevisionMutationException('Expected process loss is invalid.');
        }
        if ($fields['part_weight_g'] !== null && (float)$fields['part_weight_g'] <= 0.0) {
            throw new MoldRevisionMutationException('Part weight is invalid.');
        }
        if ($fields['material_mapping_id'] === null) {
            if ($fields['material_loss_mode'] !== null
                || $fields['material_rejection_pct'] !== null
                || $fields['material_regrind_ratio_pct'] !== null) {
                throw new MoldRevisionMutationException('Material configuration requires a mapping.');
            }
        } elseif ($fields['material_loss_mode'] === null) {
            throw new MoldRevisionMutationException('Material loss mode is required.');
        }
        if ($fields['material_loss_mode'] === 'combined' && $fields['material_rejection_pct'] !== null) {
            throw new MoldRevisionMutationException('Material rejection requires decomposed loss mode.');
        }
        foreach (['material_rejection_pct', 'material_regrind_ratio_pct'] as $percentageField) {
            if ($fields[$percentageField] !== null && (float)$fields[$percentageField] > 100.0) {
                throw new MoldRevisionMutationException("Invalid {$percentageField}.");
            }
        }
        return $fields;
    }

    /** @param array<string,mixed> $mold */
    private static function assertMaterialMapping(
        array $mold,
        array $fields,
        OrganizationMembershipContext $context
    ): void {
        $mappingId = (int)($fields['material_mapping_id'] ?? 0);
        if ($mappingId <= 0) {
            return;
        }
        $mapping = MaterialMappingReadService::find(
            $mappingId,
            (int)($mold['product_id'] ?? 0),
            $context->organizationId(),
            trim((string)($fields['effective_from'] ?? '')) ?: null
        );
        if (!is_array($mapping) || ($mapping['eligible'] ?? false) !== true) {
            throw new MoldRevisionMutationException('Material mapping is unavailable for this Product and organization.');
        }
    }

    /**
     * @return array<string,mixed>
     */
    private static function lockMold(int $moldId, OrganizationMembershipContext $context): array
    {
        if ($moldId <= 0 || $context->organizationId() <= 0 || $context->userId() <= 0) {
            throw new MoldRevisionMutationException('Mold ownership context is unavailable.');
        }
        $mold = DB::fetchOne(
            'SELECT id, product_id, organization_id
             FROM part_molds
             WHERE id=? LIMIT 1 FOR UPDATE',
            [$moldId]
        );
        if (!is_array($mold)) {
            throw new MoldRevisionMutationException('Mold ownership context is unavailable.');
        }
        $admission = ProductMoldOwnership::admit($mold, $context);
        if (($admission['allowed'] ?? false) !== true) {
            throw new MoldRevisionMutationException('Mold ownership context is unavailable.');
        }
        return $mold;
    }

    /** @return array<string,mixed> */
    private static function lockDraft(
        int $revisionId,
        int $moldId,
        OrganizationMembershipContext $context
    ): array {
        if ($revisionId <= 0) {
            throw new MoldRevisionMutationException('Invalid revision identity.');
        }
        $row = DB::fetchOne(
            'SELECT revision_id, mold_id, organization_id, revision_no, status,
                     cavity_count, effective_cavity_count, is_family_mold, tool_weight_kg, mold_width_mm,
                    mold_height_mm, mold_thickness_mm, min_clamp_ton_required,
                     min_shot_g_required, runner_type, cycle_time_sec,
                     setup_duration_sec, mold_changeover_duration_sec,
                     expected_process_loss_pct, part_weight_g, runner_sprue_weight_g, material_mapping_id, material_loss_mode, material_rejection_pct, material_regrind_ratio_pct,
                    preferred_machine_group, preferred_machine_type, spec_notes,
                    effective_from, effective_to
             FROM ipm_mold_revisions
             WHERE revision_id=? AND mold_id=? AND organization_id=?
             LIMIT 1 FOR UPDATE',
            [$revisionId, $moldId, $context->organizationId()]
        );
        if (!is_array($row)) {
            throw new MoldRevisionMutationException('Mold revision is unavailable.');
        }
        return $row;
    }

    /** @return array<int,array<string,mixed>> */
    private static function lockAllRevisions(
        int $moldId,
        OrganizationMembershipContext $context
    ): array {
        return DB::fetchAll(
            'SELECT revision_id, mold_id, organization_id, revision_no, status,
                     cavity_count, effective_cavity_count, is_family_mold, tool_weight_kg, mold_width_mm,
                    mold_height_mm, mold_thickness_mm, min_clamp_ton_required,
                     min_shot_g_required, runner_type, cycle_time_sec,
                     setup_duration_sec, mold_changeover_duration_sec,
                     expected_process_loss_pct, part_weight_g, runner_sprue_weight_g, material_mapping_id, material_loss_mode, material_rejection_pct, material_regrind_ratio_pct,
                    preferred_machine_group, preferred_machine_type, spec_notes,
                    effective_from, effective_to, released_at, released_by_user_id,
                    created_by_user_id
             FROM ipm_mold_revisions
             WHERE mold_id=? AND organization_id=?
             ORDER BY revision_no ASC, revision_id ASC
             FOR UPDATE',
            [$moldId, $context->organizationId()]
        );
    }

    /** @param array<int,array<string,mixed>> $rows @return array<string,mixed>|null */
    private static function findLockedRevision(array $rows, int $revisionId): ?array
    {
        foreach ($rows as $row) {
            if ((int)($row['revision_id'] ?? 0) === $revisionId) {
                return $row;
            }
        }
        return null;
    }

    /** @return array<string,mixed> */
    private static function lockRevision(
        int $revisionId,
        int $moldId,
        OrganizationMembershipContext $context
    ): array {
        $row = DB::fetchOne(
            'SELECT revision_id, mold_id, organization_id, revision_no, status,
                     cavity_count, effective_cavity_count, is_family_mold, tool_weight_kg, mold_width_mm,
                    mold_height_mm, mold_thickness_mm, min_clamp_ton_required,
                     min_shot_g_required, runner_type, cycle_time_sec,
                     setup_duration_sec, mold_changeover_duration_sec,
                     expected_process_loss_pct, part_weight_g, runner_sprue_weight_g, material_mapping_id, material_loss_mode, material_rejection_pct, material_regrind_ratio_pct,
                    preferred_machine_group, preferred_machine_type, spec_notes,
                    effective_from, effective_to, released_at,
                    released_by_user_id, created_by_user_id
             FROM ipm_mold_revisions
             WHERE revision_id=? AND mold_id=? AND organization_id=?
             LIMIT 1 FOR UPDATE',
            [$revisionId, $moldId, $context->organizationId()]
        );
        if (!is_array($row)) {
            throw new MoldRevisionMutationException('Mold revision is unavailable.');
        }
        return $row;
    }

    /** @param array<string,mixed> $row */
    private static function validateReleaseSnapshot(array $row): void
    {
        if ((int)($row['revision_no'] ?? 0) <= 0) {
            throw new MoldRevisionMutationException('Mold revision is inconsistent.');
        }
        self::normalizeEditableFields(array_intersect_key(
            $row,
            array_flip(self::EDITABLE_FIELDS)
        ));
    }

    private static function transition(
        int $revisionId,
        int $moldId,
        OrganizationMembershipContext $context,
        string $from,
        string $to,
        ?int $releasedBy
    ): void {
        $set = 'status=?, updated_at=CURRENT_TIMESTAMP';
        $params = [$to];
        if ($to === 'released') {
            $set .= ', released_at=CURRENT_TIMESTAMP, released_by_user_id=?';
            $params[] = $releasedBy ?? $context->userId();
        }
        $params = array_merge($params, [
            $revisionId,
            $moldId,
            $context->organizationId(),
            $from,
        ]);
        DB::query(
            'UPDATE ipm_mold_revisions SET ' . $set . '
             WHERE revision_id=? AND mold_id=? AND organization_id=? AND status=?
             LIMIT 1',
            $params
        );
        self::assertAffectedRows(1, 'Revision lifecycle transition did not affect exactly one row.');
    }

    /** @param array<string,mixed> $mold */
    private static function assertCanRelease(array $mold, ?array $actor): void
    {
        self::assertCanEdit($mold, $actor);
        $authorityRole = strtolower(trim((string)($actor['authority_role'] ?? '')));
        $role = strtolower(trim((string)($actor['role'] ?? '')));
        if (in_array($authorityRole, ['app_user', 'tv_display'], true)
            || in_array($role, ['production', 'user', 'operator', 'worker'], true)) {
            throw new MoldRevisionMutationException('Revision release is not authorized.');
        }
    }

    private static function nextRevisionNumber(int $moldId): int
    {
        $row = DB::fetchOne(
            'SELECT COALESCE(MAX(revision_no), 0) AS max_revision_no
             FROM ipm_mold_revisions WHERE mold_id=?',
            [$moldId]
        );
        $max = is_array($row) ? (int)($row['max_revision_no'] ?? 0) : 0;
        if ($max < 0 || $max >= 2147483647) {
            throw new MoldRevisionMutationException('Revision number capacity is exhausted.');
        }
        return $max + 1;
    }

    /** @param array<string,mixed> $mold */
    private static function assertCanEdit(array $mold, ?array $actor): void
    {
        if (!is_array($actor)
            || !AclPolicy::can('manufacturing.manage', $actor)
            || !ProductMoldMutationAdmission::canEditMold($actor, (int)($mold['product_id'] ?? 0))
        ) {
            throw new MoldRevisionMutationException('Revision editing is not authorized.');
        }
    }

    private static function assertActivation(): void
    {
        if (!self::isRuntimeMutationEnabled()) {
            throw new MoldRevisionMutationException('Revision mutation is unavailable.');
        }
    }

    private static function begin(\mysqli $conn, bool &$open): void
    {
        if (!$conn->begin_transaction()) {
            throw new MoldRevisionMutationException('Revision transaction could not start.');
        }
        $open = true;
    }

    private static function commit(\mysqli $conn, bool &$open): void
    {
        if (!$conn->commit()) {
            throw new MoldRevisionMutationException('Revision transaction could not commit.');
        }
        $open = false;
    }

    private static function rollback(?\mysqli $conn, bool &$open): void
    {
        if (!$open || !$conn instanceof \mysqli) {
            return;
        }
        try {
            $conn->rollback();
        } catch (\Throwable) {
            // Preserve the original mutation failure.
        }
        $open = false;
    }

    private static function assertAffectedRows(int $expected, string $message): void
    {
        $row = DB::fetchOne('SELECT ROW_COUNT() AS affected_rows');
        if (!is_array($row) || (int)($row['affected_rows'] ?? 0) !== $expected) {
            throw new MoldRevisionMutationException($message);
        }
    }

    /** @param array<string,mixed> $before @param array<string,mixed> $after */
    private static function changedEditableFields(array $before, array $after): bool
    {
        foreach (self::EDITABLE_FIELDS as $field) {
            if ((string)($before[$field] ?? '') !== (string)($after[$field] ?? '')) {
                return true;
            }
        }
        return false;
    }

    /** @param array<string,mixed>|null $before @param array<string,mixed> $after */
    private static function audit(
        int $revisionId,
        string $action,
        ?array $actor,
        ?array $before,
        array $after
    ): void {
        $result = AuditLogService::logEvent(
                'ipm_mold_revision',
                $revisionId,
                AuditLogService::EVENT_LIFECYCLE,
                $action,
                $actor,
                [
                    'app' => 'manufacturing',
                    'module' => 'injection_molding',
                    'old_state' => (string)($before['status'] ?? ''),
                    'new_state' => (string)($after['status'] ?? 'draft'),
                    'note' => match ($action) {
                        AuditLogService::ACTION_CREATED => 'Mold revision draft created.',
                        AuditLogService::ACTION_UPDATED => 'Mold revision draft updated.',
                        'released' => 'Mold revision released.',
                        'superseded' => 'Mold revision superseded.',
                        'archived' => 'Mold revision archived.',
                        default => 'Mold revision lifecycle changed.',
                    },
                    'diff' => AuditLogService::diffImportantFields(
                        $before ?? [],
                        $after,
                        self::EDITABLE_FIELDS
                    ),
                ]
            );
        if (($result['ok'] ?? false) !== true || (int)($result['id'] ?? 0) <= 0) {
            throw new MoldRevisionMutationException('Revision audit could not be recorded.');
        }
    }

    private static function nullableInteger(mixed $value, string $field, int $min, int $max): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }
        if (is_int($value)) {
            $number = $value;
        } elseif (is_string($value) && preg_match('/^[0-9]+$/', $value) === 1) {
            $number = filter_var($value, FILTER_VALIDATE_INT);
            if ($number === false) {
                throw new MoldRevisionMutationException("Invalid {$field}.");
            }
        } else {
            throw new MoldRevisionMutationException("Invalid {$field}.");
        }
        if ($number < $min || $number > $max) {
            throw new MoldRevisionMutationException("Invalid {$field}.");
        }
        return (int)$number;
    }

    private static function nullableBoolean(mixed $value, string $field): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }
        if ($value === '0' || $value === 0) {
            return 0;
        }
        if ($value === '1' || $value === 1) {
            return 1;
        }
        throw new MoldRevisionMutationException("Invalid {$field}.");
    }

    private static function nullableEnum(mixed $value, string $field, array $allowed): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }
        if (!is_string($value)) {
            throw new MoldRevisionMutationException("Invalid {$field}.");
        }
        $value = strtolower(trim($value));
        if (!in_array($value, $allowed, true)) {
            throw new MoldRevisionMutationException("Invalid {$field}.");
        }
        return $value;
    }

    private static function nullableDecimal(mixed $value, string $field, float $minimum, int $scale = 2): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }
        if (!is_string($value) && !is_int($value) && !is_float($value)) {
            throw new MoldRevisionMutationException("Invalid {$field}.");
        }
        $raw = trim((string)$value);
        if (preg_match('/^(?:0|[1-9][0-9]*)(?:\.[0-9]{1,' . $scale . '})?$/', $raw) !== 1
            || (float)$raw < $minimum
            || strlen((string)strtok($raw, '.')) > 10) {
            throw new MoldRevisionMutationException("Invalid {$field}.");
        }
        return $raw;
    }

    private static function nullableString(mixed $value, string $field, int $max): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }
        if (!is_string($value)) {
            throw new MoldRevisionMutationException("Invalid {$field}.");
        }
        $value = trim($value);
        if ($value === '' || strlen($value) > $max) {
            throw new MoldRevisionMutationException("Invalid {$field}.");
        }
        return $value;
    }

    private static function nullableDate(mixed $value, string $field): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }
        if (!is_string($value)
            || preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) !== 1
            || !\DateTimeImmutable::createFromFormat('!Y-m-d', $value)
            || \DateTimeImmutable::createFromFormat('!Y-m-d', $value)->format('Y-m-d') !== $value) {
            throw new MoldRevisionMutationException("Invalid {$field}.");
        }
        return $value;
    }
}
