<?php

declare(strict_types=1);

namespace Apps\Shell\Services\Search;

use Platform\Search\SearchProviderContext;
use Platform\Search\SearchProviderInterface;

/**
 * Responsibility: Shell-owned Reports Hub and Report Builder discoverability
 * in global (admin-layer) search. The hub/builder are Shell surfaces, so
 * Shell declares their candidates here like other apps declare theirs
 * (apps/Manufacturing/search.php precedent); the Platform registry
 * discovers this file and the search service rechecks route authority
 * through the context before any item is returned.
 * Layer: Apps\Shell\Services\Search (read-only; no data access).
 * Key Side Effects: none. Operator-layer scoped search is unaffected by
 * design: its session index is published with a /u/{username} path prefix,
 * so /apps/* candidates can never surface there (wrapper confinement).
 */
final class ShellReportSearchProvider implements SearchProviderInterface
{
    public function groupLabels(): array
    {
        return [
            'reports' => $this->label('reports.hub_title', 'Reports Hub'),
        ];
    }

    public function groupPriorities(): array
    {
        return [
            'default' => [
                'reports' => 5,
            ],
        ];
    }

    public function search(string $query, SearchProviderContext $context): array
    {
        $items = [];
        if ($context->pathAllowed('/apps/shell/reports')) {
            $hubLabel = $this->label('reports.hub_title', 'Reports Hub');
            if ($context->matches($query, [$hubLabel, 'Reports Hub', 'Reports', 'Report Hub', 'report', 'reports', 'hub'])) {
                $items[] = [
                    'id' => 'shell-reports-hub',
                    'label' => $hubLabel,
                    'status' => 'available',
                    'url' => '/apps/shell/reports',
                ];
            }
        }
        if ($context->pathAllowed('/apps/shell/reports/build')) {
            $builderLabel = $this->label('reports.builder_title', 'Report Builder');
            if ($context->matches($query, [$builderLabel, 'Report Builder', 'Builder', 'report builder', 'builder', 'report', 'reports'])) {
                $items[] = [
                    'id' => 'shell-report-builder',
                    'label' => $builderLabel,
                    'status' => 'available',
                    'url' => '/apps/shell/reports/build',
                ];
            }
        }

        return $items === [] ? [] : ['reports' => $items];
    }

    private function label(string $key, string $fallback): string
    {
        if (function_exists('t')) {
            try {
                $translated = trim((string)t($key));
            } catch (\Throwable) {
                $translated = '';
            }
            if ($translated !== '' && $translated !== $key) {
                return $translated;
            }
        }
        return $fallback;
    }
}
