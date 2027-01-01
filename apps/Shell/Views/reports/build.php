<?php declare(strict_types=1); ?>
<?php
$tt = static function (string $key): string {
    return t($key);
};
?>
<?php require APP_ROOT . '/public/views/layouts/admin-wrapper-open.php'; ?>
<?php
$builderSources = is_array($builderSources ?? null) ? $builderSources : [];
$state = is_array($builderState ?? null) ? $builderState : [];
$selectedKeys = is_array($state['selectedKeys'] ?? null) ? $state['selectedKeys'] : [];
$mode = (string)($state['mode'] ?? 'sections');
$layout = (string)($state['layout'] ?? 'stacked');
$sort = (string)($state['sort'] ?? '');
$sortDir = (string)($state['sort_dir'] ?? 'asc');
$globalFilters = is_array($state['globalFilters'] ?? null) ? $state['globalFilters'] : [];
$perSourceFilters = is_array($state['perSourceFilters'] ?? null) ? $state['perSourceFilters'] : [];
$merged = is_array($merged ?? null) ? $merged : null;
$pdfUrl = (string)($pdfUrl ?? '');
$csvUrl = (string)($csvUrl ?? '');
$pdfUnavailable = !empty($pdfUnavailable);
$csvRequiresMerged = !empty($csvRequiresMerged);
$csvNoData = !empty($csvNoData);
$sourceByKey = [];
foreach ($builderSources as $sourceRow) {
    $sourceByKey[(string)($sourceRow['report_key'] ?? '')] = $sourceRow;
}
$mergedCapableKeys = array_flip(\Apps\Shell\Services\ReportMergeService::providerKeys());
$selectedSources = [];
foreach ($selectedKeys as $selectedKey) {
    if (isset($sourceByKey[(string)$selectedKey])) {
        $selectedSources[] = $sourceByKey[(string)$selectedKey];
    }
}
$hasUnavailableSource = false;
foreach ($builderSources as $sourceRow) {
    if (empty($sourceRow['view_url'])) {
        $hasUnavailableSource = true;
        break;
    }
}
$selectedSummary = $selectedSources === []
    ? $tt('reports.builder_sources_none')
    : implode(', ', array_map(static fn (array $s): string => (string)($s['title'] ?? $s['report_key'] ?? ''), $selectedSources));
