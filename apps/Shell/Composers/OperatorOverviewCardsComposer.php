<?php

declare(strict_types=1);

namespace Apps\Shell\Composers;

/**
 * Builds the operator overview-card data contract without rendering markup.
 *
 * Production defaults retain the existing translation authority. The
 * injectable translator is limited to isolated non-database verification.
 */
final class OperatorOverviewCardsComposer
{
    /** @var callable(string, string, array<string,mixed>):string */
    private $translator;

    /**
     * @param null|callable(string, string, array<string,mixed>):string $translator
     */
    public function __construct(?callable $translator = null)
    {
        $this->translator = $translator ?? static function (string $key, string $fallback, array $params = []): string {
            if (function_exists('t')) {
                $translated = (string)t($key, $params);
                if ($translated !== '' && $translated !== $key) {
                    return $translated;
                }
            }
            if ($params === []) {
                return $fallback;
            }
            $replace = [];
            foreach ($params as $paramKey => $paramValue) {
                $replace['{' . $paramKey . '}'] = (string)$paramValue;
            }
            return strtr($fallback, $replace);
        };
    }

    private function tr(string $key, string $fallback, array $params = []): string
    {
        return ($this->translator)($key, $fallback, $params);
    }

    /**
     * @param array<int, array<string,mixed>> $tiles
     * @return array<int, array<string,mixed>>
     */
    public function build(array $tiles): array
    {
        $ordersTile = null;
        $primaryTile = null;
        $values = [];

        foreach ($tiles as $tile) {
            $key = trim((string)($tile['key'] ?? ''));
            if ($key !== '') {
                $values[$key] = (string)($tile['value'] ?? '--');
            }
            if ($ordersTile === null && $key === 'orders') {
                $ordersTile = $tile;
            }
            if ($primaryTile === null && !empty($tile['primary'])) {
                $primaryTile = $tile;
            }
        }

        $trendRows = [];
        foreach ((array)($ordersTile['trends'] ?? []) as $trend) {
            $trendRows[] = [
                'label' => (string)($trend['period'] ?? ''),
                'value' => (string)($trend['delta_label'] ?? '0'),
            ];
        }

        $chartBars = [];
        foreach ((array)($ordersTile['bars'] ?? []) as $bar) {
            $chartBars[] = [
                'period' => (string)($bar['period'] ?? ''),
                'value' => (int)($bar['value'] ?? 0),
                'value_label' => (string)($bar['value_label'] ?? '0'),
                'percent' => (float)($bar['percent'] ?? 0.0),
            ];
        }

        $signalRows = [];
        $primaryLabel = trim((string)($primaryTile['label'] ?? ''));
        foreach ((array)($primaryTile['items'] ?? []) as $item) {
            $raw = trim((string)$item);
            if ($raw === '') {
                continue;
            }
            $signalRows[] = [
                'label' => $primaryLabel !== '' ? $primaryLabel : $this->tr('operator.overview.priority.signal', 'Signal'),
                'value' => $raw,
            ];
            if (count($signalRows) >= 4) {
                break;
            }
        }
        if ($signalRows === []) {
            $signalRows = [
                ['label' => $this->tr('operator.dashboard.critical_parts', 'Critical Parts'), 'value' => (string)($values['parts'] ?? '--')],
                ['label' => $this->tr('operator.dashboard.over_stock', 'Overstock'), 'value' => (string)($values['overstock'] ?? '--')],
                ['label' => $this->tr('operator.dashboard.furyo_waste', 'Waste / Defect'), 'value' => (string)($values['plans'] ?? '--')],
                ['label' => $this->tr('operator.dashboard.dispatch', 'Dispatch'), 'value' => (string)($values['dispatch'] ?? '--')],
            ];
        }

        return [
            [
                'title' => $this->tr('operator.overview.trend.title', 'Orders Trend Pulse'),
                'tone' => 'accent',
                'rows' => $trendRows,
                'kind' => 'bar_chart',
                'metric_label' => $this->tr('operator.dashboard.parts', 'Parts'),
                'bars' => $chartBars,
            ],
            ['title' => $this->tr('operator.overview.priority.title', 'Priority Signals'), 'tone' => 'warn', 'rows' => $signalRows],
        ];
    }
}
