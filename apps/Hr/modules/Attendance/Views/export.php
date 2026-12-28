<?php
$tt = static function (string $key): string {
  return t($key);
};

$report = $report ?? ['report_key' => 'hr.attendance.overview'];
$csvExportUrl = '/apps/hr/attendance/export?format=csv';
?>
<?php require APP_ROOT . '/public/views/layouts/admin-wrapper-open.php'; ?>

<div class="card">
  <h2 class="u-m-0"> <?= e($tt('attendance.attendance_export_title')) ?> </h2>
  <div class="ui-block"><a class="btn" href="<?= e((string)$csvExportUrl) ?>"><?= e(t('common.download_csv')) ?></a></div>
  <?php if (is_array($report)): ?>
    <p class="muted"> <?= e($tt('attendance.export_active_message')) ?> <strong><?= e((string)($report['report_key'] ?? '-')) ?></strong>.</p>
  <?php else: ?>
    <p class="muted"> <?= e($tt('attendance.export_unavailable_message')) ?> </p>
  <?php endif; ?>
</div>

<?php require APP_ROOT . '/public/views/layouts/admin-wrapper-close.php'; ?>
