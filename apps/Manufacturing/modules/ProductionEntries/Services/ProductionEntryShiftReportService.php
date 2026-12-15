<?php
declare(strict_types=1);

namespace Plugins\ProductionEntries\Services;

use App\Core\Auth;
use App\Core\DB;
use Apps\Platform\Services\OrganizationMembershipContext;
use Plugins\Organization\Services\OrganizationMembershipRepository;

require_once APP_ROOT . '/apps/Platform/Services/OrganizationMembershipContext.php';
require_once APP_ROOT . '/apps/Platform/Services/OrganizationMembershipResolver.php';
require_once APP_ROOT . '/apps/Platform/modules/Organization/Services/OrganizationMembershipRepository.php';
require_once __DIR__ . '/ShiftVocabularyService.php';

/**
 * Owner-local date-and-shift production report dataset.
 *
 * Admission happens in the caller (strict organization selection +
 * proven membership context); this service only reads the admitted
 * population (persisted entry organization = selected organization,
 * one production_date) and derives descriptive summaries. Recorded
 * quantities cover Draft/Open/Posted; Posted quantities are reported
 * separately; Cancelled and unrecognized states never contribute to
 * productive quantities. Quantity totals are kept within individual
 * Product groups (no cross-Product sums) and use exact integer-cent
 * arithmetic matching the established DECIMAL(14,2) quantity contract.
 * A retrieval bound guards processing: when the admitted population
 * exceeds it, coverage is reported incomplete and no partial
 * aggregates are produced.
 */
final class ProductionEntryShiftReportService
{
    public const MAX_ADMITTED_ROWS = 2000;
    public const PREVIEW_LIMIT = 200;

    private const CANONICAL_SHIFTS = ['day', 'swing', 'night', 'general'];
    private const RECOGNIZED_STATUSES = ['Draft', 'Open', 'Posted', 'Cancelled'];

    /**
     * Strictly normalize report filters. Absent filters differ from
     * malformed ones: malformed values fail closed ('invalid') instead
     * of silently widening the report.
     *
     * @param array<string,mixed> $input
     * @return array{state:string,errors:array<int,string>,production_date:string,shift:string,machine_id:?int,product_id:?int}
     */
    public static function normalizeFilters(array $input, ?string $today = null): array
    {
        $errors = [];

        $rawDate = $input['production_date'] ?? null;
        $productionDate = trim((string)$today) !== '' ? trim((string)$today) : date('Y-m-d');
        if ($rawDate !== null && !(is_string($rawDate) && trim($rawDate) === '')) {
            $candidate = is_string($rawDate) ? trim($rawDate) : '';
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/D', $candidate) === 1) {
                $parsed = \DateTimeImmutable::createFromFormat('!Y-m-d', $candidate);
                if ($parsed !== false && $parsed->format('Y-m-d') === $candidate) {
                    $productionDate = $candidate;
                } else {
                    $errors[] = 'production_date';
                }
            } else {
                $errors[] = 'production_date';
            }
        }

        $rawShift = $input['shift'] ?? null;
        $shift = 'all';
        if ($rawShift !== null && !(is_string($rawShift) && trim($rawShift) === '')) {
            if (!is_string($rawShift)) {
                $errors[] = 'shift';
            } elseif (strtolower(trim($rawShift)) === 'all') {
                $shift = 'all';
            } elseif (strtolower(trim($rawShift)) === 'unrecognized') {
                $shift = 'unrecognized';
            } else {
                $canonical = ShiftVocabularyService::normalize($rawShift);
                if ($canonical === null) {
                    $errors[] = 'shift';
                } else {
                    $shift = $canonical;
                }
            }
        }

        $machineId = self::strictOptionalPositiveId($input['machine_id'] ?? null, $errors, 'machine_id');
        $productId = self::strictOptionalPositiveId($input['product_id'] ?? null, $errors, 'product_id');

