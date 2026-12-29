<?php

declare(strict_types=1);

namespace Apps\Hr\Services;

/**
 * HR-owned operator-widget privacy boundary (Pass 229; replaces the
 * SBAIO SbaioOperatorWidgetPrivacyService gate for the migrated HR
 * widget registries). Personnel widgets fail closed: no established
 * record-level operator visibility contract exists yet, matching the
 * prior SBAIO-gated behavior exactly.
 */
final class HrOperatorWidgetPrivacyService
{
    /**
     * Personnel operator-widget availability gate — always false today.
     *
     * No record-level operator visibility contract exists for HR widgets,
     * so every region fails closed (widgets omitted); $region is accepted
     * for compatibility with registry callers.
     */
    public static function isAvailable(string $region): bool
    {
        return false;
    }
}
