<?php require APP_ROOT . '/public/views/layouts/admin-wrapper-open.php'; ?>
<?php
$csrf = (string)($csrf ?? '');
$stages = [
  'products' => t('setup.demo.stage_products'),
  'machines' => t('setup.demo.stage_machines'),
  'materials' => t('setup.demo.stage_materials'),
  'orders' => t('setup.demo.stage_orders'),
  'plans' => t('setup.demo.stage_plans'),
  'production' => t('setup.demo.stage_production'),
  'qc' => t('setup.demo.stage_qc'),
  'dispatch' => t('setup.demo.stage_dispatch'),
];
$today = date('Y-m-d');
?>

<div class="card">
  <h2 class="setup-subtitle"><?= e(t('setup.demo.title')) ?></h2>
  <div class="muted"><?= e(t('setup.demo.subtitle')) ?></div>
</div>

<?php $setupNavCurrent = 'demo'; require __DIR__ . '/_nav.php'; ?>
<?php require __DIR__ . '/_flash.php'; ?>

<div class="setup-panel-grid">
  <form method="post" action="/admin/setup/demo/feed" class="card setup-card-flush">
    <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
    <h3 class="setup-subtitle"><?= e(t('common.demo_data_plus')) ?></h3>
    <div class="muted setup-mb-10"><?= e(t('setup.demo.feed_description')) ?></div>

    <div class="setup-form-grid-2 setup-mb-10">
      <?php foreach ($stages as $key => $label): ?>
      <label class="setup-form-row">
        <input type="checkbox" name="stages[]" value="<?= e($key) ?>" checked>
        <span><?= e($label) ?></span>
      </label>
      <?php endforeach; ?>
    </div>

    <div class="setup-panel-grid setup-mb-10">
      <label>
        <div class="muted setup-mb-4"><?= e(t('setup.demo.start_date')) ?></div>
        <input type="date" name="start_date" value="<?= e($today) ?>">
      </label>
      <label>
        <div class="muted setup-mb-4"><?= e(t('setup.demo.day_span')) ?></div>
        <input type="number" name="day_span" value="5" min="1" max="30">
      </label>
    </div>

    <button class="btn ok" type="submit" onclick="return confirm('<?= e(t('messages.load_demo_data_confirm')) ?>');"><?= e(t('common.demo_data_plus')) ?></button>
  </form>

  <form method="post" action="/admin/setup/demo/reset" class="card setup-card-flush">
    <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
    <h3 class="setup-subtitle"><?= e(t('common.reset_demo')) ?></h3>
    <div class="muted setup-mb-10"><?= e(t('setup.demo.reset_description')) ?></div>

    <div class="setup-form-grid-2 setup-mb-12">
      <?php foreach ($stages as $key => $label): ?>
      <label class="setup-form-row">
        <input type="checkbox" name="stages[]" value="<?= e($key) ?>" checked>
        <span><?= e($label) ?></span>
      </label>
      <?php endforeach; ?>
    </div>

    <button class="btn" type="submit" onclick="return confirm('<?= e(t('messages.reset_demo_confirm')) ?>');"><?= e(t('common.reset_demo')) ?></button>
  </form>
</div>

<?php require APP_ROOT . '/public/views/layouts/admin-wrapper-close.php'; ?>
