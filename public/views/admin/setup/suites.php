<?php require APP_ROOT . '/public/views/layouts/admin-wrapper-open.php'; ?>
<?php
$suiteCards = is_array($suiteCards ?? null) ? $suiteCards : [];
$toneClass = static function (string $tone): string {
    $normalized = strtolower(str_replace(' ', '', $tone));
    return match ($normalized) {
        'color:#6df2a6' => 'setup-tone-success',
        'color:#ffd27d' => 'setup-tone-warning',
        'color:#8ec1ff' => 'setup-tone-info',
        'color:#ff9b9b' => 'setup-tone-danger',
        'color:#d7d7d7' => 'setup-tone-neutral',
        default => '',
    };
};
?>
<?php $setupNavCurrent = 'suites'; require __DIR__ . '/_nav.php'; ?>
<?php require __DIR__ . '/_flash.php'; ?>

<div class="card">
  <h2 class="setup-subtitle">Suite Setup</h2>
  <div class="muted">Install status, child module status, setup profiles, configure/defaults, and verify/health are kept together here at the suite level.</div>
</div>

<div class="setup-grid-auto-300">
  <?php foreach ($suiteCards as $suite): ?>
    <div class="card setup-card-flush">
      <div class="setup-head-row setup-head-row--tight">
        <div>
          <h3 class="setup-title"><?= e((string)($suite['label'] ?? '')) ?></h3>
          <div class="muted">Registry: <?= e((string)($suite['registry_status'] ?? 'uploaded')) ?></div>
        </div>
        <span class="pill <?= e($toneClass((string)($suite['status_tone'] ?? ''))) ?>"><?= e((string)($suite['status_label'] ?? '')) ?></span>
      </div>
      <div class="setup-mt-10">Next: <?= e((string)($suite['next_action'] ?? '')) ?></div>
      <div class="muted setup-mt-8">Configured profile: <?= e((string)($suite['configured_profile'] ?: 'not yet configured')) ?></div>
      <div class="muted setup-mt-6">Modules active: <?= e((string)($suite['module_summary']['active'] ?? 0)) ?>/<?= e((string)($suite['module_summary']['total'] ?? 0)) ?></div>
      <div class="muted setup-mt-6">Missing tables: <?= e((string)($suite['verification']['missing_tables'] ?? 0)) ?> · Failed hooks: <?= e((string)($suite['verification']['failed_hooks'] ?? 0)) ?> · Schema gaps: <?= e((string)($suite['verification']['schema_gaps'] ?? 0)) ?></div>
      <div class="setup-mt-12">
        <a class="btn ok" href="/admin/setup/suites/detail?suite_key=<?= urlencode((string)($suite['app_key'] ?? '')) ?>">Open Suite</a>
      </div>
    </div>
  <?php endforeach; ?>
</div>

<?php require APP_ROOT . '/public/views/layouts/admin-wrapper-close.php'; ?>