$anyFilterSet = false;
foreach (array_merge([$globalFilters], array_values($perSourceFilters)) as $filterSetRow) {
    foreach ((array)$filterSetRow as $filterValue) {
        if (trim((string)$filterValue) !== '') {
            $anyFilterSet = true;
            break 2;
        }
    }
}
$effectiveFor = static function (string $key) use ($perSourceFilters, $globalFilters): array {
    $own = is_array($perSourceFilters[$key] ?? null) ? $perSourceFilters[$key] : [];
    $effective = [];
    foreach (['date_from', 'date_to', 'q', 'status'] as $field) {
        $effective[$field] = trim((string)($own[$field] ?? '')) !== ''
          ? trim((string)$own[$field])
          : trim((string)($globalFilters[$field] ?? ''));
    }
    return $effective;
};
$frameUrlFor = static function (array $source, bool $preferFragment = false) use ($effectiveFor): string {
    $url = ($preferFragment && !empty($source['fragment_url']))
        ? (string)$source['fragment_url']
        : (string)($source['view_url'] ?? '');
    $effective = $effectiveFor((string)$source['report_key']);
    $params = array_filter($effective, static fn ($value): bool => $value !== '');
    // R7: destination reports read different filter vocabularies; forward common aliases.
    if (($effective['date_from'] ?? '') !== '') {
        $params['from'] = $effective['date_from'];
        $params['from_date'] = $effective['date_from'];
        $params['production_date'] = $effective['date_from'];
    }
    if (($effective['date_to'] ?? '') !== '') {
        $params['to'] = $effective['date_to'];
        $params['to_date'] = $effective['date_to'];
    }
    if (($effective['q'] ?? '') !== '') {
        $params['search'] = $effective['q'];
    }
    if ($params !== []) {
        $url .= (str_contains($url, '?') ? '&' : '?') . http_build_query($params);
    }
    return $url;
};
?>
<section class="card report-builder-root">
  <div class="section-head">
    <div class="ui-block">
      <h1 class="u-style-1169661891"><?= e($tt('reports.builder_title')) ?></h1>
      <div class="muted"><?= e($tt('reports.builder_description')) ?></div>
    </div>
  </div>

  <div class="report-builder-print-head">
    <h2><?= e($tt('reports.builder_title')) ?></h2>
    <p><?= e($tt('reports.builder_print_generated')) ?> <?= e(date('Y-m-d H:i')) ?> — <?= e(implode(', ', array_map(static fn (array $s): string => (string)($s['title'] ?? $s['report_key'] ?? ''), $selectedSources))) ?></p>
  </div>

  <?php if ($pdfUnavailable): ?>
    <p class="muted"><?= e($tt('reports.builder_pdf_unavailable')) ?></p>
  <?php endif; ?>
  <?php if ($csvRequiresMerged): ?>
    <p class="muted"><?= e($tt('reports.builder_csv_requires_merged')) ?></p>
  <?php endif; ?>
  <?php if ($csvNoData): ?>
    <p class="muted"><?= e($tt('reports.builder_csv_no_data')) ?></p>
  <?php endif; ?>

  <form method="get" action="/apps/shell/reports/build">
    <input type="hidden" name="state_submitted" value="1">
    <div class="report-builder-top">
      <details class="report-builder-sources-panel">
        <summary>
          <strong><?= e($tt('reports.builder_sources')) ?></strong>
          <span class="muted">(<?= (int)count($selectedSources) ?>) <?= e($selectedSummary) ?></span>
        </summary>
        <div class="report-builder-sources-actions">
          <button type="button" class="btn" id="reportBuilderSelectAll"><?= e($tt('reports.builder_select_all')) ?></button>
          <button type="button" class="btn" id="reportBuilderClearSelection"><?= e($tt('reports.builder_clear_selection')) ?></button>
        </div>
        <div class="report-builder-sources">
        <?php foreach ($builderSources as $source): ?>
          <label>
            <input type="checkbox" name="sources[]" value="<?= e((string)$source['report_key']) ?>"<?= in_array((string)$source['report_key'], $selectedKeys, true) ? ' checked' : '' ?><?= empty($source['view_url']) ? ' disabled' : '' ?>>
            <?= e((string)($source['title'] ?? $source['report_key'])) ?>
            <span class="report-builder-capability"><?= e($tt(isset($mergedCapableKeys[(string)$source['report_key']]) ? 'reports.builder_capability_merged' : 'reports.builder_capability_sections_only')) ?></span>
          </label>
        <?php endforeach; ?>
        </div>
        <?php if ($hasUnavailableSource): ?>
          <p class="muted"><?= e($tt('reports.builder_sources_unavailable_hint')) ?></p>
        <?php endif; ?>
      </details>
      <label>
        <?= e($tt('reports.builder_mode')) ?>
        <select name="mode">
          <option value="sections"<?= $mode === 'sections' ? ' selected' : '' ?>><?= e($tt('reports.builder_mode_sections')) ?></option>
          <option value="merged"<?= $mode === 'merged' ? ' selected' : '' ?>><?= e($tt('reports.builder_mode_merged')) ?></option>
        </select>
      </label>
      <label>
        <?= e($tt('reports.builder_view_type')) ?>
        <select name="layout">
          <?php if ($mode === 'merged'): ?>
            <option value="stacked"<?= $layout === 'stacked' ? ' selected' : '' ?>><?= e($tt('reports.builder_layout_table')) ?></option>
            <option value="chart"<?= $layout === 'chart' ? ' selected' : '' ?>><?= e($tt('reports.builder_layout_chart')) ?></option>
            <option value="cards"<?= $layout === 'cards' ? ' selected' : '' ?>><?= e($tt('reports.builder_layout_cards')) ?></option>
          <?php else: ?>
            <option value="stacked"<?= $layout === 'stacked' ? ' selected' : '' ?>><?= e($tt('reports.builder_layout_stacked')) ?></option>
            <option value="grid"<?= $layout === 'grid' ? ' selected' : '' ?>><?= e($tt('reports.builder_layout_grid')) ?></option>
          <?php endif; ?>
        </select>
      </label>
      <?php if ($mode === 'merged'): ?>
        <label>
          <?= e($tt('reports.builder_sort')) ?>
          <select name="sort">
            <option value=""><?= e($tt('reports.builder_sort_none')) ?></option>
            <?php foreach (\Apps\Shell\Services\ReportMergeService::sortOptionsFor($selectedKeys) as $sortField => $sortLabel): ?>
              <option value="<?= e($sortField) ?>"<?= $sort === $sortField ? ' selected' : '' ?>><?= e($sortLabel) ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <label>
          <?= e($tt('reports.builder_sort_direction')) ?>
          <select name="sort_dir">
            <option value="asc"<?= $sortDir === 'asc' ? ' selected' : '' ?>><?= e($tt('reports.builder_sort_asc')) ?></option>
            <option value="desc"<?= $sortDir === 'desc' ? ' selected' : '' ?>><?= e($tt('reports.builder_sort_desc')) ?></option>
          </select>
        </label>
      <?php endif; ?>
      <button type="submit" class="btn"><?= e($tt('reports.builder_apply')) ?></button>
    </div>

    <div class="report-builder-body">
      <aside class="report-builder-filters">
        <h3><?= e($tt('reports.builder_global_filters')) ?></h3>
        <label class="form-field">
          <span class="field-label"><?= e($tt('reports.builder_date_from')) ?></span>
          <input type="date" name="date_from" value="<?= e((string)($globalFilters['date_from'] ?? '')) ?>">
        </label>
        <label class="form-field">
          <span class="field-label"><?= e($tt('reports.builder_date_to')) ?></span>
          <input type="date" name="date_to" value="<?= e((string)($globalFilters['date_to'] ?? '')) ?>">
        </label>
        <label class="form-field">
          <span class="field-label"><?= e($tt('reports.builder_search')) ?></span>
          <input type="search" name="q" value="<?= e((string)($globalFilters['q'] ?? '')) ?>">
        </label>
        <label class="form-field">
          <span class="field-label"><?= e($tt('reports.builder_status')) ?></span>
          <input type="text" name="status" value="<?= e((string)($globalFilters['status'] ?? '')) ?>">
        </label>
        <p class="muted"><?= e($tt('reports.builder_forward_note')) ?></p>

        <?php $filterGroupIndex = 0; ?>
        <?php foreach ($selectedSources as $source): ?>
          <?php $sourceKey = (string)$source['report_key'];
            $own = is_array($perSourceFilters[$sourceKey] ?? null) ? $perSourceFilters[$sourceKey] : []; ?>
          <details class="report-builder-filter-group"<?= $filterGroupIndex === 0 ? ' open' : '' ?>>
            <summary><?= e((string)($source['title'] ?? $sourceKey)) ?></summary>
            <label class="form-field">
              <span class="field-label"><?= e($tt('reports.builder_date_from')) ?></span>
              <input type="date" name="f[<?= e($sourceKey) ?>][date_from]" value="<?= e((string)($own['date_from'] ?? '')) ?>">
            </label>
            <label class="form-field">
              <span class="field-label"><?= e($tt('reports.builder_date_to')) ?></span>
              <input type="date" name="f[<?= e($sourceKey) ?>][date_to]" value="<?= e((string)($own['date_to'] ?? '')) ?>">
            </label>
            <label class="form-field">
              <span class="field-label"><?= e($tt('reports.builder_search')) ?></span>
              <input type="search" name="f[<?= e($sourceKey) ?>][q]" value="<?= e((string)($own['q'] ?? '')) ?>">
            </label>
            <label class="form-field">
              <span class="field-label"><?= e($tt('reports.builder_status')) ?></span>
              <input type="text" name="f[<?= e($sourceKey) ?>][status]" value="<?= e((string)($own['status'] ?? '')) ?>">
            </label>
          </details>
          <?php $filterGroupIndex++; ?>
        <?php endforeach; ?>

        <label class="form-field">
          <span class="field-label"><?= e($tt('reports.builder_preset_name')) ?></span>
          <input type="text" id="reportPresetName" placeholder="">
        </label>
        <button type="button" class="btn" id="reportPresetSave"><?= e($tt('reports.builder_preset_save')) ?></button>
        <label class="form-field">
          <span class="field-label"><?= e($tt('reports.builder_presets')) ?></span>
          <select id="reportPresetList"></select>
        </label>
        <button type="button" class="btn" id="reportPresetApply"><?= e($tt('reports.builder_preset_apply')) ?></button>
        <button type="button" class="btn" id="reportBuilderPrint"><?= e($tt('reports.builder_print_save')) ?></button>
        <button type="button" class="btn" id="reportBuilderCopyLink"><?= e($tt('reports.builder_copy_link')) ?></button>
      </aside>
      <main class="report-builder-main<?= ($mode === 'sections' && $layout === 'grid') ? ' report-builder-main--grid' : '' ?>">
        <div class="report-builder-main-actions">
          <button type="button" class="btn" id="reportBuilderPrintMain"><?= e($tt('reports.builder_print_save')) ?></button>
          <?php if ($pdfUrl !== ''): ?>
            <a class="btn" href="<?= e($pdfUrl) ?>" target="_blank" rel="noopener"><?= e($tt('reports.builder_pdf_save')) ?></a>
          <?php endif; ?>
          <?php if ($mode === 'merged' && $csvUrl !== ''): ?>
            <a class="btn" href="<?= e($csvUrl) ?>"><?= e($tt('reports.builder_csv_save')) ?></a>
          <?php endif; ?>
        </div>
        <?php if ($mode === 'merged' && is_array($merged)): ?>
          <?php if (!empty($merged['notices']) || !empty($merged['unmapped'])): ?>
            <p class="muted"><?= e($tt('reports.builder_merged_notice_partial')) ?></p>
          <?php endif; ?>
          <?php $mergedFailedTitles = [];
            foreach ((array)($merged['notices'] ?? []) as $mergedNotice) {
                if (str_starts_with((string)$mergedNotice, 'provider_failed:')) {
                    $failedKey = substr((string)$mergedNotice, strlen('provider_failed:'));
                    $mergedFailedTitles[] = (string)($sourceByKey[$failedKey]['title'] ?? $failedKey);
                }
            } ?>
          <?php if ($mergedFailedTitles !== []): ?>
            <p class="muted"><?= e($tt('reports.builder_merged_failed_sources')) ?>: <?= e(implode(', ', $mergedFailedTitles)) ?></p>
          <?php endif; ?>
          <?php $mergedEmptyTitles = [];
            foreach ((array)($merged['emptySources'] ?? []) as $emptyKey) {
                $mergedEmptyTitles[] = (string)($sourceByKey[(string)$emptyKey]['title'] ?? $emptyKey);
            } ?>
          <?php if ($mergedEmptyTitles !== []): ?>
            <p class="muted"><?= e($tt('reports.builder_merged_empty_sources')) ?>: <?= e(implode(', ', $mergedEmptyTitles)) ?></p>
          <?php endif; ?>
          <?php $unsupportedLabels = [];
            foreach ((array)($merged['unsupportedFilters'] ?? []) as $unsupportedEntry) {
                $unsupportedKey = (string)($unsupportedEntry['key'] ?? '');
                $unsupportedField = (string)($unsupportedEntry['field'] ?? '');
                $fieldLabel = $unsupportedField === 'date'
                    ? $tt('reports.builder_filter_date')
                    : ($unsupportedField === 'status' ? $tt('reports.builder_status') : $tt('reports.builder_search'));
                $unsupportedLabels[] = (string)($sourceByKey[$unsupportedKey]['title'] ?? $unsupportedKey) . ' (' . $fieldLabel . ')';
            } ?>
          <?php if ($unsupportedLabels !== []): ?>
            <p class="muted"><?= e($tt('reports.builder_unsupported_filters')) ?>: <?= e(implode(', ', $unsupportedLabels)) ?></p>
          <?php endif; ?>
          <?php if (!empty($merged['sortNotice'])): ?>
            <p class="muted"><?= e($tt('reports.builder_sort_unsupported')) ?></p>
          <?php endif; ?>
          <?php if ($layout === 'chart' && !empty($merged['chartSeries']) && is_array($merged['chartSeries'])): ?>
            <?php $chartFmt = static fn (float $v): string => $v == floor($v) ? number_format($v, 0) : number_format($v, 2); ?>
            <?php foreach ($merged['chartSeries'] as $chartTitle => $chartPoints): ?>
              <?php $chartMax = 0.0;
                foreach ((array)$chartPoints as $chartPoint) {
                    $chartMax = max($chartMax, (float)($chartPoint['value'] ?? 0));
                } ?>
              <section>
                <h3><?= e((string)$chartTitle) ?></h3>
                <?php if ($chartMax > 0): ?>
                  <p class="muted"><?= e($tt('reports.builder_chart_max')) ?> <?= $chartFmt($chartMax) ?></p>
                <?php endif; ?>
                <?php if ($chartMax <= 0): ?>
                  <p class="muted"><?= e($tt('reports.builder_chart_all_zero')) ?></p>
                <?php endif; ?>
                <?php foreach ((array)$chartPoints as $chartPoint): ?>
                  <?php $chartWidth = $chartMax > 0 ? round(((float)$chartPoint['value'] / $chartMax) * 100, 1) : 0.0; ?>
                  <div class="report-builder-chart-row">
                    <span class="report-builder-chart-label"><?= e((string)($chartPoint['label'] ?? '')) ?></span>
                    <span class="report-builder-chart-track"><progress class="report-builder-chart-bar" value="<?= e((string)$chartWidth) ?>" max="100" aria-label="<?= e((string)($chartPoint['label'] ?? '')) ?>: <?= $chartFmt((float)($chartPoint['value'] ?? 0)) ?>"><?= e((string)$chartWidth) ?>%</progress></span>
                    <span><?= $chartFmt((float)($chartPoint['value'] ?? 0)) ?></span>
                  </div>
                <?php endforeach; ?>
              </section>
            <?php endforeach; ?>
          <?php elseif ($layout === 'cards' && !empty($merged['rows'])): ?>
            <?php $mergedColumnKeys = array_keys((array)($merged['columns'] ?? []));
              $mergedVisibleKeys = array_values(array_slice($mergedColumnKeys, 1)); ?>
            <div class="report-builder-cards">
              <?php foreach ((array)$merged['rows'] as $mergedRow): ?>
                <article class="report-builder-card">
                  <h3><?= e((string)($mergedRow['__source'] ?? '')) ?></h3>
                  <dl>
                    <?php foreach ($mergedVisibleKeys as $columnKey): ?>
                      <?php $cardValue = $mergedRow[$columnKey] ?? '';
                        if (is_scalar($cardValue) && (string)$cardValue !== ''): ?>
                        <div><dt><?= e((string)($merged['columns'][$columnKey] ?? $columnKey)) ?></dt><dd><?= e((string)$cardValue) ?></dd></div>
                      <?php endif; ?>
                    <?php endforeach; ?>
                  </dl>
                </article>
              <?php endforeach; ?>
            </div>
          <?php elseif (!empty($merged['rows'])): ?>
            <div class="report-builder-merged-wrap">
              <table>
                <caption><?= e($tt('reports.builder_merged_caption')) ?></caption>
                <thead>
                  <tr>
                    <?php foreach ((array)($merged['columns'] ?? []) as $columnKey => $label): ?>
                      <th scope="col"><?= e($columnKey === '__source' ? $tt('reports.builder_source_column') : (string)$label) ?></th>
                    <?php endforeach; ?>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ((array)$merged['rows'] as $mergedRow): ?>
                    <tr>
                      <?php foreach (array_keys((array)($merged['columns'] ?? [])) as $columnKey): ?>
                        <td><?= e(is_scalar($mergedRow[$columnKey] ?? '') ? (string)($mergedRow[$columnKey] ?? '') : '') ?></td>
                      <?php endforeach; ?>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?php else: ?>
            <p class="muted"><?= e($tt('reports.builder_merged_no_rows')) ?></p>
          <?php endif; ?>
          <?php if (!empty($merged['truncated'])): ?>
            <p class="muted"><?= e($tt('reports.builder_merged_truncated')) ?></p>
          <?php endif; ?>
          <?php foreach ($selectedSources as $source): ?>
            <?php if (!in_array((string)$source['report_key'], \Apps\Shell\Services\ReportMergeService::providerKeys(), true)): ?>
              <section>
                <div class="report-builder-section-head">
                  <h3><?= e((string)($source['title'] ?? $source['report_key'])) ?></h3>
                  <a class="btn" href="<?= e($frameUrlFor($source)) ?>" target="_blank" rel="noopener"><?= e($tt('reports.action_view')) ?></a>
                </div>
                <iframe class="report-builder-frame" src="<?= e($frameUrlFor($source, true)) ?>" loading="lazy" title="<?= e((string)($source['title'] ?? $source['report_key'])) ?>"></iframe>
              </section>
            <?php endif; ?>
          <?php endforeach; ?>
        <?php else: ?>
          <?php if ($anyFilterSet): ?>
            <p class="muted"><?= e($tt('reports.builder_sections_filter_note')) ?></p>
          <?php endif; ?>
          <?php if ($selectedSources === []): ?>
            <p class="muted"><?= e($tt('reports.builder_empty')) ?></p>
            <p><a class="btn" href="/apps/shell/reports/build"><?= e($tt('reports.builder_empty_defaults')) ?></a></p>
          <?php endif; ?>
          <?php foreach ($selectedSources as $source): ?>
            <section>
              <div class="report-builder-section-head">
                <h3><?= e((string)($source['title'] ?? $source['report_key'])) ?></h3>
                <a class="btn" href="<?= e($frameUrlFor($source)) ?>" target="_blank" rel="noopener"><?= e($tt('reports.action_view')) ?></a>
              </div>
              <iframe class="report-builder-frame" src="<?= e($frameUrlFor($source, true)) ?>" loading="lazy" title="<?= e((string)($source['title'] ?? $source['report_key'])) ?>"></iframe>
            </section>
          <?php endforeach; ?>
        <?php endif; ?>
      </main>

    </div>
  </form>
