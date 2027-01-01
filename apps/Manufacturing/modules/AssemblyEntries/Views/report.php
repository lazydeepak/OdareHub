<?php
$tt = static function (string $key): string {
  return t($key);
};
$fragment = !empty($fragment);
require_once APP_ROOT . '/apps/Manufacturing/Services/ModuleReportRegistryService.php';

use App\Core\DB;

$report = \Apps\Manufacturing\Services\ModuleReportRegistryService::findActiveReport('manufacturing.assembly_entries.execution');

$summary = ['entries'=>0, 'planned'=>0.0, 'completed'=>0.0, 'rejected'=>0.0];
$byStatus = [];
$recent = [];

if (is_array($report)) {
    try {
        $row = DB::fetchOne(
            "SELECT COUNT(*) AS entries,
                    COALESCE(SUM(planned_qty),0) AS planned,
                    COALESCE(SUM(completed_qty),0) AS completed,
                    COALESCE(SUM(rejected_qty),0) AS rejected
             FROM mfg_assembly_entries
             WHERE assembly_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)"
        );
        if (is_array($row)) { $summary = array_merge($summary, $row); }

        $byStatus = DB::fetchAll(
            "SELECT status, COUNT(*) AS n
             FROM mfg_assembly_entries
             WHERE assembly_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
             GROUP BY status ORDER BY n DESC"
        ) ?: [];

        $recent = DB::fetchAll(
            "SELECT ae.id, ae.assembly_date, ae.planned_qty, ae.completed_qty, ae.rejected_qty, ae.status,
                    p.parts_number, p.parts_name
             FROM mfg_assembly_entries ae
             INNER JOIN products p ON p.id = ae.product_id
             ORDER BY ae.assembly_date DESC, ae.id DESC LIMIT 25"
        ) ?: [];
    } catch (\Throwable $e) {}
}
?>
<?php if (!$fragment): ?>
<?php require APP_ROOT . '/public/views/layouts/admin-wrapper-open.php'; ?>
<?php else: ?>
<?php
require_once APP_ROOT . '/apps/Shell/Services/ThemePreferenceService.php';
$fragmentThemePreference = \Apps\Shell\Services\ThemePreferenceService::defaultPreference();
$fragmentThemeMode = \Apps\Shell\Services\ThemePreferenceService::modeFromPreference($fragmentThemePreference);
$fragmentColorStyle = \Apps\Shell\Services\ThemePreferenceService::colorStyleFromPreference($fragmentThemePreference);
$fragmentEffectiveTheme = $fragmentThemeMode === 'light' ? 'light' : 'dark';
$fragmentThemeAllowed = array_keys(\Apps\Shell\Services\ThemePreferenceService::themeChoices());
?>
<!doctype html>
<html lang="<?= e(function_exists('current_lang') ? (string)current_lang() : 'en') ?>" data-theme="<?= e($fragmentEffectiveTheme) ?>" data-theme-mode="<?= e($fragmentThemeMode) ?>" data-color-style="<?= e($fragmentColorStyle) ?>" data-theme-preference="<?= e($fragmentThemePreference) ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($tt('assembly_entries.assembly_entries_report_title')) ?></title>
<script>
(function () {
  var storageKey = 'erp-theme-preference';
  var fallbackPreference = <?= json_encode($fragmentThemePreference, JSON_UNESCAPED_SLASHES) ?>;
  var allowedPreferences = <?= json_encode($fragmentThemeAllowed, JSON_UNESCAPED_SLASHES) ?>;
  function normalizeThemePreference(value) {
    var raw = (value || '').toString().trim().toLowerCase();
    var fallbackParts = (fallbackPreference || 'system-liquid-glass').split('-');
    var fallbackStyle = fallbackParts.slice(1).join('-') || 'liquid-glass';
    if (allowedPreferences.indexOf(raw) !== -1) {
      return raw;
    }
    if (raw === 'light') return 'light-' + fallbackStyle;
    if (raw === 'dark') return 'dark-' + fallbackStyle;
    if (raw === 'system') return 'system-' + fallbackStyle;
    return fallbackPreference || 'system-liquid-glass';
  }
  function resolveSystemTheme() {
    return (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches)
      ? 'dark' : 'light';
  }
  function applyThemePreference(value) {
    var preference = normalizeThemePreference(value);
    var parts = preference.split('-');
    var mode = parts[0] === 'light' || parts[0] === 'dark' ? parts[0] : 'system';
    var colorStyle = parts.slice(1).join('-') || 'liquid-glass';
    var effectiveTheme = mode === 'system' ? resolveSystemTheme() : mode;
    document.documentElement.setAttribute('data-theme-mode', mode);
    document.documentElement.setAttribute('data-theme', effectiveTheme);
    document.documentElement.setAttribute('data-color-style', colorStyle);
    document.documentElement.setAttribute('data-theme-preference', preference);
    document.documentElement.style.colorScheme = effectiveTheme;
  }
  try {
    applyThemePreference(window.localStorage.getItem(storageKey) || fallbackPreference);
  } catch (_e) {
    applyThemePreference(fallbackPreference);
  }
})();
</script>
<?php
require_once APP_ROOT . '/apps/Shell/Services/StyleRegistryService.php';
$fragmentStyles = array_merge(
    \Apps\Shell\Services\StyleRegistryService::globals(),
    \Apps\Shell\Services\StyleRegistryService::forSurface('admin', [])
);
foreach ($fragmentStyles as $fragmentStyle) {
    $fragmentStyleUrl = (string)($fragmentStyle['url'] ?? '');
    if ($fragmentStyleUrl !== '') {
        echo '  <link rel="stylesheet" href="' . e($fragmentStyleUrl) . '?v=' . e((string)($fragmentStyle['version'] ?? '1')) . '">' . "\n";
    }
}
?>
  <link rel="stylesheet" href="/assets/branding/ipm-logo.css">
  <style>body{height:auto;min-height:0;overflow-y:auto}.card{backdrop-filter:none!important;-webkit-backdrop-filter:none!important}.report-key-value{overflow-wrap:anywhere}</style>
