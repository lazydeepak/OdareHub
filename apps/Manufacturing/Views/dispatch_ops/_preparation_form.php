<?php
$form = is_array($form ?? null) ? $form : [];
$entries = is_array($entries ?? null) ? $entries : [];
$canSave = !empty($canSave);
$dispatchEntryFormId = (int)($form['dispatch_entry_id'] ?? 0);
$csrfValue = (string)($csrf ?? \App\Core\Auth::csrfToken());
?>
<div class="card">
  <div class="section-head"><h2><?= e((string)t('mfg.dsp.action.prep_form')) ?></h2></div>
  <form method="post" action="/apps/manufacturing/dispatch-ops/preparation" class="mfg-filter-row">
    <input type="hidden" name="csrf" value="<?= e($csrfValue) ?>">
    <?php if ($dispatchEntryFormId > 0): ?><input type="hidden" name="dispatch_entry_id" value="<?= $dispatchEntryFormId ?>"><?php endif; ?>
    <div class="ui-block">
      <label class="muted mfg-filter-label"><?= e((string)t('mfg.dsp.col.production_entry')) ?> *</label>
      <select name="production_entry_id" required>
        <option value=""><?= e((string)t('mfg.dsp.preparation.select_entry')) ?></option>
        <?php foreach ($entries as $entryRow): ?>
          <option value="<?= (int)($entryRow['id'] ?? 0) ?>" <?= ((int)($form['production_entry_id'] ?? 0) === (int)($entryRow['id'] ?? 0)) ? 'selected' : '' ?>>
            #<?= (int)($entryRow['id'] ?? 0) ?> · <?= e((string)($entryRow['production_date'] ?? '')) ?> · <?= e((string)($entryRow['status'] ?? '')) ?> · org #<?= (int)($entryRow['organization_id'] ?? 0) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>
    <?php
    $existingQcId = (int)($form['qc_entry_id'] ?? 0);
    $qcOptionRows = is_array($qc_options ?? null) ? $qc_options : [];
    $canViewQc = !empty($can_view_qc);
    $qcOptionIds = array_map(static fn($row): int => (int)($row['id'] ?? 0), $qcOptionRows);
    ?>
    <div class="ui-block">
      <label class="muted mfg-filter-label"><?= e((string)t('mfg.dsp.preparation.qc_label')) ?></label>
      <?php if (!$canViewQc): ?>
        <span class="muted"><?= e((string)t('mfg.dsp.preparation.qc_unavailable')) ?></span>
      <?php elseif ($existingQcId > 0 && !in_array($existingQcId, $qcOptionIds, true)): ?>
        <span class="muted"><?= e((string)t('mfg.dsp.preparation.qc_preserved')) ?></span>
      <?php elseif ($qcOptionRows !== [] || $existingQcId > 0): ?>
        <select class="u-style-81a7ab4e7d" name="qc_entry_id">
          <option value=""><?= e((string)t('mfg.dsp.preparation.qc_none')) ?></option>
          <?php foreach ($qcOptionRows as $qcOption): ?>
            <option value="<?= (int)($qcOption['id'] ?? 0) ?>" <?= ((int)($qcOption['id'] ?? 0) === $existingQcId) ? 'selected' : '' ?>>
              #<?= (int)($qcOption['id'] ?? 0) ?> · <?= e((string)($qcOption['qc_type'] ?? '')) ?> · <?= e((string)($qcOption['status'] ?? '')) ?> · <?= e((string)($qcOption['pass_qty'] ?? '')) ?>
            </option>
          <?php endforeach; ?>
        </select>
      <?php else: ?>
        <span class="muted"><?= e((string)t('mfg.dsp.preparation.qc_no_evidence')) ?></span>
      <?php endif; ?>
    </div>
    <div class="ui-block">
      <label class="muted mfg-filter-label"><?= e((string)t('common.date')) ?></label>
      <input class="input" type="date" name="dispatch_date" value="<?= e((string)($form['dispatch_date'] ?? date('Y-m-d'))) ?>" required>
    </div>
    <div class="ui-block">
      <label class="muted mfg-filter-label"><?= e((string)t('mfg.dsp.col.qty')) ?></label>
      <input class="input" type="number" step="0.01" min="0" name="dispatchable_qty" value="<?= e((string)($form['dispatchable_qty'] ?? '0')) ?>" required>
    </div>
    <div class="ui-block">
      <label class="muted mfg-filter-label"><?= e((string)t('mfg.dsp.col.cases')) ?></label>
      <input class="input" type="number" min="0" name="cases_count" value="<?= (int)($form['cases_count'] ?? 0) ?>">
    </div>
    <div class="ui-block">
      <label class="muted mfg-filter-label"><?= e((string)t('mfg.dsp.col.pallets')) ?></label>
      <input class="input" type="number" min="0" name="pallets_count" value="<?= (int)($form['pallets_count'] ?? 0) ?>">
    </div>
    <div class="ui-block">
      <label class="muted mfg-filter-label"><?= e((string)t('common.destination')) ?></label>
      <input class="input" type="text" name="destination" value="<?= e((string)($form['destination'] ?? '')) ?>">
    </div>
    <div class="dem-filter-col dem-filter-col-wide">
      <label class="muted mfg-filter-label"><?= e((string)t('common.note')) ?></label>
      <textarea name="note"><?= e((string)($form['note'] ?? '')) ?></textarea>
    </div>
    <div class="row">
      <button class="btn ok" type="submit" <?= $canSave ? '' : 'disabled' ?>><?= $dispatchEntryFormId > 0 ? e((string)t('common.update')) : e((string)t('mfg.dsp.action.prepare')) ?></button>
      <a class="btn" href="/apps/manufacturing/dispatch-ops"><?= e((string)t('common.back')) ?></a>
    </div>
  </form>
  <?php if (!$canSave): ?>
    <div class="muted u-style-8a77e5a311"><?= e((string)t('mfg.dsp.readonly_note')) ?></div>
  <?php endif; ?>
</div>
