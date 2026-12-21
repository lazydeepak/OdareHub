<?php if (!is_array($report)): ?>
  <div class="card notice-err"><?= e($tt('q_c_entries.report_unavailable_message')) ?></div>
<?php elseif ($selectionState === 'invalid'): ?>
  <div class="card notice-err"><?= e($tt('manufacturing.organization_selection_invalid')) ?></div>
<?php elseif ($selectionState === 'denied'): ?>
  <div class="card notice-err"><?= e($tt('q_c_entries.report_organization_denied')) ?></div>
<?php elseif ($selectionState === 'required'): ?>
  <div class="card"><p class="muted"><?= e($tt('q_c_entries.report_organization_required')) ?></p></div>
<?php elseif ($filterInvalid): ?>
  <div class="card notice-err"><?= e($tt('q_c_entries.report_filter_invalid')) ?></div>
<?php elseif ($evidenceUnavailable || $summary === null): ?>
  <div class="card notice-err"><?= e($tt('q_c_entries.report_evidence_unavailable')) ?></div>
<?php elseif ($ready): ?>
  <div class="card">
    <div class="print-meta">
      <div><strong><?= e($tt('q_c_entries.report_organization_label')) ?>:</strong>
        <?= e($organizationLabel !== '' ? $organizationLabel . ' #' . $organizationId : '#' . $organizationId) ?></div>
      <div><strong><?= e($tt('q_c_entries.report_period_from')) ?>:</strong> <?= e($defaultFrom) ?>
        &middot; <strong><?= e($tt('q_c_entries.report_period_to')) ?>:</strong> <?= e($defaultTo) ?></div>
      <div><strong><?= e($tt('q_c_entries.report_type_label')) ?>:</strong>
        <?= (string)($filters['qc_type'] ?? '') !== '' ? e((string)$filters['qc_type']) : '&mdash;' ?></div>
      <div><strong><?= e($tt('q_c_entries.report_quality_state_label')) ?>:</strong> <?= e($qualityStateLabel) ?></div>
      <div><strong><?= e($tt('q_c_entries.report_product_label')) ?>:</strong>
        <?= (int)($filters['product_id'] ?? 0) > 0 ? (int)$filters['product_id'] : '&mdash;' ?></div>
      <div><strong><?= e($tt('q_c_entries.report_entry_label')) ?>:</strong>
        <?= (int)($filters['production_entry_id'] ?? 0) > 0 ? (int)$filters['production_entry_id'] : '&mdash;' ?></div>
      <div><strong><?= e($tt('q_c_entries.report_print_generated_at')) ?>:</strong> <?= e(date('Y-m-d H:i')) ?></div>
    </div>
    <?php if ($exportTruncated): ?>
      <p class="muted"><?= e($tt('q_c_entries.report_export_truncated')) ?></p>
    <?php endif; ?>
    <p class="muted"><?= e($tt('q_c_entries.report_quantity_note')) ?></p>
  </div>

  <div class="card">
    <h3 class="u-style-d462248a40"><?= e($tt('q_c_entries.14_day_snapshot_title')) ?></h3>
    <div class="row u-style-034ef58065">
      <div class="ui-block"><div class="muted"><?= e($tt('q_c_entries.report_total_records')) ?></div><div><strong><?= (int)$summary['total_records'] ?></strong></div></div>
      <div class="ui-block"><div class="muted"><?= e($tt('q_c_entries.report_approved_records')) ?></div><div><strong><?= (int)$summary['approved_records'] ?></strong></div></div>
      <div class="ui-block"><div class="muted"><?= e($tt('q_c_entries.report_not_final_records')) ?></div><div><strong><?= (int)$summary['not_final_records'] ?></strong></div></div>
      <div class="ui-block"><div class="muted"><?= e($tt('q_c_entries.report_checked_qty')) ?></div><div><strong><?= ($summary['checked_qty'] ?? null) === null ? '&mdash;' : e((string)$summary['checked_qty']) ?></strong></div></div>
      <div class="ui-block"><div class="muted"><?= e($tt('q_c_entries.report_passed_qty')) ?></div><div><strong><?= ($summary['passed_qty'] ?? null) === null ? '&mdash;' : e((string)$summary['passed_qty']) ?></strong></div></div>
      <div class="ui-block"><div class="muted"><?= e($tt('q_c_entries.report_failed_qty')) ?></div><div><strong><?= ($summary['failed_qty'] ?? null) === null ? '&mdash;' : e((string)$summary['failed_qty']) ?></strong></div></div>
      <div class="ui-block"><div class="muted"><?= e($tt('q_c_entries.report_unclassified_qty')) ?></div><div><strong><?= ($summary['unclassified_qty'] ?? null) === null ? '&mdash;' : e((string)$summary['unclassified_qty']) ?></strong></div></div>
      <div class="ui-block"><div class="muted"><?= e($tt('q_c_entries.report_pass_share')) ?></div><div><strong><?= ($summary['recorded_pass_share_percent'] ?? null) === null ? '&mdash;' : e(number_format((float)$summary['recorded_pass_share_percent'], 1)) . '%' ?></strong></div></div>
    </div>
  </div>

  <div class="card">
    <div class="row u-style-3fe271b1ae">
      <div class="u-style-a58e8b24d9">
        <h4 class="u-style-ad7f18b19e"><?= e($tt('q_c_entries.report_by_type_title')) ?></h4>
        <?php if (!$byType): ?><p class="muted"><?= e($tt('q_c_entries.report_empty')) ?></p>
        <?php else: ?>
          <table class="print-table"><thead><tr><th><?= e($tt('q_c_entries.report_type_label')) ?></th><th>Count</th></tr></thead><tbody>
            <?php foreach ($byType as $typeLabel => $typeCount): ?>
              <tr><td><?= e((string)$typeLabel) ?></td><td><?= (int)$typeCount ?></td></tr>
            <?php endforeach; ?>
          </tbody></table>
        <?php endif; ?>
      </div>
      <div class="u-style-a58e8b24d9">
        <h4 class="u-style-ad7f18b19e"><?= e($tt('q_c_entries.report_by_state_title')) ?></h4>
        <table class="print-table"><thead><tr><th><?= e($tt('q_c_entries.report_quality_state_label')) ?></th><th>Count</th></tr></thead><tbody>
          <tr><td><?= e($tt('q_c_entries.report_state_approved')) ?></td><td><?= (int)($byQualityState['approved'] ?? 0) ?></td></tr>
          <tr><td><?= e($tt('q_c_entries.report_state_not_final')) ?></td><td><?= (int)($byQualityState['not_final'] ?? 0) ?></td></tr>
        </tbody></table>
      </div>
    </div>
  </div>

  <div class="card">
    <h3 class="u-style-d462248a40"><?= e($tt('q_c_entries.report_print_rows_title')) ?></h3>
    <?php if (!$rows): ?><p class="muted"><?= e($tt('q_c_entries.report_empty')) ?></p>
    <?php else: ?>
      <table class="print-table">
        <thead>
          <tr>
            <th><?= e($tt('q_c_entries.report_print_col_id')) ?></th>
            <th><?= e($tt('q_c_entries.report_print_col_date')) ?></th>
            <th><?= e($tt('q_c_entries.report_print_col_part')) ?></th>
            <th><?= e($tt('q_c_entries.report_type_label')) ?></th>
            <th><?= e($tt('q_c_entries.report_checked_qty')) ?></th>
            <th><?= e($tt('q_c_entries.report_passed_qty')) ?></th>
            <th><?= e($tt('q_c_entries.report_failed_qty')) ?></th>
            <th><?= e($tt('q_c_entries.report_unclassified_qty')) ?></th>
            <th><?= e($tt('q_c_entries.report_quality_state_label')) ?></th>
            <th><?= e($tt('q_c_entries.report_print_col_approval')) ?></th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($rows as $r): ?>
            <tr>
              <td>#<?= (int)($r['qc_entry_id'] ?? 0) ?></td>
              <td><?= e((string)($r['inspection_at'] ?? '')) ?></td>
              <td><?= e((string)($r['parts_number'] ?? '')) ?> &middot; <span class="muted"><?= e((string)($r['parts_name'] ?? '')) ?></span></td>
              <td><?= e((string)($r['qc_type'] ?? '')) ?></td>
              <td><?= e((string)($r['checked_qty'] ?? '')) ?></td>
              <td><?= e((string)($r['pass_qty'] ?? '')) ?></td>
              <td><?= e((string)($r['fail_qty'] ?? '')) ?></td>
              <td><?= e((string)($r['unclassified_qty'] ?? '')) ?></td>
              <td><?= e((string)($r['quality_state'] ?? '')) ?></td>
              <td><?= e((string)($r['approval_status'] ?? '')) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>
  </div>
<?php endif; ?>
