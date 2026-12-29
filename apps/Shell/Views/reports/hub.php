<?php declare(strict_types=1); ?>
<?php
$tt = static function (string $key): string {
    return t($key);
};
?>
<?php require APP_ROOT . '/public/views/layouts/admin-wrapper-open.php'; ?>
<?php
$reportGroups = is_array($reportGroups ?? null) ? $reportGroups : [];
?>
<section class="card">
  <div class="section-head">
    <div class="ui-block">
      <h1 class="u-style-1169661891"><?= e($tt('reports.hub_title')) ?></h1>
      <div class="muted"><?= e($tt('reports.hub_description')) ?></div>
      <p class="u-mt-10"><a class="btn" href="/apps/shell/reports/build"><?= e($tt('reports.hub_open_builder')) ?></a></p>
    </div>
  </div>

  <p class="u-mt-10"><label><span class="field-label"><?= e($tt('reports.hub_search')) ?></span> <input type="search" id="reportHubSearch" placeholder="<?= e($tt('reports.hub_search_placeholder')) ?>"></label></p>

  <?php if ($reportGroups === []): ?>
    <p class="muted"><?= e($tt('reports.hub_empty')) ?></p>
  <?php endif; ?>

  <?php foreach ($reportGroups as $appLabel => $rows): ?>
    <h3 class="u-mt-10"><?= e((string)$appLabel) ?> <span class="muted">(<?= (int)count((array)$rows) ?>)</span></h3>
    <div class="table-wrap u-mt-10">
      <table class="report-hub-table">
        <thead>
          <tr>
            <th><?= e($tt('reports.hub_column_report')) ?></th>
            <th><?= e($tt('reports.hub_column_module')) ?></th>
            <th><?= e($tt('reports.hub_column_actions')) ?></th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ((array)$rows as $row): ?>
            <tr>
              <td>
                <strong><?= e((string)($row['title'] ?? '-')) ?></strong>
                <div class="muted"><?= e((string)($row['report_key'] ?? '')) ?></div>
              </td>
              <td><?= e((string)($row['module'] ?? '-')) ?></td>
              <td>
                <?php if (!empty($row['view_url'])): ?>
                  <a class="btn" href="<?= e((string)$row['view_url']) ?>"><?= e($tt('reports.action_view')) ?></a>
                <?php endif; ?>
                <?php if (!empty($row['export_url'])): ?>
                  <a class="btn" href="<?= e((string)$row['export_url']) ?>"><?= e($tt('reports.action_csv')) ?></a>
                <?php endif; ?>
                <?php if (!empty($row['print_url'])): ?>
                  <a class="btn" href="<?= e((string)$row['print_url']) ?>" target="_blank" rel="noopener"><?= e($tt('reports.action_print')) ?></a>
                <?php endif; ?>
                <?php if (!empty($row['pdf_url'])): ?>
                  <a class="btn" href="<?= e((string)$row['pdf_url']) ?>" target="_blank" rel="noopener"><?= e($tt('reports.action_pdf')) ?></a>
                <?php endif; ?>
                <?php if (!empty($row['view_url'])): ?>
                  <a class="btn" href="/apps/shell/reports/build?state_submitted=1&amp;sources%5B%5D=<?= e(urlencode((string)$row['report_key'])) ?>&amp;mode=merged"><?= e($tt('reports.hub_open_in_builder')) ?></a>
                <?php endif; ?>
                <?php if (empty($row['view_url']) && empty($row['export_url']) && empty($row['print_url']) && empty($row['pdf_url'])): ?>
                  <span class="muted">—</span>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endforeach; ?>
</section>

<script>
(function () {
  var input = document.getElementById('reportHubSearch');
  if (!input) { return; }
  input.addEventListener('input', function () {
    var q = input.value.trim().toLowerCase();
    document.querySelectorAll('.table-wrap').forEach(function (wrap) {
      var anyVisible = false;
      wrap.querySelectorAll('tbody tr').forEach(function (row) {
        var show = q === '' || row.innerText.toLowerCase().indexOf(q) !== -1;
        row.style.display = show ? '' : 'none';
        if (show) { anyVisible = true; }
      });
      wrap.style.display = anyVisible ? '' : 'none';
      var heading = wrap.previousElementSibling;
      if (heading && heading.tagName.toLowerCase() === 'h3') {
        heading.style.display = anyVisible ? '' : 'none';
      }
    });
  });
}());
</script>

<?php require APP_ROOT . '/public/views/layouts/admin-wrapper-close.php'; ?>
