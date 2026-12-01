<?php
declare(strict_types=1);

namespace Plugins\ProductionEntries\Services;

use App\Core\DB;

/**
 * IPM-linked submission identity boundary.
 *
 * Legacy entries have no identity. Linked submissions use an explicit caller
 * supplied key and a server-derived payload fingerprint; business-field
 * similarity is never used as duplicate detection.
 */
final class ProductionEntrySubmissionIdentityService
{
    public static function normalize(mixed $value): string
    {
        if (!is_string($value)) {
            throw new \RuntimeException('An explicit submission identity is required for an IPM-linked entry.');
        }

        $value = trim($value);
        if ($value === '' || strlen($value) > 128 || preg_match('/^[A-Za-z0-9][A-Za-z0-9._:-]*$/', $value) !== 1) {
            throw new \RuntimeException('Submission identity must be a bounded token without whitespace.');
        }

        return $value;
    }

    /**
     * @param array<string,mixed> $data
     * @param array<string,mixed> $reference
     */
    public static function fingerprint(array $data, array $reference): string
    {
        $payload = [
            'production_plan_id' => (int)($reference['production_plan_id'] ?? $data['production_plan_id'] ?? 0),
            'organization_id' => (int)($reference['organization_id'] ?? $data['organization_id'] ?? 0),
            'product_id' => (int)($data['product_id'] ?? 0),
            'machine_id' => (int)($data['machine_id'] ?? 0),
            'production_date' => (string)($data['production_date'] ?? ''),
            'shift' => (string)($data['shift'] ?? ''),
            'produced_qty' => (string)($data['produced_qty'] ?? ''),
            'rejected_qty' => (string)($data['rejected_qty'] ?? ''),
            'status' => (string)($data['status'] ?? ''),
            'start_at' => $data['start_at'] ?? null,
            'finish_at' => $data['finish_at'] ?? null,
            'duration_minutes' => $data['duration_minutes'] ?? null,
            'setup_minutes' => $data['setup_minutes'] ?? null,
            'changeover_minutes' => $data['changeover_minutes'] ?? null,
            'downtime_minutes' => $data['downtime_minutes'] ?? null,
            'recorded_cycles' => $data['recorded_cycles'] ?? null,
            'rejection_reason' => $data['rejection_reason'] ?? null,
            'exception_notes' => $data['exception_notes'] ?? null,
            'notes' => (string)($data['notes'] ?? ''),
            'reference' => [
                'planned_machine_id' => $reference['planned_machine_id'] ?? null,
                'planned_qty_snapshot' => $reference['planned_qty_snapshot'] ?? null,
                'ipm_mold_id' => $reference['ipm_mold_id'] ?? null,
                'ipm_mold_revision_id' => $reference['ipm_mold_revision_id'] ?? null,
                'ipm_mold_revision_no' => $reference['ipm_mold_revision_no'] ?? null,
                'ipm_contract_version' => $reference['ipm_contract_version'] ?? null,
            ],
        ];

        return hash('sha256', json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
    }

    /**
     * The caller must already be inside the linked-entry transaction.
     *
     * @return array{state:string,entry_id:int}
     */
    public static function resolveReplay(int $organizationId, string $identity, string $fingerprint): array
    {
        if ($organizationId <= 0) {
            throw new \RuntimeException('A valid organization is required for submission identity.');
        }

        $row = DB::fetchOne(
            'SELECT id, organization_id, submission_fingerprint
             FROM production_entries
             WHERE organization_id=? AND submission_identity=?
             LIMIT 1 FOR UPDATE',
            [$organizationId, $identity]
        );
        if (!is_array($row)) {
            return ['state' => 'new', 'entry_id' => 0];
        }

        if ((int)($row['organization_id'] ?? 0) !== $organizationId
            || !hash_equals((string)($row['submission_fingerprint'] ?? ''), $fingerprint)) {
            throw new \RuntimeException('Submission identity was already used for a different payload.');
        }

        return ['state' => 'replay', 'entry_id' => (int)($row['id'] ?? 0)];
    }
}
