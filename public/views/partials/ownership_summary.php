<?php
$ownershipSummary = is_array($ownership_summary ?? null) ? $ownership_summary : [];
$ownershipCurrent = is_array($ownershipSummary['current'] ?? null) ? $ownershipSummary['current'] : null;
$ownershipActive = is_array($ownershipSummary['active'] ?? null) ? $ownershipSummary['active'] : [];
$ownershipMetrics = is_array($ownershipSummary['metrics'] ?? null) ? $ownershipSummary['metrics'] : [];
$ownershipTitle = trim((string)($ownership_title ?? t('ops.ownership.summary_title')));

if (!function_exists('ownership_badge_tone')) {
    function ownership_badge_tone(string $state): string
    {
        $state = strtolower(trim($state));
        if ($state === 'breached' || $state === 'blocked' || $state === 'escalated') {
            return 'ownership-badge--danger';
        }
        if ($state === 'overdue' || $state === 'at_risk' || $state === 'waiting_upstream' || $state === 'waiting_downstream') {
            return 'ownership-badge--warning';
        }
        return 'ownership-badge--success';
    }
}
?>
<div class="card">
  <h3 class="ownership-title" ><?= e($ownershipTitle) ?></h3>
  <?php if (!empty($ownership_chain_note ?? '')): ?>
    <div class="muted ownership-section-note" ><?= e((string)($ownership_chain_note ?? '')) ?></div>
  <?php endif; ?>
  <?php if ($ownershipCurrent === null): ?>
    <div class="muted"><?= e(t('ops.ownership.no_active_handoff')) ?></div>
  <?php else: ?>
    <div class="row ownership-toolbar" >
      <div class="card ownership-cell" ><div class="muted ownership-text-sm" ><?= e(t('common.current_owner')) ?></div><div class="ownership-strong" ><?= e((string)($ownershipCurrent['current_owner_label'] ?? '')) ?></div></div>
      <div class="card ownership-cell" ><div class="muted ownership-text-sm" ><?= e(t('common.ownership_state')) ?></div><div class="ownership-strong" ><?= e((string)($ownershipCurrent['ownership_state_label'] ?? '')) ?></div></div>
      <div class="card ownership-cell" ><div class="muted ownership-text-sm" ><?= e(t('common.current_stage')) ?></div><div class="ownership-strong" ><?= e((string)($ownershipCurrent['stage_label'] ?? '')) ?></div></div>
      <div class="card ownership-cell" ><div class="muted ownership-text-sm" ><?= e(t('ops.ownership.waiting_stage_age')) ?></div><div class="ownership-strong" ><?= e(number_format((float)($ownershipCurrent['age_hours'] ?? 0), 2, '.', ',')) ?>h</div></div>
      <div class="card ownership-cell" ><div class="muted ownership-text-sm" ><?= e(t('common.sla')) ?></div><div><span class="ownership-badge <?= ownership_badge_tone((string)($ownershipCurrent['sla_state'] ?? 'on_track')) ?>"><?= e((string)($ownershipCurrent['sla_label'] ?? t('ops.common.state.on_track'))) ?></span></div></div>
    </div>
    <div class="muted ownership-mb-8" >
      <?= e(t('ops.ownership.last_handoff_action')) ?>: <strong><?= e((string)($ownershipCurrent['last_handoff_action'] ?? '-')) ?></strong>
      <?php if (!empty($ownershipCurrent['last_handoff_at'] ?? '')): ?> <?= e(t('ops.ownership.at')) ?> <?= e((string)$ownershipCurrent['last_handoff_at']) ?><?php endif; ?>
      <?php if (!empty($ownershipCurrent['escalation_indicator'] ?? '')): ?> | <?= e(t('ops.ownership.escalation')) ?>: <strong><?= e((string)$ownershipCurrent['escalation_indicator']) ?></strong><?php endif; ?>
    </div>
  <?php endif; ?>

  <?php if (!empty($ownershipActive)): ?>
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th><?= e(t('common.item')) ?></th>
            <th><?= e(t('common.stage')) ?></th>
            <th><?= e(t('common.owner')) ?></th>
            <th><?= e(t('common.state')) ?></th>
            <th><?= e(t('common.age')) ?></th>
            <th><?= e(t('common.sla')) ?></th>
            <th><?= e(t('common.next_owner')) ?></th>
          </tr>
        </thead>
        <tbody>
        <?php foreach ($ownershipActive as $row): ?>
          <tr>
            <td><?= e((string)($row['item_ref'] ?? '')) ?></td>
            <td><?= e((string)($row['stage_label'] ?? '')) ?></td>
            <td><?= e((string)($row['current_owner_label'] ?? '')) ?></td>
            <td><?= e((string)($row['ownership_state_label'] ?? '')) ?></td>
            <td><?= e(number_format((float)($row['age_hours'] ?? 0), 2, '.', ',')) ?>h</td>
            <td><span class="ownership-badge <?= ownership_badge_tone((string)($row['sla_state'] ?? 'on_track')) ?>"><?= e((string)($row['sla_label'] ?? t('ops.common.state.on_track'))) ?></span></td>
            <td><?= e((string)($row['next_owner_role'] ?? '-')) ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>

  <?php if (!empty($ownershipMetrics)): ?>
    <div class="muted ownership-mt-8" ><?= e(t('ops.ownership.metrics_line', ['active' => (int)($ownershipMetrics['active'] ?? 0), 'waiting' => (int)($ownershipMetrics['waiting'] ?? 0), 'blocked' => (int)($ownershipMetrics['blocked'] ?? 0), 'overdue' => (int)($ownershipMetrics['overdue'] ?? 0), 'breached' => (int)($ownershipMetrics['breached'] ?? 0)])) ?></div>
  <?php endif; ?>
</div>
