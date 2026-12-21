<?php
$reason = (string)($reason ?? 'unavailable');
$rowCount = (int)($row_count ?? 0);
$rowLimit = (int)($row_limit ?? 0);
$unsupportedChars = is_array($unsupported_chars ?? null) ? $unsupported_chars : [];
require __DIR__ . '/partials/report-data.php';
?>
<?php require APP_ROOT . '/public/views/layouts/admin-wrapper-open.php'; ?>

<div class="card notice-err">
  <h2 class="u-style-1169661891"><?= e($tt('q_c_entries.report_pdf_refused_title')) ?></h2>
  <?php if ($reason === 'rows'): ?>
    <p><?= e($tt('q_c_entries.report_pdf_refused_rows', ['count' => $rowCount, 'limit' => $rowLimit])) ?></p>
  <?php elseif ($reason === 'glyphs'): ?>
    <p><?= e($tt('q_c_entries.report_pdf_refused_glyphs', ['chars' => implode(' ', $unsupportedChars)])) ?></p>
  <?php else: ?>
    <p><?= e($tt('q_c_entries.report_pdf_refused_unavailable')) ?></p>
  <?php endif; ?>
  <div class="row">
    <a class="btn" href="/apps/manufacturing/qc-entries/print?<?= e($reportQuery) ?>"><?= e($tt('common.print_page')) ?></a>
    <a class="btn" href="/apps/manufacturing/qc-entries/export?<?= e($reportQuery) ?>"><?= e($tt('q_c_entries.report_export_download')) ?></a>
    <a class="btn" href="/apps/manufacturing/qc-entries/report?<?= e($reportQuery) ?>"><?= e($tt('q_c_entries.report_print_back')) ?></a>
  </div>
</div>

<?php require APP_ROOT . '/public/views/layouts/admin-wrapper-close.php'; ?>
