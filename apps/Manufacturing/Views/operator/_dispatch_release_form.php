<?php
$exactReleaseActions = array_map('strval', (array)($exactDispatchRow['release_actions'] ?? []));
?>
<?php if ($exactReleaseActions !== []): ?>
    <p class="u-muted-compact"><?php echo htmlspecialchars($this->tr('operator.dispatch_adapter.unavailable_action', 'This action is not available from this workspace.')); ?></p>
<?php endif; ?>
