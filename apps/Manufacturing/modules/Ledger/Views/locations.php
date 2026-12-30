<?php require APP_ROOT . '/public/views/layouts/admin-wrapper-open.php'; ?>
<div class="card">
  <div class="module-header">
    <div class="module-header-info">
      <h2><?= e(t('stock_locations_title')) ?></h2>
      <div class="muted"><?= e(t('stock_ledger_subtitle')) ?></div>
    </div>
    <div class="module-header-actions">
      <a class="btn" href="/apps/manufacturing/ledger"><?= e(t('back_to_ledger')) ?></a>
    </div>
  </div>
</div>
<?php if (!empty($flash ?? '')): ?><div class="card notice-ok"><?= e((string)$flash) ?></div><?php endif; ?>
<?php if (!empty($error ?? '')): ?><div class="card notice-err"><?= e((string)$error) ?></div><?php endif; ?>
<div class="card">
  <form method="post" action="/apps/manufacturing/ledger/locations/create" class="form-grid">
    <input type="hidden" name="csrf" value="<?= e(\App\Core\Auth::csrfToken()) ?>">
    <div class="form-field">
      <label class="field-label"><?= e(t('location_organization')) ?> *</label>
      <select name="organization_id" required>
        <option value=""><?= e(t('select_part')) ?></option>
        <?php foreach (($organizations ?? []) as $organization): ?>
          <option value="<?= (int)$organization['id'] ?>"><?= e((string)$organization['company_name']) ?> (<?= e((string)$organization['company_code']) ?>)</option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="form-field">
      <label class="field-label"><?= e(t('location_code')) ?> *</label>
      <input class="input" name="code" required maxlength="60">
    </div>
    <div class="form-field">
      <label class="field-label"><?= e(t('location_name')) ?></label>
      <input class="input" name="name" maxlength="160">
    </div>
    <div class="form-field">
      <label class="field-label"><?= e(t('location_type')) ?></label>
      <select name="location_type">
        <option value="warehouse"><?= e(t('location_type_warehouse')) ?></option>
        <option value="zone"><?= e(t('location_type_zone')) ?></option>
        <option value="bin" selected><?= e(t('location_type_bin')) ?></option>
      </select>
    </div>
    <div class="form-actions">
      <button class="btn ok" type="submit"><?= e(t('create_location')) ?></button>
    </div>
  </form>
</div>
<div class="card">
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th><?= e(t('location_organization')) ?></th>
          <th><?= e(t('location_code')) ?></th>
          <th><?= e(t('location_name')) ?></th>
          <th><?= e(t('location_type')) ?></th>
          <th><?= e(t('location_status')) ?></th>
          <th><?= e(t('actions')) ?></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach (($locations ?? []) as $location): ?>
          <tr>
            <td>#<?= (int)$location['organization_id'] ?></td>
            <td><code><?= e((string)$location['code']) ?></code></td>
            <td><?= e((string)$location['name']) ?></td>
            <td><?= e((string)$location['location_type']) ?></td>
            <td><?= !empty($location['is_active']) ? e(t('location_active')) : e(t('location_inactive')) ?></td>
            <td>
              <form method="post" action="/apps/manufacturing/ledger/locations/status" style="margin:0">
                <input type="hidden" name="csrf" value="<?= e(\App\Core\Auth::csrfToken()) ?>">
                <input type="hidden" name="location_id" value="<?= (int)$location['id'] ?>">
                <input type="hidden" name="is_active" value="<?= !empty($location['is_active']) ? '0' : '1' ?>">
                <button class="btn" type="submit"><?= !empty($location['is_active']) ? e(t('location_deactivate')) : e(t('location_activate')) ?></button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if (empty($locations ?? [])): ?>
          <tr><td colspan="6" class="muted"><?= e(t('no_stock_balances_available')) ?></td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require APP_ROOT . '/public/views/layouts/admin-wrapper-close.php'; ?>