</head>
<body>
<?php endif; ?>

<div class="card">
  <div class="module-header">
    <div class="module-header-info">
      <h2 class="u-style-1169661891"> <?= e($tt('assembly_entries.assembly_entries_report_title')) ?> </h2>
      <div class="muted">Module-owned assembly execution snapshot (planned, completed, rejected).</div>
    </div>
    <div class="module-header-actions">
      <a class="btn" href="/assembly-entries">&larr; Assembly Entries</a>
    </div>
  </div>
</div>

<div class="card">
  <?php if (is_array($report)): ?>
    <div class="row u-style-f679ea63c2">
      <div class="ui-block">
        <div class="ui-block report-key-value"><strong><?= e($tt('assembly_entries.report_key_label')) ?>:</strong> <?= e((string)($report['report_key'] ?? '-')) ?></div>
        <div class="muted"><strong>Owner:</strong> <?= e((string)($report['owner'] ?? 'module')) ?> &middot; <strong>Scope:</strong> <?= e((string)($report['scope'] ?? '-')) ?></div>
      </div>
      <div class="ui-block"><a class="btn" href="/assembly-entries/export"> <?= e($tt('assembly_entries.open_link')) ?> </a></div>
    </div>
  <?php else: ?>
    <p class="muted u-style-1169661891"> <?= e($tt('assembly_entries.report_unavailable_message')) ?> </p>
  <?php endif; ?>
</div>

<?php if (is_array($report)): ?>
<div class="card">
  <h3 class="u-style-d462248a40"> <?= e($tt('assembly_entries.30_day_snapshot_title')) ?> </h3>
  <div class="row u-style-034ef58065">
    <div class="ui-block"><div class="muted">Entries</div><div class="u-style-b9199e22b2"><strong><?= (int)$summary['entries'] ?></strong></div></div>
    <div class="ui-block"><div class="muted">Planned</div><div class="u-style-b9199e22b2"><strong><?= number_format((float)$summary['planned']) ?></strong></div></div>
    <div class="ui-block"><div class="muted"> <?= e($tt('assembly_entries.completed_column')) ?> </div><div class="u-style-b9199e22b2"><strong><?= number_format((float)$summary['completed']) ?></strong></div></div>
    <div class="ui-block"><div class="muted"> <?= e($tt('assembly_entries.rejected_column')) ?> </div><div class="u-style-b9199e22b2"><strong><?= number_format((float)$summary['rejected']) ?></strong></div></div>
  </div>
</div>

<div class="card">
  <h3 class="u-style-d462248a40"> <?= e($tt('assembly_entries.by_status_title')) ?> </h3>
  <?php if (!$byStatus): ?><p class="muted u-style-1169661891">No recent assembly entries.</p>
  <?php else: ?>
    <div class="table-wrap"><table class="table u-style-0fd8744d8e"><thead><tr><th> <?= e($tt('common.status_label')) ?> </th><th class="u-style-54c2afb7ba"><?= e($tt('assembly_entries.count_column')) ?></th></tr></thead><tbody>
      <?php foreach ($byStatus as $r): ?>
        <tr><td><?= e((string)$r['status']) ?></td><td class="u-style-54c2afb7ba"><?= (int)$r['n'] ?></td></tr>
      <?php endforeach; ?>
    </tbody></table></div>
  <?php endif; ?>
</div>

<div class="card">
  <h3 class="u-style-d462248a40">Recent Entries</h3>
  <?php if (!$recent): ?><p class="muted u-style-1169661891">No recent entries recorded.</p>
  <?php else: ?>
    <div class="table-wrap"><table class="table">
      <thead><tr><th>#</th><th><?= e($tt('assembly_entries.date_column')) ?></th><th><?= e($tt('assembly_entries.part_column')) ?></th><th class="u-style-54c2afb7ba"> <?= e($tt('assembly_entries.planned_column')) ?> </th><th class="u-style-54c2afb7ba"> <?= e($tt('assembly_entries.completed_column')) ?> </th><th class="u-style-54c2afb7ba"> <?= e($tt('assembly_entries.rejected_column')) ?> </th><th> <?= e($tt('common.status_label')) ?> </th></tr></thead>
      <tbody>
        <?php foreach ($recent as $r): ?>
          <tr>
            <td>#<?= (int)$r['id'] ?></td>
            <td><?= e((string)$r['assembly_date']) ?></td>
            <td><?= e((string)$r['parts_number']) ?> &middot; <span class="muted"><?= e((string)$r['parts_name']) ?></span></td>
            <td class="u-style-54c2afb7ba"><?= number_format((float)$r['planned_qty']) ?></td>
            <td class="u-style-54c2afb7ba"><?= number_format((float)$r['completed_qty']) ?></td>
            <td class="u-style-54c2afb7ba"><?= number_format((float)$r['rejected_qty']) ?></td>
            <td><?= e((string)$r['status']) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table></div>
  <?php endif; ?>
</div>
<?php endif; ?>

<?php if (!$fragment): ?>
<?php require APP_ROOT . '/public/views/layouts/admin-wrapper-close.php'; ?>
<?php else: ?>
</body>
</html>
<?php endif; ?>
