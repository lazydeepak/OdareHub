<?php require APP_ROOT . '/public/views/layouts/admin-wrapper-open.php'; ?>
<div class="card">
  <div class="module-header">
    <div class="module-header-info">
      <h2><?= e(t('stock_transfers_title')) ?></h2>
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
  <form method="post" action="/apps/manufacturing/ledger/transfers/create" class="form-grid">
    <input type="hidden" name="csrf" value="<?= e(\App\Core\Auth::csrfToken()) ?>">
    <div class="form-field-wide">
      <label class="field-label"><?= e(t('part')) ?> *</label>
      <select name="product_id" required>
        <option value=""><?= e(t('select_part')) ?></option>
        <?php foreach (($products ?? []) as $product): ?>
          <option value="<?= (int)$product['id'] ?>"><?= e((string)$product['parts_name']) ?> (<?= e((string)$product['parts_number']) ?>)</option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="form-field">
      <label class="field-label"><?= e(t('transfer_from_location')) ?></label>
      <select name="from_location_id">
        <option value=""><?= e(t('location_unlocated')) ?></option>
        <?php foreach (($locations ?? []) as $location): ?>
          <option value="<?= (int)$location['id'] ?>"><?= e((string)$location['code']) ?> — <?= e((string)$location['name']) ?> (#<?= (int)$location['organization_id'] ?>)</option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="form-field">
      <label class="field-label"><?= e(t('transfer_to_location')) ?> *</label>
      <select name="to_location_id" required>
        <option value=""><?= e(t('select_part')) ?></option>
        <?php foreach (($locations ?? []) as $location): ?>
          <option value="<?= (int)$location['id'] ?>"><?= e((string)$location['code']) ?> — <?= e((string)$location['name']) ?> (#<?= (int)$location['organization_id'] ?>)</option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="form-field">
      <label class="field-label"><?= e(t('quantity')) ?> *</label>
      <input class="input" type="number" step="0.01" min="0.01" name="qty" required>
    </div>
    <div class="form-field">
      <label class="field-label"><?= e(t('reference_no')) ?></label>
      <input class="input" name="reference_no" maxlength="120">
    </div>
    <div class="form-actions">
      <button class="btn ok" type="submit"><?= e(t('create_transfer')) ?></button>
    </div>
  </form>
</div>
<div class="card">
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>#</th>
          <th><?= e(t('part')) ?></th>
          <th><?= e(t('transfer_from_location')) ?></th>
          <th><?= e(t('transfer_to_location')) ?></th>
          <th><?= e(t('quantity')) ?></th>
          <th><?= e(t('common.status')) ?></th>
          <th><?= e(t('actions')) ?></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach (($transfers ?? []) as $transfer): ?>
          <tr>
            <td><?= (int)$transfer['id'] ?></td>
            <td><?= e((string)($transfer['parts_name'] ?? '')) ?> (<code><?= e((string)($transfer['parts_number'] ?? '')) ?></code>)</td>
            <td><?= !empty($transfer['from_location_id']) ? e((string)($transfer['from_code'] ?? '')) : e(t('location_unlocated')) ?></td>
            <td><?= e((string)($transfer['to_code'] ?? '')) ?></td>
            <td><?= e((string)$transfer['qty']) ?></td>
            <td><?= e((string)$transfer['status']) ?></td>
            <td>
              <?php if (($transfer['status'] ?? '') === 'draft'): ?>
                <form method="post" action="/apps/manufacturing/ledger/transfers/post" style="margin:0">
                  <input type="hidden" name="csrf" value="<?= e(\App\Core\Auth::csrfToken()) ?>">
                  <input type="hidden" name="transfer_id" value="<?= (int)$transfer['id'] ?>">
                  <button class="btn ok" type="submit"><?= e(t('post_transfer')) ?></button>
                </form>
              <?php elseif (($transfer['status'] ?? '') === 'posted' && empty($transfer['reversal_of_id']) && (int)($transfer['reversal_count'] ?? 0) === 0): ?>
                <form method="post" action="/apps/manufacturing/ledger/transfers/reverse" style="margin:0">
                  <input type="hidden" name="csrf" value="<?= e(\App\Core\Auth::csrfToken()) ?>">
                  <input type="hidden" name="transfer_id" value="<?= (int)$transfer['id'] ?>">
                  <button class="btn" type="submit"><?= e(t('transfer_reverse')) ?></button>
                </form>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if (empty($transfers ?? [])): ?>
          <tr><td colspan="7" class="muted"><?= e(t('no_stock_balances_available')) ?></td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require APP_ROOT . '/public/views/layouts/admin-wrapper-close.php'; ?>
