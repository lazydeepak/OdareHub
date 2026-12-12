<?php
declare(strict_types=1);

namespace Plugins\InjectionMolding\Services;

use Apps\Platform\Services\OrganizationMembershipContext;

$compatibilityRoot = defined('APP_ROOT') ? constant('APP_ROOT') : dirname(__DIR__, 5);
require_once $compatibilityRoot . '/apps/Platform/Services/OrganizationMembershipContext.php';
require_once __DIR__ . '/MoldRevisionReadService.php';
require_once __DIR__ . '/MoldMachineCompatibilityAssessmentService.php';

/**
 * InjectionMolding-owned compatibility evidence boundary (IPM-044A).
 *
 * Reads the exact organization-scoped released revision through the existing
 * MoldRevisionReadService, then invokes the pure explicit-snapshot assessment
 * only when a caller supplies an already-admitted machine snapshot.
 *
 * It never reads Machines or PartMachineMap itself, never treats Product-Machine
 * eligibility as engineering evidence, and never certifies safety.
 */
final class MoldMachineCompatibilityEvidenceService
{
    public const CONTRACT = 'ipm-044a-compatibility-v1';

    /**
     * @param array<string,mixed>|null $machineSnapshot Organization-admitted machine row
     * @return array<string,mixed>
     */
    public static function assess(
        int $revisionId,
        int $moldId,
        ?OrganizationMembershipContext $context,
        ?array $machineSnapshot
    ): array {
        if ($revisionId <= 0 || $moldId <= 0 || !self::usableContext($context)) {
            return self::unavailable('revision_evidence_unavailable');
        }

        try {
            $revision = MoldRevisionReadService::findByRevisionId($revisionId, $moldId, $context);
        } catch (\Throwable) {
            return self::unavailable('revision_evidence_unavailable');
        }

        if (!is_array($revision)) {
            return self::unavailable('revision_evidence_unavailable');
        }

        if ($machineSnapshot === null) {
            return [
                'state' => 'compatibility_unresolved',
                'reason' => 'machine_engineering_snapshot_not_supplied',
                'machine_snapshot_state' => 'not_supplied',
                'safety_certified' => false,
                'contract' => self::CONTRACT,
                'reasons' => [],
                'check_count' => 0,
                'revision_status' => self::revisionStatus($revision),
                'setup_duration_sec' => self::duration($revision['setup_duration_sec'] ?? null),
                'mold_changeover_duration_sec' => self::duration($revision['mold_changeover_duration_sec'] ?? null),
            ];
        }

        $assessment = MoldMachineCompatibilityAssessmentService::assess($revision, $machineSnapshot);
        $status = (string)($assessment['status'] ?? 'unresolved');
        $state = match ($status) {
            'confirmed_incompatible' => 'confirmed_incompatible',
            'confirmed_compatible' => 'engineering_evidence_only',
            default => 'compatibility_unresolved',
        };

        return [
            'state' => $state,
            'reason' => $state === 'confirmed_incompatible'
                ? 'represented_engineering_contradiction'
                : ($state === 'engineering_evidence_only'
                    ? 'represented_engineering_checks_passed'
                    : 'unrepresented_engineering_checks_remain'),
            'machine_snapshot_state' => 'supplied',
            'safety_certified' => false,
            'contract' => self::CONTRACT,
            'reasons' => array_slice(array_values(array_map('strval', (array)($assessment['reasons'] ?? []))), 0, 8),
            'check_count' => count((array)($assessment['checks'] ?? [])),
            'revision_status' => self::revisionStatus($revision),
            'setup_duration_sec' => self::duration($revision['setup_duration_sec'] ?? null),
            'mold_changeover_duration_sec' => self::duration($revision['mold_changeover_duration_sec'] ?? null),
        ];
    }

    private static function usableContext(?OrganizationMembershipContext $context): bool
    {
        return $context instanceof OrganizationMembershipContext
            && $context->userId() > 0
            && $context->organizationId() > 0
            && trim($context->evidenceFingerprint()) !== '';
    }

    private static function revisionStatus(array $revision): ?string
    {
        $status = strtolower(trim((string)($revision['status'] ?? '')));
        return $status === '' ? null : $status;
    }

    /**
     * Descriptive engineering duration in seconds; never a schedule.
     */
    private static function duration(mixed $value): ?string
    {
        $text = is_string($value) ? trim($value) : (is_int($value) || is_float($value) ? (string)$value : '');
        if ($text === '' || preg_match('/^(?:0|[1-9][0-9]*)(?:\.[0-9]{1,2})?$/', $text) !== 1) {
            return null;
        }
        return $text;
    }

    /** @return array<string,mixed> */
    private static function unavailable(string $reason): array
    {
        return [
            'state' => 'unavailable',
            'reason' => $reason,
            'machine_snapshot_state' => 'not_supplied',
            'safety_certified' => false,
            'contract' => self::CONTRACT,
            'reasons' => [],
            'check_count' => 0,
            'revision_status' => null,
            'setup_duration_sec' => null,
            'mold_changeover_duration_sec' => null,
        ];
    }
}
