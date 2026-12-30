<?php require APP_ROOT . '/public/views/layouts/admin-wrapper-open.php'; ?>
<div class="card">
  <div class="module-header">
    <div class="module-header-info">
      <h2><?= e(t('stock_counts_title')) ?></h2>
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
  <form method="post" action="/apps/manufacturing/ledger/counts/create" class="form-grid">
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
      <label class="field-label"><?= e(t('location')) ?></label>
      <select name="location_id">
        <option value=""><?= e(t('location_unlocated')) ?></option>
        <?php foreach (($locations ?? []) as $location): ?>
          <option value="<?= (int)$location['id'] ?>"><?= e((string)$location['code']) ?> — <?= e((string)$location['name']) ?> (#<?= (int)$location['organization_id'] ?>)</option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="form-field">
      <label class="field-label"><?= e(t('reference_no')) ?></label>
      <input class="input" name="reference_no" maxlength="120">
    </div>
    <div class="form-field">
      <label class="field-label"><input type="checkbox" name="is_blind" value="1"> <?= e(t('count_blind_mode')) ?></label>
    </div>
    <div class="form-actions">
      <button class="btn ok" type="submit"><?= e(t('create_count')) ?></button>
    </div>
  </form>
</div>
<div class="card">
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>#</th>
          <th><?= e(t('location_organization')) ?></th>
          <th><?= e(t('location')) ?></th>
          <th><?= e(t('common.status')) ?></th>
          <th><?= e(t('actions')) ?></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach (($counts ?? []) as $count): ?>
          <tr>
            <td><?= (int)$count['id'] ?></td>
            <td>#<?= (int)$count['organization_id'] ?></td>
            <td><?= !empty($count['location_id']) ? e((string)($count['location_code'] ?? '')) : e(t('location_unlocated')) ?></td>
            <td><?= e((string)$count['status']) ?></td>
            <td>
              <div class="row">
                <a class="btn" href="/apps/manufacturing/ledger/counts?count_id=<?= (int)$count['id'] ?>"><?= e(t('count_open')) ?></a>
                <?php
                $countActions = [
                    'draft' => [['start', 'count_start']],
                    'counting' => [['submit', 'count_submit'], ['cancel', 'count_cancel']],
                    'review' => [['approve', 'count_approve'], ['reject', 'count_reject'], ['cancel', 'count_cancel']],
                    'approved' => [['post', 'count_post']],
                ];
                foreach ((array)($countActions[$count['status'] ?? ''] ?? []) as [$action, $labelKey]): ?>
                  <form method="post" action="/apps/manufacturing/ledger/counts/<?= e($action) ?>" style="margin:0">
                    <input type="hidden" name="csrf" value="<?= e(\App\Core\Auth::csrfToken()) ?>">
                    <input type="hidden" name="count_id" value="<?= (int)$count['id'] ?>">
                    <?php if ($action === 'reject'): ?>
                      <input type="text" name="review_note" maxlength="500" placeholder="<?= e(t('count_reject_reason')) ?>">
                    <?php endif; ?>
                    <button class="btn" type="submit"><?= e(t($labelKey)) ?></button>
                  </form>
                <?php endforeach; ?>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if (empty($counts ?? [])): ?>
          <tr><td colspan="5" class="muted"><?= e(t('no_stock_balances_available')) ?></td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php if (!empty($selected_count_id)): ?>
<div class="card">
  <h3><?= e(t('stock_counts_title')) ?> #<?= (int)$selected_count_id ?></h3>
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th><?= e(t('part')) ?></th>
          <th><?= e(t('count_expected')) ?></th>
          <th><?= e(t('count_counted')) ?></th>
          <th><?= e(t('variance')) ?></th>
          <th><?= e(t('actions')) ?></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach (($lines ?? []) as $line): ?>
          <tr>
            <td><?= e((string)($line['parts_name'] ?? '')) ?> (<code><?= e((string)($line['parts_number'] ?? '')) ?></code>)</td>
            <td><?= !empty($expected_redacted) ? '—' : e((string)$line['expected_qty']) ?></td>
            <td>
              <form method="post" action="/apps/manufacturing/ledger/counts/capture" style="margin:0">
                <input type="hidden" name="csrf" value="<?= e(\App\Core\Auth::csrfToken()) ?>">
                <input type="hidden" name="count_id" value="<?= (int)$selected_count_id ?>">
                <input type="hidden" name="product_id" value="<?= (int)$line['product_id'] ?>">
                <input class="input" type="number" step="0.01" min="0" name="counted_qty" value="<?= e((string)($line['counted_qty'] ?? '')) ?>" required>
                <button class="btn" type="submit"><?= e(t('count_capture')) ?></button>
              </form>
            </td>
            <td><?= (!empty($expected_redacted) || $line['counted_qty'] === null || ($line['expected_qty'] ?? null) === null) ? '—' : e((string)round((float)$line['counted_qty'] - (float)$line['expected_qty'], 2)) ?></td>
            <td></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <form method="post" action="/apps/manufacturing/ledger/counts/capture" class="form-grid">
    <input type="hidden" name="csrf" value="<?= e(\App\Core\Auth::csrfToken()) ?>">
    <input type="hidden" name="count_id" value="<?= (int)$selected_count_id ?>">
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
      <label class="field-label"><?= e(t('count_counted')) ?> *</label>
      <input class="input" type="number" step="0.01" min="0" name="counted_qty" required>
    </div>
    <div class="form-actions">
      <button class="btn ok" type="submit"><?= e(t('count_capture')) ?></button>
    </div>
  </form>
</div>
<?php endif; ?>
<?php require APP_ROOT . '/public/views/layouts/admin-wrapper-close.php'; ?>
