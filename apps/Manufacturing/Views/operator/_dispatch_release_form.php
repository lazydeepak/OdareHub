<?php
$exactReleaseActions = array_map('strval', (array)($exactDispatchRow['release_actions'] ?? []));
$releaseUsername = (string)($data['username'] ?? '');
$releaseCsrf = (string)($release_csrf ?? '');
?>
<?php if ($exactReleaseActions !== []): ?>
    <form method="post" action="/u/<?php echo urlencode($releaseUsername); ?>/dispatch/release" class="u-inline-form">
        <input type="hidden" name="csrf" value="<?php echo htmlspecialchars($releaseCsrf); ?>">
        <input type="hidden" name="dispatch_entry_id" value="<?php echo (int)($exactDispatchRow['id'] ?? 0); ?>">
        <input type="hidden" name="expected_status" value="<?php echo htmlspecialchars((string)($exactDispatchRow['dispatch_status'] ?? '')); ?>">
        <select name="action">
            <?php foreach ($exactReleaseActions as $exactReleaseAction): ?>
                <option value="<?php echo htmlspecialchars($exactReleaseAction); ?>"><?php echo htmlspecialchars(t('dispatch_entries.release_action.' . $exactReleaseAction)); ?></option>
            <?php endforeach; ?>
        </select>
        <input type="text" name="reason" placeholder="<?php echo htmlspecialchars(t('dispatch_entries.release_reason')); ?>">
        <button class="btn" type="submit"><?php echo htmlspecialchars(t('operator.dispatch.release.submit')); ?></button>
    </form>
<?php endif; ?>
