<?php require __DIR__ . '/partials/report-data.php'; ?>
<?php require APP_ROOT . '/public/views/layouts/admin-wrapper-open.php'; ?>

<?php require __DIR__ . '/partials/report-styles.php'; ?>

<div class="card">
  <div class="module-header">
    <div class="module-header-info">
      <h2 class="u-style-1169661891"><?= e($tt('q_c_entries.report_print_title')) ?></h2>
      <div class="muted"><?= e($tt('q_c_entries.report_scope_exact')) ?></div>
    </div>
    <div class="module-header-actions no-print">
      <a class="btn" href="/apps/manufacturing/qc-entries/report?<?= e($reportQuery) ?>"><?= e($tt('q_c_entries.report_print_back')) ?></a>
      <?php if ($ready): ?>
        <a class="btn" href="/apps/manufacturing/qc-entries/export?<?= e($reportQuery) ?>"><?= e($tt('q_c_entries.report_export_download')) ?></a>
        <button class="btn" type="button" onclick="window.print()"><?= e($tt('common.print_page')) ?></button>
      <?php endif; ?>
    </div>
  </div>
</div>

<?php require __DIR__ . '/partials/report-body.php'; ?>

<?php require APP_ROOT . '/public/views/layouts/admin-wrapper-close.php'; ?>
