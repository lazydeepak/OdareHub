<?php require APP_ROOT . '/public/views/layouts/admin-wrapper-open.php'; ?>
<div class="card">
  <div class="module-header">
    <div class="module-header-info">
      <h2><?= e(t('transfer_documents_title')) ?></h2>
      <div class="muted"><?= e(t('stock_ledger_subtitle')) ?></div>
    </div>
    <div class="module-header-actions">
      <a class="btn" href="/apps/manufacturing/ledger"><?= e(t('back_to_ledger')) ?></a>
      <a class="btn" href="/apps/manufacturing/ledger/transfers"><?= e(t('stock_transfers_title')) ?></a>
    </div>
  </div>
</div>
<?php if (!empty($flash ?? '')): ?><div class="card notice-ok"><?= e((string)$flash) ?></div><?php endif; ?>
<?php if (!empty($error ?? '')): ?><div class="card notice-err"><?= e((string)$error) ?></div><?php endif; ?>
<div class="card">
  <form method="post" action="/apps/manufacturing/ledger/transfer-documents/create" class="form-grid">
    <input type="hidden" name="csrf" value="<?= e(\App\Core\Auth::csrfToken()) ?>">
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
      <label class="field-label"><?= e(t('reference_no')) ?></label>
      <input class="input" name="reference_no" maxlength="120">
    </div>
    <?php for ($slot = 0; $slot < 5; $slot++): ?>
      <div class="form-field">
        <label class="field-label"><?= e(t('part')) ?><?= $slot === 0 ? ' *' : '' ?></label>
        <select name="product_id[]">
          <option value=""><?= e(t('select_part')) ?></option>
          <?php foreach (($products ?? []) as $product): ?>
            <option value="<?= (int)$product['id'] ?>"><?= e((string)$product['parts_name']) ?> (<?= e((string)$product['parts_number']) ?>)</option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-field">
        <label class="field-label"><?= e(t('quantity')) ?><?= $slot === 0 ? ' *' : '' ?></label>
        <input class="input" type="number" step="0.01" min="0.01" name="qty[]">
      </div>
    <?php endfor; ?>
    <div class="form-actions">
      <button class="btn ok" type="submit"><?= e(t('create_transfer_document')) ?></button>
    </div>
  </form>
</div>
<div class="card">
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>#</th>
          <th><?= e(t('transfer_from_location')) ?></th>
          <th><?= e(t('transfer_to_location')) ?></th>
          <th><?= e(t('transfer_document_lines')) ?></th>
          <th><?= e(t('common.status')) ?></th>
          <th><?= e(t('actions')) ?></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach (($documents ?? []) as $document): ?>
          <tr>
            <td><?= (int)$document['id'] ?></td>
            <?php $isReversal = !empty($document['reversal_of_id']); ?>
            <td><?= $isReversal ? e((string)($document['to_code'] ?? '')) : (!empty($document['from_location_id']) ? e((string)($document['from_code'] ?? '')) : e(t('location_unlocated'))) ?></td>
            <td><?= $isReversal ? (!empty($document['from_location_id']) ? e((string)($document['from_code'] ?? '')) : e(t('location_unlocated'))) : e((string)($document['to_code'] ?? '')) ?><?php if ($isReversal): ?> <span class="muted">(<?= e(t('transfer_document_reverses')) ?> #<?= (int)$document['reversal_of_id'] ?>)</span><?php endif; ?></td>
            <td><?= (int)($document['line_count'] ?? 0) ?></td>
            <td><?= e((string)$document['status']) ?></td>
            <td>
              <div class="row">
                <a class="btn" href="/apps/manufacturing/ledger/transfer-documents?document_id=<?= (int)$document['id'] ?>"><?= e(t('count_open')) ?></a>
                <?php if (($document['status'] ?? '') === 'draft'): ?>
                  <form method="post" action="/apps/manufacturing/ledger/transfer-documents/post" style="margin:0">
                    <input type="hidden" name="csrf" value="<?= e(\App\Core\Auth::csrfToken()) ?>">
                    <input type="hidden" name="document_id" value="<?= (int)$document['id'] ?>">
                    <button class="btn ok" type="submit"><?= e(t('post_transfer_document')) ?></button>
                  </form>
                <?php elseif (($document['status'] ?? '') === 'posted' && empty($document['reversal_of_id']) && (int)($document['reversal_count'] ?? 0) === 0): ?>
                  <form method="post" action="/apps/manufacturing/ledger/transfer-documents/reverse" style="margin:0">
                    <input type="hidden" name="csrf" value="<?= e(\App\Core\Auth::csrfToken()) ?>">
                    <input type="hidden" name="document_id" value="<?= (int)$document['id'] ?>">
                    <button class="btn" type="submit"><?= e(t('reverse_transfer_document')) ?></button>
                  </form>
                <?php endif; ?>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if (empty($documents ?? [])): ?>
          <tr><td colspan="6" class="muted"><?= e(t('no_stock_balances_available')) ?></td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php if (!empty($selected_document_id)): ?>
<div class="card">
  <h3><?= e(t('transfer_documents_title')) ?> #<?= (int)$selected_document_id ?></h3>
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th><?= e(t('part')) ?></th>
          <th><?= e(t('quantity')) ?></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach (($lines ?? []) as $line): ?>
          <tr>
            <td><?= e((string)($line['parts_name'] ?? '')) ?> (<code><?= e((string)($line['parts_number'] ?? '')) ?></code>)</td>
            <td><?= e((string)$line['qty']) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php endif; ?>
<?php require APP_ROOT . '/public/views/layouts/admin-wrapper-close.php'; ?>
