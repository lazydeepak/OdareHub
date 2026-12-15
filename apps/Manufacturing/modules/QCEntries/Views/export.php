<?php
$tt = static function (string $key): string {
  return t($key);
};
require_once APP_ROOT . '/apps/Manufacturing/Services/ModuleReportRegistryService.php';

$report = $report ?? \Apps\Manufacturing\Services\ModuleReportRegistryService::findActiveReport('manufacturing.qcentries.overview');
$forwardKeys = ['organization_id', 'from_date', 'to_date', 'qc_type', 'quality_state', 'product_id', 'production_entry_id'];
$forward = [];
foreach ($forwardKeys as $forwardKey) {
    if (isset($_GET[$forwardKey]) && is_scalar($_GET[$forwardKey]) && (string)$_GET[$forwardKey] !== '') {
        $forward[$forwardKey] = (string)$_GET[$forwardKey];
    }
}
$downloadUrl = '/apps/manufacturing/qc-entries/export' . ($forward !== [] ? '?' . http_build_query($forward) : '');
?>
<?php require APP_ROOT . '/public/views/layouts/admin-wrapper-open.php'; ?>

<div class="card">
  <h2 class="u-style-1169661891"> <?= e($tt('q_c_entries.qc_entries_export_title')) ?> </h2>
  <?php if (is_array($report)): ?>
    <p class="muted"> <?= e($tt('q_c_entries.export_active_message')) ?> <strong><?= e((string)($report['report_key'] ?? '-')) ?></strong>.</p>
    <p class="muted"> <?= e($tt('q_c_entries.report_scope_exact')) ?> </p>
    <div class="ui-block">
      <a class="btn" href="<?= e($downloadUrl) ?>"><?= e($tt('q_c_entries.report_export_download')) ?></a>
      <a class="btn" href="/apps/manufacturing/qc-entries/report">&larr; <?= e($tt('q_c_entries.qc_entries_report_title')) ?></a>
    </div>
  <?php else: ?>
    <p class="muted"> <?= e($tt('q_c_entries.export_unavailable_message')) ?> </p>
  <?php endif; ?>
</div>

<?php require APP_ROOT . '/public/views/layouts/admin-wrapper-close.php'; ?>
