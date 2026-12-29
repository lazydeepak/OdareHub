<?php
declare(strict_types=1);

namespace Apps\Shell\Composers;

final class OperatorSidebarComposer
{
    /**
     * Render the operator sidebar with collapsible section groups.
     *
     * Sections arrive grouped (title + items); each title becomes a
     * toggle button (aria-expanded) controlling its items wrapper.
     * Server renders every group expanded (no-JS safe); the inline
     * script then applies persisted localStorage fold state, except the
     * group containing the active route which is force-opened on load
     * (manual toggles afterwards are always honored and persisted).
     * Collapsed-icon sidebar mode force-shows items via CSS, so folding
     * never hides icon navigation. Links, routes, badges, and upstream
     * ACL shaping are unchanged — presentation only.
     *
     * @param array<string,mixed> $data
     */
    public static function render(array $data): string
    {
        $activeRoute = (string)($data['sidebar_active_route'] ?? '');
        $sections = is_array($data['contextual_sidebar']['sections'] ?? null)
            ? $data['contextual_sidebar']['sections']
            : [];
        $appLabel = (string)($data['contextual_sidebar']['app_label'] ?? 'Workspace');
        $groupKeyBase = trim((string)preg_replace('/[^a-z0-9]+/', '-', strtolower($appLabel)), '-');
        if ($groupKeyBase === '') {
            $groupKeyBase = 'workspace';
        }
        ob_start();
        ?>
        <div class="app-sidebar" id="contextualSidebar">
            <div class="sidebar-header">
                <div class="sidebar-app-label">
                    <?php echo htmlspecialchars($appLabel); ?>
                </div>
            </div>
            <?php foreach ($sections as $sectionIndex => $section): ?>
                <?php
                $items = is_array($section['items'] ?? null) ? $section['items'] : [];
                $sectionHasActive = false;
                foreach ($items as $candidate) {
                    if ($activeRoute !== '' && (string)($candidate['route'] ?? '#') === $activeRoute) {
                        $sectionHasActive = true;
                        break;
                    }
                }
                $groupKey = $groupKeyBase . '-' . (int)$sectionIndex;
                ?>
                <div class="sidebar-section" data-nav-group="<?php echo htmlspecialchars($groupKey, ENT_QUOTES); ?>"<?php if ($sectionHasActive): ?> data-nav-active="1"<?php endif; ?>>
                    <button type="button" class="sidebar-section-title" data-nav-toggle="<?php echo htmlspecialchars($groupKey, ENT_QUOTES); ?>" aria-expanded="true">
                        <span><?php echo htmlspecialchars((string)($section['title'] ?? '')); ?></span>
                        <span class="sidebar-group-caret" aria-hidden="true"></span>
                    </button>
                    <div class="sidebar-section-items">
                    <?php foreach ($items as $item): ?>
                        <?php $itemRoute = (string)($item['route'] ?? '#');
                        $isActive = ($activeRoute !== '' && $itemRoute === $activeRoute); ?>
                        <a href="<?php echo htmlspecialchars($itemRoute); ?>" class="nav-item<?php if ($isActive): ?> is-active<?php endif; ?>"<?php if ($isActive): ?> aria-current="page"<?php endif; ?>>
                            <span class="nav-icon"><?php echo htmlspecialchars((string)($item['icon'] ?? '')); ?></span>
                            <span class="nav-label"><?php echo htmlspecialchars((string)($item['label'] ?? '')); ?></span>
                            <?php if (isset($item['badge']) && $item['badge'] > 0): ?>
                                <span class="nav-badge"><?php echo (int)$item['badge']; ?></span>
                            <?php endif; ?>
                        </a>
                    <?php endforeach; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        <script>
        (function () {
            var storageKey = 'odarehub.operatorNavGroups.v1';
            var saved = {};
            try { saved = JSON.parse(localStorage.getItem(storageKey) || '{}') || {}; } catch (e) { saved = {}; }
            document.querySelectorAll('#contextualSidebar [data-nav-group]').forEach(function (group) {
                var key = group.getAttribute('data-nav-group');
                var toggle = group.querySelector('[data-nav-toggle]');
                var items = group.querySelector('.sidebar-section-items');
                if (!toggle || !items) { return; }
                var apply = function (open) {
                    items.hidden = !open;
                    toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
                };
                if (group.getAttribute('data-nav-active') === '1') {
                    apply(true);
                } else if (Object.prototype.hasOwnProperty.call(saved, key)) {
                    apply(!!saved[key]);
                }
                toggle.addEventListener('click', function () {
                    var open = items.hidden;
                    apply(open);
                    saved[key] = open;
                    try { localStorage.setItem(storageKey, JSON.stringify(saved)); } catch (e) {}
                });
            });
        }());
        </script>
        <?php
        return ob_get_clean() ?: '';
    }
}