</section>

<script>
(function () {
  var frames = Array.prototype.slice.call(document.querySelectorAll('.report-builder-frame'));
  function resize(frame) {
    try {
      var doc = frame.contentDocument;
      if (doc && doc.documentElement) {
        frame.style.height = Math.min(Math.max(320, doc.documentElement.scrollHeight), Math.max(320, Math.round(window.innerHeight * 0.85))) + 'px';
      }
    } catch (e) { /* cross-origin or detached frame: keep CSS height */ }
  }
  frames.forEach(function (frame) {
    frame.addEventListener('load', function () { resize(frame); });
    resize(frame);
  });
  window.addEventListener('beforeprint', function () {
    frames.forEach(function (frame) {
      try {
        var doc = frame.contentDocument;
        if (doc && doc.documentElement) {
          frame.style.height = doc.documentElement.scrollHeight + 'px';
        }
      } catch (e) { /* keep screen height */ }
    });
  });
  function pairDateInputs(fromInput, toInput) {
    if (!fromInput || !toInput) { return; }
    var syncMin = function () { if (fromInput.value) { toInput.min = fromInput.value; } };
    fromInput.addEventListener('change', syncMin);
    syncMin();
  }
  pairDateInputs(document.querySelector('input[name="date_from"]'), document.querySelector('input[name="date_to"]'));
  document.querySelectorAll('.report-builder-filter-group').forEach(function (group) {
    pairDateInputs(
      group.querySelector('input[name$="[date_from]"]'),
      group.querySelector('input[name$="[date_to]"]')
    );
  });
  var selectAllButton = document.getElementById('reportBuilderSelectAll');
  if (selectAllButton) {
    selectAllButton.addEventListener('click', function () {
      document.querySelectorAll('.report-builder-sources input[type="checkbox"]:not(:disabled)').forEach(function (box) { box.checked = true; });
    });
  }
  var clearButton = document.getElementById('reportBuilderClearSelection');
  if (clearButton) {
    clearButton.addEventListener('click', function () {
      document.querySelectorAll('.report-builder-sources input[type="checkbox"]').forEach(function (box) { box.checked = false; });
    });
  }
  var copyButton = document.getElementById('reportBuilderCopyLink');
  if (copyButton) {
    copyButton.addEventListener('click', function () {
      var finish = function () {
        copyButton.disabled = true;
        setTimeout(function () { copyButton.disabled = false; }, 1200);
      };
      if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(window.location.href).then(finish, function () {
          var area = document.createElement('textarea');
          area.value = window.location.href;
          document.body.appendChild(area);
          area.select();
          try { document.execCommand('copy'); } catch (e) { /* clipboard unavailable in this context */ }
          document.body.removeChild(area);
          finish();
        });
      } else {
        finish();
      }
    });
  }
  var builderForm = document.querySelector('form[action="/apps/shell/reports/build"]');
  if (builderForm) {
    builderForm.addEventListener('submit', function () {
      var mainArea = document.querySelector('.report-builder-main');
      if (mainArea) { mainArea.setAttribute('aria-busy', 'true'); }
      builderForm.querySelectorAll('button[type="submit"]').forEach(function (button) { button.disabled = true; });
    });
  }
  ['reportBuilderPrint', 'reportBuilderPrintMain'].forEach(function (id) {
    var printButton = document.getElementById(id);
    if (printButton) {
      printButton.addEventListener('click', function () { window.print(); });
    }
  });
  var presetKey = 'odarehub.reportBuilderPresets.v1';
  function loadPresets() {
    try { return JSON.parse(localStorage.getItem(presetKey) || '{}') || {}; } catch (e) { return {}; }
  }
  function renderPresetList() {
    var select = document.getElementById('reportPresetList');
    if (!select) { return; }
    select.innerHTML = '';
    Object.keys(loadPresets()).forEach(function (name) {
      var option = document.createElement('option');
      option.value = name;
      option.textContent = name;
      select.appendChild(option);
    });
  }
  var saveButton = document.getElementById('reportPresetSave');
  if (saveButton) {
    saveButton.addEventListener('click', function () {
      var nameInput = document.getElementById('reportPresetName');
      var name = nameInput ? nameInput.value.trim().slice(0, 60) : '';
      if (!name) { return; }
      var presets = loadPresets();
      if (!Object.prototype.hasOwnProperty.call(presets, name)) {
        var presetNames = Object.keys(presets);
        while (presetNames.length >= 20) { delete presets[presetNames.shift()]; }
      }
      presets[name] = window.location.search.replace(/^\?/, '');
      try { localStorage.setItem(presetKey, JSON.stringify(presets)); } catch (e) {}
      renderPresetList();
    });
  }
  var applyButton = document.getElementById('reportPresetApply');
  if (applyButton) {
    applyButton.addEventListener('click', function () {
      var select = document.getElementById('reportPresetList');
      var presets = loadPresets();
      var query = select ? presets[select.value] : null;
      if (query) {
        var params = new URLSearchParams(query);
        var kept = new URLSearchParams();
        ['state_submitted', 'mode', 'layout', 'sort', 'sort_dir', 'date_from', 'date_to', 'q', 'status'].forEach(function (key) {
          if (params.has(key) && params.get(key) !== '') { kept.set(key, params.get(key)); }
        });
        params.getAll('sources[]').forEach(function (value) { if (value !== '') { kept.append('sources[]', value); } });
        params.forEach(function (value, key) {
          if (value !== '' && /^f\[[^\]]+\]\[(date_from|date_to|q|status)\]$/.test(key)) { kept.set(key, value); }
        });
        window.location.href = '/apps/shell/reports/build?' + kept.toString();
      }
    });
  }
  renderPresetList();
}());
</script>

<?php require APP_ROOT . '/public/views/layouts/admin-wrapper-close.php'; ?>
