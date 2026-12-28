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
    public static function isAvailable(string $region): bool
    {
        return false;
    }
}
