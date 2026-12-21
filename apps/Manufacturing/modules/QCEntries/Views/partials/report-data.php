<?php
$tt = static function (string $key): string {
    return t($key);
};
$report = $report ?? null;
$selectionState = (string)($selection_state ?? 'required');
$organizationId = (int)($organization_id ?? 0);
$organizationLabels = is_array($organization_labels ?? null) ? $organization_labels : [];
$organizationLabel = trim((string)($organizationLabels[$organizationId] ?? ''));
$filters = is_array($filters ?? null) ? $filters : null;
$filterInvalid = !empty($filter_invalid);
$summary = is_array($summary ?? null) ? $summary : null;
$byType = is_array($by_type ?? null) ? $by_type : [];
$byQualityState = is_array($by_quality_state ?? null) ? $by_quality_state : [];
$rows = is_array($rows ?? null) ? $rows : [];
$evidenceUnavailable = !empty($evidence_unavailable);
$exportTruncated = !empty($export_truncated);
$ready = $selectionState === 'ready' && $summary !== null && !$evidenceUnavailable && !$filterInvalid;

$defaultTo = (string)($filters['to_date'] ?? date('Y-m-d'));
$defaultFrom = (string)($filters['from_date'] ?? date('Y-m-d', strtotime($defaultTo . ' -13 days')));
$reportQuery = http_build_query([
    'organization_id' => $organizationId,
    'from_date' => $defaultFrom,
    'to_date' => $defaultTo,
    'qc_type' => (string)($filters['qc_type'] ?? ''),
    'quality_state' => (string)($filters['quality_state'] ?? ''),
    'product_id' => (int)($filters['product_id'] ?? 0) > 0 ? (int)$filters['product_id'] : '',
    'production_entry_id' => (int)($filters['production_entry_id'] ?? 0) > 0 ? (int)$filters['production_entry_id'] : '',
]);
$qualityStateLabel = match ((string)($filters['quality_state'] ?? '')) {
    'approved' => $tt('q_c_entries.report_state_approved'),
    'not_final' => $tt('q_c_entries.report_state_not_final'),
    default => $tt('q_c_entries.report_any_state'),
};
