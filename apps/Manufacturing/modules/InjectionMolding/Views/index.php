<?php require APP_ROOT . '/public/views/layouts/admin-wrapper-open.php'; ?>
<?php
$context = $context ?? null;
$molds = is_array($molds ?? null) ? $molds : [];
$page = is_array($page ?? null) ? $page : ['rows' => []];
$rows = is_array($page['rows'] ?? null) ? $page['rows'] : [];
$orgId = $context ? (int)$context->organizationId() : 0;
$moldId = (int)($mold_id ?? 0);
$unavailable = !$context || empty($mutation_enabled);
?>
<div class="card">
  <div class="module-header">
    <div class="module-header-info">
      <h2><?= e(t('module.injection_molding.title')) ?></h2>
      <div class="muted"><?= e(t('module.injection_molding.subtitle')) ?></div>
    </div>
    <?php if ($context && !empty($mutation_enabled)): ?>
      <div class="module-header-actions">
        <a class="btn ok" href="/apps/manufacturing/injection-molding/revisions/new?organization_id=<?= $orgId ?>"><?= e(t('module.injection_molding.create')) ?></a>
      </div>
    <?php endif; ?>
  </div>
</div>
<?php if (!empty($flash ?? '')): ?><div class="card notice-ok"><?= e(t((string)$flash)) ?></div><?php endif; ?>
<?php if (!empty($error ?? '')): ?><div class="card notice-err"><?= e(t((string)$error)) ?></div><?php endif; ?>

<div class="card">
  <?php if (!$context): ?>
    <div class="notice-err"><?= e(t('module.injection_molding.organization_required')) ?></div>
  <?php elseif (empty($mutation_enabled)): ?>
    <div class="notice-err"><?= e(t('module.injection_molding.unavailable')) ?></div>
    <p class="muted"><?= e(t('module.injection_molding.inactive_detail')) ?></p>
    <form method="get" action="/apps/manufacturing/injection-molding/revisions" class="row">
      <input type="hidden" name="organization_id" value="<?= $orgId ?>">
      <label><?= e(t('module.injection_molding.mold')) ?>
        <select name="mold_id">
          <option value="0"><?= e(t('module.injection_molding.select_mold')) ?></option>
          <?php foreach ($molds as $mold): ?>
            <option value="<?= (int)$mold['id'] ?>"<?= (int)$mold['id'] === $moldId ? ' selected' : '' ?>>
              <?= e((string)$mold['mold_code']) ?> — <?= e((string)$mold['mold_name']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </label>
      <button class="btn" type="submit"><?= e(t('common.open_action')) ?></button>
    </form>
  <?php else: ?>
    <form method="get" action="/apps/manufacturing/injection-molding/revisions" class="row">
      <input type="hidden" name="organization_id" value="<?= $orgId ?>">
      <label><?= e(t('module.injection_molding.mold')) ?>
        <select name="mold_id">
          <option value="0"><?= e(t('module.injection_molding.select_mold')) ?></option>
          <?php foreach ($molds as $mold): ?>
            <option value="<?= (int)$mold['id'] ?>"<?= (int)$mold['id'] === $moldId ? ' selected' : '' ?>>
              <?= e((string)$mold['mold_code']) ?> — <?= e((string)$mold['mold_name']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </label>
      <button class="btn" type="submit"><?= e(t('common.open_action')) ?></button>
    </form>
  <?php endif; ?>
</div>

<?php if ($context && $moldId > 0): ?>
  <div class="card">
    <h3><?= e(t('module.injection_molding.revisions')) ?></h3>
    <div class="table-wrap">
      <table>
        <thead><tr>
          <th><?= e(t('module.injection_molding.revision_no')) ?></th>
          <th><?= e(t('common.status_label')) ?></th>
          <th><?= e(t('module.injection_molding.cavity_count')) ?></th>
          <th><?= e(t('module.injection_molding.machine')) ?></th>
          <th><?= e(t('module.injection_molding.updated_at')) ?></th>
          <th><?= e(t('common.open_action')) ?></th>
        </tr></thead>
        <tbody>
        <?php foreach ($rows as $row): ?>
          <tr>
            <td><?= (int)$row['revision_no'] ?></td>
            <td>
              <?= e(t('module.injection_molding.status_' . (string)$row['status'])) ?>
              <?php if ((string)$row['status'] === 'released'): ?>
                <span class="muted">(<?= e(t('module.injection_molding.current_release')) ?>)</span>
              <?php endif; ?>
            </td>
            <td><?= e((string)($row['cavity_count'] ?? t('module.injection_molding.not_available'))) ?></td>
            <td><?= e(trim((string)($row['preferred_machine_group'] ?? '') . ' ' . (string)($row['preferred_machine_type'] ?? '')) ?: t('module.injection_molding.not_available')) ?></td>
            <td><?= e((string)($row['updated_at'] ?? t('module.injection_molding.not_available'))) ?></td>
            <td>
              <?php if ((string)$row['status'] === 'draft'): ?>
                <?php if (!empty($mutation_enabled)): ?>
                  <a class="btn" href="/apps/manufacturing/injection-molding/revisions/edit?organization_id=<?= $orgId ?>&mold_id=<?= (int)$row['mold_id'] ?>&revision_id=<?= (int)$row['revision_id'] ?>"><?= e(t('module.injection_molding.edit')) ?></a>
                  <form method="post" action="/apps/manufacturing/injection-molding/revisions/release" onsubmit="return confirm('<?= e(t('module.injection_molding.release_confirm')) ?>');">
                    <input type="hidden" name="csrf" value="<?= e(\App\Core\Auth::csrfToken()) ?>">
                    <input type="hidden" name="organization_id" value="<?= $orgId ?>">
                    <input type="hidden" name="mold_id" value="<?= (int)$row['mold_id'] ?>">
                    <input type="hidden" name="revision_id" value="<?= (int)$row['revision_id'] ?>">
                    <button class="btn ok" type="submit"><?= e(t('module.injection_molding.release')) ?></button>
                  </form>
                <?php endif; ?>
              <?php elseif ((string)$row['status'] === 'superseded'): ?>
                <?php if (!empty($mutation_enabled)): ?>
                  <form method="post" action="/apps/manufacturing/injection-molding/revisions/archive" onsubmit="return confirm('<?= e(t('module.injection_molding.archive_confirm')) ?>');">
                    <input type="hidden" name="csrf" value="<?= e(\App\Core\Auth::csrfToken()) ?>">
                    <input type="hidden" name="organization_id" value="<?= $orgId ?>">
                    <input type="hidden" name="mold_id" value="<?= (int)$row['mold_id'] ?>">
                    <input type="hidden" name="revision_id" value="<?= (int)$row['revision_id'] ?>">
                    <button class="btn" type="submit"><?= e(t('module.injection_molding.archive')) ?></button>
                  </form>
                <?php else: ?>
                  <span class="muted"><?= e(t('module.injection_molding.historical')) ?></span>
                <?php endif; ?>
              <?php elseif ((string)$row['status'] === 'archived'): ?>
                <span class="muted"><?= e(t('module.injection_molding.terminal_state')) ?></span>
              <?php else: ?>
                <span class="muted"><?= e(t('module.injection_molding.read_only_state')) ?></span>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if ($rows === []): ?><tr><td colspan="6" class="muted"><?= e(t('module.injection_molding.none')) ?></td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
<?php endif; ?>
<?php require APP_ROOT . '/public/views/layouts/admin-wrapper-close.php'; ?>
