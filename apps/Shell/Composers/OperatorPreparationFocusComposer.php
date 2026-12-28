<?php

declare(strict_types=1);

namespace Apps\Shell\Composers;

use App\Core\Auth;
use Apps\Manufacturing\Services\OperatorLayerAdapters\ProcessingAdapter;

/**
 * Builds the operator preparation/processing focus payload without rendering.
 *
 * Production defaults retain the existing Auth, Manufacturing adapter, and
 * translation authorities. Injectable callbacks are limited to isolated
 * non-database verification.
 */
final class OperatorPreparationFocusComposer
{
    /** @var callable(string, ?array, int, string):array<string,mixed> */
    private $processingProjection;

    /** @var callable():mixed */
    private $userResolver;

    /** @var callable(string, string, array<string,mixed>):string */
    private $translator;

    /** @var null|callable(string, ?array):array<string,mixed> */
    private $dispatchProjection;

    /**
     * @param null|callable(string, ?array, int, string):array<string,mixed> $processingProjection
     * @param null|callable():mixed $userResolver
     * @param null|callable(string, string, array<string,mixed>):string $translator
     */
    public function __construct(?callable $processingProjection = null, ?callable $userResolver = null, ?callable $translator = null, ?callable $dispatchProjection = null)
    {
        $this->dispatchProjection = $dispatchProjection;
        $this->processingProjection = $processingProjection
            ?? static fn (string $date, ?array $user, int $selectedProductId, string $dashboardType): array => ProcessingAdapter::getData($date, $user, $selectedProductId, $dashboardType);
        $this->userResolver = $userResolver ?? static fn () => Auth::user();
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
     * @param array<string,mixed> $query
     * @return array<string,mixed>
     */
    public function build(array $query, string $dashboardType = 'operator'): array
    {
        $today = (new \DateTimeImmutable('today'))->format('Y-m-d');
        $selectedDate = trim((string)($query['preparation_date'] ?? $today));
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $selectedDate)) {
            $selectedDate = $today;
        }
        // Preserved from the original composition: this validates the selected
        // date (invalid calendar dates throw) but has no payload consumer.
        $toDate = (new \DateTimeImmutable($selectedDate))->modify('+7 days')->format('Y-m-d');

        $selectedProductId = (int)($query['product_id'] ?? 0);
        $user = ($this->userResolver)();
        $userId = (int)($user['id'] ?? 0);

        $projection = ($this->processingProjection)(
            $selectedDate,
            is_array($user) ? $user : (array)$user,
            $selectedProductId,
            $dashboardType
        );
        $flash = (string)($_SESSION['operator_processing_flash_ok'] ?? '');
        $error = (string)($_SESSION['operator_processing_flash_err'] ?? '');
        unset($_SESSION['operator_processing_flash_ok'], $_SESSION['operator_processing_flash_err']);

        $readyRows = [];
        if ($this->dispatchProjection !== null) {
            try {
                $dispatchData = ($this->dispatchProjection)($selectedDate, is_array($user) ? $user : null);
                foreach ((array)($dispatchData['ready_now'] ?? []) as $readyRow) {
                    if (!is_array($readyRow)) {
                        continue;
                    }
                    $readyRows[] = [
                        'destination' => (string)($readyRow['destination'] ?? ''),
                        'dispatch_date' => (string)($readyRow['dispatch_date'] ?? ''),
                        'product_id' => (int)($readyRow['product_id'] ?? 0),
                        'part_name' => (string)($readyRow['parts_name'] ?? ''),
                        'part_number' => (string)($readyRow['parts_number'] ?? ''),
                        'ready_qty' => (float)($readyRow['dispatchable_qty'] ?? 0),
                    ];
                }
            } catch (\Throwable) {
                $readyRows = [];
            }
        }

        return [
            'ready_rows' => $readyRows,
            'title' => $this->tr('operator.processing.title', 'Processing'),
            'subtitle' => $this->tr('operator.processing.subtitle', 'Minimal workbench for assembly and QC planning queues.'),
            'selected_date' => (string)($projection['selected_date'] ?? $selectedDate),
            'selected_product_id' => (int)($projection['selected_product_id'] ?? 0),
            'products' => (array)($projection['products'] ?? []),
            'assembly_rows' => (array)($projection['assembly_rows'] ?? []),
            'qc_rows' => (array)($projection['qc_rows'] ?? []),
            'authorized' => (bool)($projection['authorized'] ?? false),
            'can_mutate' => (bool)($projection['can_mutate'] ?? false),
            'assembly_allowed' => (bool)($projection['assembly_allowed'] ?? false),
            'qc_allowed' => (bool)($projection['qc_allowed'] ?? false),
            'flash' => $flash,
            'error' => $error,
        ];
    }
}