        return [
            'state' => $errors === [] ? 'ok' : 'invalid',
            'errors' => $errors,
            'production_date' => $productionDate,
            'shift' => $shift,
            'machine_id' => $machineId,
            'product_id' => $productId,
        ];
    }

    /**
     * Enumerate the current user's eligible organizations through the
     * authoritative membership repository (same contract as the QC
     * report). Malformed/unavailable evidence fails closed.
     *
     * @return array{state:string,ids:array<int,int>}
     */
    public static function eligibleOrganizationIds(?array $user = null): array
    {
        $user ??= Auth::user();
        $userId = self::strictPositiveId(is_array($user) ? ($user['id'] ?? null) : null);
        if ($userId === null) {
            return ['state' => 'malformed', 'ids' => []];
        }

        try {
            $evidence = (new OrganizationMembershipRepository())
                ->listEvidenceForUser($userId, new \DateTimeImmutable('now'));
        } catch (\Throwable) {
            return ['state' => 'unavailable', 'ids' => []];
        }

        $resolved = \Apps\Platform\Services\OrganizationMembershipResolver::resolve(
            $userId,
            is_array($evidence) ? $evidence : [],
            null
        );
        $reasonCode = (string)($resolved['reason_code'] ?? '');
        $malformedReasons = [
            'malformed_evidence',
            'organization_evidence_malformed',
            'organization_evidence_contradictory',
            'duplicate_active_membership',
            'invalid_identity',
        ];
        if (in_array($reasonCode, $malformedReasons, true)) {
            return ['state' => 'malformed', 'ids' => []];
        }

        $ids = [];
        foreach ((array)($resolved['eligible_organization_ids'] ?? []) as $candidate) {
            $id = self::strictPositiveId($candidate);
            if ($id !== null) {
                $ids[$id] = $id;
            }
        }
        $ids = array_values($ids);
        sort($ids, SORT_NUMERIC);

        return ['state' => 'ok', 'ids' => $ids];
    }

    /**
     * Pure absent-selection decision: exactly one eligible organization
     * is auto-selected (membership is still proven by the caller);
     * zero/multiple require an explicit selection; malformed or
     * unavailable enumeration fails closed.
     *
     * @param array<int,int> $ids
     * @return array{action:string,organization_id:int}
     */
    public static function absentSelectionDecision(string $enumerationState, array $ids): array
    {
        if ($enumerationState !== 'ok') {
            return ['action' => $enumerationState, 'organization_id' => 0];
        }
        if (count($ids) === 1) {
            return ['action' => 'selected', 'organization_id' => (int)$ids[0]];
        }

        return ['action' => 'required', 'organization_id' => 0];
    }

    /**
     * Retrieve the admitted population for one organization and date.
     * When the population exceeds the processing bound the result is
     * incomplete coverage and carries no partial rows.
     *
     * @param array{production_date:string,machine_id:?int,product_id:?int} $filters
     * @return array{state:string,rows:array<int,array<string,mixed>>}
     */
    public static function fetchAdmittedRows(OrganizationMembershipContext $context, array $filters): array
    {
        $conditions = [
            'pe.organization_id = ?',
            'pe.production_date = ?',
        ];
        $params = [$context->organizationId(), (string)$filters['production_date']];
        if ((int)($filters['machine_id'] ?? 0) > 0) {
            $conditions[] = 'pe.machine_id = ?';
            $params[] = (int)$filters['machine_id'];
        }
        if ((int)($filters['product_id'] ?? 0) > 0) {
            $conditions[] = 'pe.product_id = ?';
            $params[] = (int)$filters['product_id'];
        }

        $rows = DB::fetchAll(
            'SELECT pe.id, pe.production_date, pe.shift, pe.status, pe.machine_id, pe.product_id,
                    pe.produced_qty, pe.rejected_qty, pe.good_qty, pe.production_plan_id, pe.organization_id,
                    pe.start_at, pe.finish_at, pe.duration_minutes, pe.setup_minutes, pe.changeover_minutes,
                    pe.downtime_minutes, pe.recorded_cycles, pe.rejection_reason, pe.exception_notes,
                    p.id AS product_record_id, p.parts_name, p.parts_number, p.organization_id AS product_organization_id,
                    m.machine_no, m.machine_name,
                    pp.id AS plan_id, pp.organization_id AS plan_organization_id, pp.product_id AS plan_product_id
             FROM production_entries pe
             LEFT JOIN products p ON p.id = pe.product_id
             LEFT JOIN machines m ON m.id = pe.machine_id
             LEFT JOIN production_plans pp ON pp.id = pe.production_plan_id
             WHERE ' . implode(' AND ', $conditions) . '
             ORDER BY pe.id ASC
             LIMIT ' . (self::MAX_ADMITTED_ROWS + 1),
            $params
        ) ?: [];

        if (count($rows) > self::MAX_ADMITTED_ROWS) {
            return ['state' => 'incomplete_coverage', 'rows' => []];
        }

        return ['state' => 'ok', 'rows' => $rows];
    }

    /**
     * Classify one admitted row: canonical shift, lifecycle class,
     * exact/unlinked/inconsistent linkage with parity verification,
     * withheld related attributes, and execution-evidence presence.
     *
     * @param array<string,mixed> $row
     * @return array<string,mixed>
     */
    public static function classifyRow(array $row): array
    {
        $entryOrganizationId = self::strictPositiveId($row['organization_id'] ?? null);
        $entryProductId = self::strictPositiveId($row['product_id'] ?? null);
        $planReferenceId = self::strictPositiveId($row['production_plan_id'] ?? null);
        $productOrganizationId = self::strictPositiveId($row['product_organization_id'] ?? null);
        $productParity = $entryOrganizationId !== null && $productOrganizationId === $entryOrganizationId;
        // production_entries has no FK to products, so a missing Product
        // record is possible evidence: the entry stays in the admitted
        // population as inconsistent instead of disappearing, and its
        // Product attributes stay withheld.
        $productPresent = array_key_exists('product_record_id', $row)
            ? self::strictPositiveId($row['product_record_id'] ?? null) !== null
            : (($row['parts_name'] ?? null) !== null || ($row['product_organization_id'] ?? null) !== null);

        $linkageState = 'unlinked';
        if (!$productPresent) {
            $linkageState = 'inconsistent';
        } elseif ($planReferenceId !== null) {
            $planId = self::strictPositiveId($row['plan_id'] ?? null);
            $planOrganizationId = self::strictPositiveId($row['plan_organization_id'] ?? null);
            $planProductId = self::strictPositiveId($row['plan_product_id'] ?? null);
            $linkageState = ($planId === $planReferenceId
                && $planOrganizationId === $entryOrganizationId
                && $planProductId === $entryProductId
                && $productParity)
                ? 'exact'
                : 'inconsistent';
        }

        $rawShift = is_string($row['shift'] ?? null) ? trim($row['shift']) : '';
        $canonicalShift = ShiftVocabularyService::normalize($row['shift'] ?? null);

        $status = is_string($row['status'] ?? null) ? trim($row['status']) : '';

        $row['shift_raw'] = $rawShift === '' ? null : $rawShift;
        $row['shift_canonical'] = $canonicalShift ?? 'unrecognized';
        $row['status_class'] = in_array($status, self::RECOGNIZED_STATUSES, true) ? $status : 'unrecognized';
        $row['linkage_state'] = $linkageState;
        $row['display_product_name'] = $productParity ? ($row['parts_name'] ?? null) : null;
        $row['display_product_number'] = $productParity ? ($row['parts_number'] ?? null) : null;
        $row['display_plan_id'] = $linkageState === 'exact' ? $planReferenceId : null;
        $row['produced_cents'] = self::decimalCents($row['produced_qty'] ?? null);
        $row['rejected_cents'] = self::decimalCents($row['rejected_qty'] ?? null);
        $row['good_cents'] = self::decimalCents($row['good_qty'] ?? null);
        $row['product_evidence_state'] = $productPresent ? 'present' : 'missing';
        // Established quantity contract (validateQuantities): all three
        // quantities present, rejected <= produced, and good exactly
        // produced - rejected. Anything else is contradictory evidence
        // and is excluded from authoritative quantity totals below.
        $row['quantities_consistent'] = $row['produced_cents'] !== null
            && $row['rejected_cents'] !== null
            && $row['good_cents'] !== null
            && $row['rejected_cents'] <= $row['produced_cents']
            && $row['good_cents'] === $row['produced_cents'] - $row['rejected_cents'];
        $row['duration_cents'] = self::decimalCents($row['duration_minutes'] ?? null);
        $row['timing_recorded'] = trim((string)($row['start_at'] ?? '')) !== ''
            && trim((string)($row['finish_at'] ?? '')) !== '';
        $row['setup_recorded'] = self::decimalCents($row['setup_minutes'] ?? null) !== null;
        $row['changeover_recorded'] = self::decimalCents($row['changeover_minutes'] ?? null) !== null;
        $row['downtime_recorded'] = self::decimalCents($row['downtime_minutes'] ?? null) !== null;
        $row['cycles_recorded'] = self::decimalCents($row['recorded_cycles'] ?? null) !== null;
        $row['rejection_reason_present'] = trim((string)($row['rejection_reason'] ?? '')) !== '';
        $row['exception_notes_present'] = trim((string)($row['exception_notes'] ?? '')) !== '';

        return $row;
    }

    /**
     * Apply the canonical-shift filter to classified rows. 'all'
     * keeps everything; 'unrecognized' keeps only unrecognized shifts.
     *
     * @param array<int,array<string,mixed>> $rows
     * @return array<int,array<string,mixed>>
     */
    public static function filterByShift(array $rows, string $shift): array
    {
        if ($shift === 'all') {
            return array_values($rows);
        }

        return array_values(array_filter(
            $rows,
            static fn(array $row): bool => (string)($row['shift_canonical'] ?? '') === $shift
        ));
    }

    /**
     * Derive complete summaries over the admitted (already
     * shift-filtered) population. Quantity totals exist only within
     * individual Product groups; organization/shift entry counts are
     * aggregated independently. Incomplete quantity evidence makes
     * the affected total unavailable (null), never a partial sum.
     *
     * @param array<int,array<string,mixed>> $rows Classified rows.
     * @return array<string,mixed>
     */
    public static function deriveSummary(array $rows): array
    {
        $shiftOrder = array_merge(self::CANONICAL_SHIFTS, ['unrecognized']);
        $groups = [];
        foreach ($shiftOrder as $shift) {
            $groups[$shift] = self::emptyShiftGroup($shift);
        }

        $totals = [
            'entry_count' => 0,
            'status_counts' => ['Draft' => 0, 'Open' => 0, 'Posted' => 0, 'Cancelled' => 0, 'unrecognized' => 0],
            'linkage_counts' => ['exact' => 0, 'unlinked' => 0, 'inconsistent' => 0],
        ];

        foreach ($rows as $row) {
            $shift = (string)($row['shift_canonical'] ?? 'unrecognized');
            if (!isset($groups[$shift])) {
                $groups[$shift] = self::emptyShiftGroup($shift);
            }
            $group = &$groups[$shift];
            $statusClass = (string)($row['status_class'] ?? 'unrecognized');
            $linkageState = (string)($row['linkage_state'] ?? 'unlinked');

            $group['entry_count']++;
            $group['status_counts'][$statusClass] = ($group['status_counts'][$statusClass] ?? 0) + 1;
            $group['linkage_counts'][$linkageState] = ($group['linkage_counts'][$linkageState] ?? 0) + 1;
            $totals['entry_count']++;
            $totals['status_counts'][$statusClass] = ($totals['status_counts'][$statusClass] ?? 0) + 1;
            $totals['linkage_counts'][$linkageState] = ($totals['linkage_counts'][$linkageState] ?? 0) + 1;

            $group['execution']['timing_recorded_count'] += $row['timing_recorded'] ? 1 : 0;
            $group['execution']['setup_recorded_count'] += $row['setup_recorded'] ? 1 : 0;
            $group['execution']['changeover_recorded_count'] += $row['changeover_recorded'] ? 1 : 0;
            $group['execution']['downtime_recorded_count'] += $row['downtime_recorded'] ? 1 : 0;
            $group['execution']['cycles_recorded_count'] += $row['cycles_recorded'] ? 1 : 0;
            $group['execution']['rejection_reason_count'] += $row['rejection_reason_present'] ? 1 : 0;
            $group['execution']['exception_notes_count'] += $row['exception_notes_present'] ? 1 : 0;
            if (($row['duration_cents'] ?? null) !== null) {
                $group['execution']['duration_recorded_count']++;
                $group['execution']['duration_cents_sum'] = self::addCents($group['execution']['duration_cents_sum'], (int)$row['duration_cents']);
            }

            // Inconsistent relationship evidence never contributes to
            // authoritative Product summaries; its descriptive
            // entry-owned quantities remain visible in the entry rows.
            if ($linkageState !== 'inconsistent') {
                $productId = (int)($row['product_id'] ?? 0);
                if (!isset($group['products'][$productId])) {
                    $group['products'][$productId] = [
                        'product_id' => $productId,
                        'parts_name' => $row['display_product_name'] ?? null,
                        'parts_number' => $row['display_product_number'] ?? null,
                        'recorded_entry_count' => 0,
                        'posted_entry_count' => 0,
                        'incomplete_recorded_count' => 0,
                        'incomplete_posted_count' => 0,
                        'recorded_produced_cents' => 0,
                        'recorded_rejected_cents' => 0,
                        'recorded_good_cents' => 0,
                        'posted_rejected_cents' => 0,
                        'posted_good_cents' => 0,
                    ];
                }
                $product = &$group['products'][$productId];
                $quantitiesConsistent = ($row['quantities_consistent'] ?? false) === true;
                if (in_array($statusClass, ['Draft', 'Open', 'Posted'], true)) {
                    $product['recorded_entry_count']++;
                    if (!$quantitiesConsistent) {
                        $product['incomplete_recorded_count']++;
                    } else {
                        $product['recorded_produced_cents'] = self::addCents($product['recorded_produced_cents'], (int)$row['produced_cents']);
                        $product['recorded_rejected_cents'] = self::addCents($product['recorded_rejected_cents'], (int)$row['rejected_cents']);
                        $product['recorded_good_cents'] = self::addCents($product['recorded_good_cents'], (int)$row['good_cents']);
                    }
                }
                if ($statusClass === 'Posted') {
                    $product['posted_entry_count']++;
                    if (!$quantitiesConsistent) {
                        $product['incomplete_posted_count']++;
                    } else {
                        $product['posted_rejected_cents'] = self::addCents($product['posted_rejected_cents'], (int)$row['rejected_cents']);
                        $product['posted_good_cents'] = self::addCents($product['posted_good_cents'], (int)$row['good_cents']);
                    }
                }
                unset($product);
            }

            $machineId = (int)($row['machine_id'] ?? 0);
            if (!isset($group['machines'][$machineId])) {
                $group['machines'][$machineId] = [
                    'machine_id' => $machineId,
                    'machine_no' => $row['machine_no'] ?? null,
                    'machine_name' => $row['machine_name'] ?? null,
                    'entry_count' => 0,
                    'exact_linkage_count' => 0,
                    'duration_recorded_count' => 0,
                    'duration_cents_sum' => 0,
                    'rejection_reason_count' => 0,
                    'exception_notes_count' => 0,
                ];
            }
            $machine = &$group['machines'][$machineId];
            $machine['entry_count']++;
            $machine['exact_linkage_count'] += $linkageState === 'exact' ? 1 : 0;
            $machine['rejection_reason_count'] += $row['rejection_reason_present'] ? 1 : 0;
            $machine['exception_notes_count'] += $row['exception_notes_present'] ? 1 : 0;
            if (($row['duration_cents'] ?? null) !== null) {
                $machine['duration_recorded_count']++;
                $machine['duration_cents_sum'] = self::addCents($machine['duration_cents_sum'], (int)$row['duration_cents']);
            }
            unset($machine);
            unset($group);
        }

        $shiftGroups = [];
        foreach ($shiftOrder as $shift) {
            $group = $groups[$shift];
            if ($group['entry_count'] === 0) {
                continue;
            }

            $products = [];
            foreach ($group['products'] as $product) {
                $recordedComplete = $product['incomplete_recorded_count'] === 0;
                $postedComplete = $product['incomplete_posted_count'] === 0;
                $products[] = [
                    'product_id' => $product['product_id'],
                    'parts_name' => $product['parts_name'],
                    'parts_number' => $product['parts_number'],
                    'recorded_entry_count' => $product['recorded_entry_count'],
                    'posted_entry_count' => $product['posted_entry_count'],
                    'incomplete_recorded_count' => $product['incomplete_recorded_count'],
                    'incomplete_posted_count' => $product['incomplete_posted_count'],
                    'recorded_produced_qty' => $recordedComplete ? self::formatCentsOrNull($product['recorded_produced_cents']) : null,
                    'recorded_rejected_qty' => $recordedComplete ? self::formatCentsOrNull($product['recorded_rejected_cents']) : null,
                    'recorded_good_qty' => $recordedComplete ? self::formatCentsOrNull($product['recorded_good_cents']) : null,
                    'posted_rejected_qty' => $postedComplete ? self::formatCentsOrNull($product['posted_rejected_cents']) : null,
                    'posted_good_qty' => $postedComplete ? self::formatCentsOrNull($product['posted_good_cents']) : null,
                ];
            }
            usort($products, static fn(array $a, array $b): int => $a['product_id'] <=> $b['product_id']);

            $machines = [];
            foreach ($group['machines'] as $machine) {
                $machines[] = [
                    'machine_id' => $machine['machine_id'],
                    'machine_no' => $machine['machine_no'],
                    'machine_name' => $machine['machine_name'],
                    'entry_count' => $machine['entry_count'],
                    'exact_linkage_count' => $machine['exact_linkage_count'],
                    'duration_recorded_count' => $machine['duration_recorded_count'],
                    'recorded_duration_minutes' => $machine['duration_recorded_count'] > 0 ? self::formatCentsOrNull($machine['duration_cents_sum']) : null,
                    'rejection_reason_count' => $machine['rejection_reason_count'],
                    'exception_notes_count' => $machine['exception_notes_count'],
                ];
            }
            usort($machines, static fn(array $a, array $b): int => $a['machine_id'] <=> $b['machine_id']);

            $execution = $group['execution'];
            $execution['recorded_duration_minutes'] = $execution['duration_recorded_count'] > 0
                ? self::formatCentsOrNull($execution['duration_cents_sum'])
                : null;
            unset($execution['duration_cents_sum']);

            $shiftGroups[] = [
                'shift' => $shift,
                'entry_count' => $group['entry_count'],
                'status_counts' => $group['status_counts'],
                'linkage_counts' => $group['linkage_counts'],
                'products' => $products,
                'machines' => $machines,
                'execution' => $execution,
            ];
        }

        return [
            'totals' => $totals,
            'shifts' => $shiftGroups,
        ];
    }

    /**
     * Full dataset for report/export/print from one derivation:
     * complete admitted rows, complete summary, bounded preview.
     *
     * @param array{production_date:string,shift:string,machine_id:?int,product_id:?int} $filters
     * @return array<string,mixed>
     */
    public static function dataset(OrganizationMembershipContext $context, array $filters): array
    {
        $fetched = self::fetchAdmittedRows($context, $filters);
        if ($fetched['state'] !== 'ok') {
            return [
                'state' => 'incomplete_coverage',
                'rows' => [],
                'preview_rows' => [],
                'preview_truncated' => false,
                'admitted_count' => 0,
                'summary' => null,
            ];
        }

        $classified = array_map(static fn(array $row): array => self::classifyRow($row), $fetched['rows']);
        $filtered = self::filterByShift($classified, (string)$filters['shift']);

        return [
            'state' => 'ok',
            'rows' => $filtered,
            'preview_rows' => array_slice($filtered, 0, self::PREVIEW_LIMIT),
            'preview_truncated' => count($filtered) > self::PREVIEW_LIMIT,
            'admitted_count' => count($filtered),
            'summary' => self::deriveSummary($filtered),
        ];
    }

    /** @return array<int,string> */
    public static function csvHeaders(): array
    {
        return [
            'organization_id', 'entry_id', 'production_date', 'shift_raw', 'shift_canonical',
            'status', 'linkage_state', 'production_plan_id', 'product_id', 'parts_name', 'parts_number',
            'machine_id', 'machine_no', 'machine_name', 'produced_qty', 'rejected_qty', 'good_qty',
            'start_at', 'finish_at', 'duration_minutes', 'setup_minutes', 'changeover_minutes',
            'downtime_minutes', 'recorded_cycles', 'rejection_reason_present', 'exception_notes_present',
        ];
    }

    /**
     * @param array<string,mixed> $row Classified row.
     * @return array<int,string>
     */
    public static function csvRow(array $row, int $organizationId): array
    {
        return [
            (string)$organizationId,
            is_scalar($row['id'] ?? null) ? (string)$row['id'] : '',
            self::csvSafeText($row['production_date'] ?? ''),
            self::csvSafeText($row['shift_raw'] ?? ''),
            self::csvSafeText($row['shift_canonical'] ?? ''),
            self::csvSafeText($row['status'] ?? ''),
            self::csvSafeText($row['linkage_state'] ?? ''),
            is_scalar($row['display_plan_id'] ?? null) ? (string)$row['display_plan_id'] : '',
            is_scalar($row['product_id'] ?? null) ? (string)$row['product_id'] : '',
            self::csvSafeText($row['display_product_name'] ?? ''),
            self::csvSafeText($row['display_product_number'] ?? ''),
            is_scalar($row['machine_id'] ?? null) ? (string)$row['machine_id'] : '',
            self::csvSafeText($row['machine_no'] ?? ''),
            self::csvSafeText($row['machine_name'] ?? ''),
            self::csvNumericText($row['produced_qty'] ?? null),
            self::csvNumericText($row['rejected_qty'] ?? null),
            self::csvNumericText($row['good_qty'] ?? null),
            self::csvSafeText($row['start_at'] ?? ''),
            self::csvSafeText($row['finish_at'] ?? ''),
            self::csvNumericText($row['duration_minutes'] ?? null),
            self::csvNumericText($row['setup_minutes'] ?? null),
            self::csvNumericText($row['changeover_minutes'] ?? null),
            self::csvNumericText($row['downtime_minutes'] ?? null),
            self::csvNumericText($row['recorded_cycles'] ?? null),
            ($row['rejection_reason_present'] ?? false) ? '1' : '0',
            ($row['exception_notes_present'] ?? false) ? '1' : '0',
        ];
    }

    /**
     * Neutralize spreadsheet formula interpretation in untrusted text
     * (same contract as the established operational reports).
     */
    public static function csvSafeText(mixed $value): string
    {
        $text = (string)$value;
        if ($text === '' || is_numeric($text)) {
            return $text;
        }
        $stripped = ltrim($text, " \t\r\n\x0B\x00\x01\x02\x03\x04\x05\x06\x07\x08\x0E\x0F\x10\x11\x12\x13\x14\x15\x16\x17\x18\x19\x1A\x1B\x1C\x1D\x1E\x1F\x7F");
        if ($stripped !== '' && str_contains('=+-@', $stripped[0])) {
            return "'" . $text;
        }

        return $text;
    }

    private static function csvNumericText(mixed $value): string
    {
        $cents = self::decimalCents($value);
        if ($cents !== null) {
            return self::formatCents($cents);
        }

        return is_scalar($value) && (string)$value !== '' ? self::csvSafeText($value) : '';
    }

    /** @return array<string,mixed> */
    private static function emptyShiftGroup(string $shift): array
    {
        return [
            'shift' => $shift,
            'entry_count' => 0,
            'status_counts' => ['Draft' => 0, 'Open' => 0, 'Posted' => 0, 'Cancelled' => 0, 'unrecognized' => 0],
            'linkage_counts' => ['exact' => 0, 'unlinked' => 0, 'inconsistent' => 0],
            'products' => [],
            'machines' => [],
            'execution' => [
                'timing_recorded_count' => 0,
                'setup_recorded_count' => 0,
                'changeover_recorded_count' => 0,
                'downtime_recorded_count' => 0,
                'cycles_recorded_count' => 0,
                'rejection_reason_count' => 0,
                'exception_notes_count' => 0,
                'duration_recorded_count' => 0,
                'duration_cents_sum' => 0,
            ],
        ];
    }

    /**
     * Exact cent parsing under the established DECIMAL(14,2) quantity
     * contract (non-negative, at most 12 whole digits). Anything else
     * is malformed evidence, not a coerced number.
     */
    private static function decimalCents(mixed $value): ?int
    {
        if (is_int($value) || is_float($value)) {
            $value = number_format((float)$value, 2, '.', '');
        }
        if (!is_string($value) || preg_match('/^(?:0|[1-9][0-9]*)(?:\.[0-9]{1,2})?$/D', $value) !== 1) {
            return null;
        }
        [$whole, $fraction] = array_pad(explode('.', $value, 2), 2, '');
        if (strlen($whole) > 12) {
            return null;
        }

        return ((int)$whole * 100) + (int)str_pad($fraction, 2, '0');
    }

    private static function formatCents(int $cents): string
    {
        $sign = $cents < 0 ? '-' : '';
        $absolute = abs($cents);

        return $sign . intdiv($absolute, 100) . '.' . str_pad((string)($absolute % 100), 2, '0', STR_PAD_LEFT);
    }

    private static function formatCentsOrNull(?int $cents): ?string
    {
        return $cents === null ? null : self::formatCents($cents);
    }

    /**
     * Overflow-safe cent accumulation: overflow makes the affected
     * sum unavailable (null) instead of wrapping.
     */
    private static function addCents(?int $current, int $add): ?int
    {
        if ($current === null) {
            return null;
        }
        if ($current > PHP_INT_MAX - $add) {
            return null;
        }

        return $current + $add;
    }

    private static function strictPositiveId(mixed $value): ?int
    {
        if (is_int($value)) {
            return $value > 0 ? $value : null;
        }
        if (!is_string($value) || preg_match('/^[1-9][0-9]*$/D', $value) !== 1) {
            return null;
        }
        $parsed = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        return $parsed === false ? null : (int)$parsed;
    }

    /**
     * @param array<int,string> $errors
     */
    private static function strictOptionalPositiveId(mixed $value, array &$errors, string $field): ?int
    {
        if ($value === null || (is_string($value) && trim($value) === '')) {
            return null;
        }
        $parsed = self::strictPositiveId(is_string($value) ? trim($value) : $value);
        if ($parsed === null) {
            $errors[] = $field;
        }

        return $parsed;
    }
}
