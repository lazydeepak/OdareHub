<?php
declare(strict_types=1);

/**
 * Database-free structural regression for F29 PDF/print localization.
 * No database, session or application bootstrap: template text checks only.
 */

$root = dirname(__DIR__, 2);
$passed = 0;
$failed = 0;
$check = static function (bool $condition, string $label) use (&$passed, &$failed): void {
    if ($condition) {
        $passed++;
        echo "PASS: {$label}\n";
        return;
    }
    $failed++;
    echo "FAIL: {$label}\n";
};

$pdfPlan = (string)file_get_contents($root . '/apps/Manufacturing/Views/production_plans/pdf_production_plan.php');
$check(preg_match('/<th>[A-Z]/', $pdfPlan) !== 1, 'pdf plan table headers are localized');
$check(!str_contains($pdfPlan, '<h1>Production Plan</h1>') && !str_contains($pdfPlan, '<td>Auto Created</td>'),
    'pdf plan title and field labels are localized');
$check(str_contains($pdfPlan, 'module.production_plans.pdf_title') && str_contains($pdfPlan, 'module.production_plans.pdf_field'),
    'pdf plan uses module pdf keys');

foreach (['print_next_two_weeks', 'pdf_next_two_weeks'] as $template) {
    $source = (string)file_get_contents($root . "/apps/Manufacturing/Views/production_plans/{$template}.php");
    $check(preg_match('/<th[^>]*>[A-Z][A-Za-z ]+<\/th>/', $source) !== 1,
        $template . ' headers were already localized (unchanged)');
}

foreach (['en', 'ja', 'ne'] as $locale) {
    $lang = (string)file_get_contents($root . "/apps/Manufacturing/modules/ProductionPlans/Resources/lang/{$locale}.php");
    $missing = [];
    foreach ([
        'module.production_plans.pdf_title', 'module.production_plans.pdf_field', 'module.production_plans.pdf_value',
        'module.production_plans.pdf_part_product', 'module.production_plans.pdf_part_number',
        'module.production_plans.pdf_planned_qty', 'module.production_plans.pdf_runtime_hours',
        'module.production_plans.pdf_coverage_pct', 'module.production_plans.pdf_shortage_qty',
        'module.production_plans.pdf_created_at', 'module.production_plans.pdf_updated_at',
    ] as $key) {
        if (!str_contains($lang, "'" . $key . "'")) {
            $missing[] = $key;
        }
    }
    $check($missing === [], $locale . ' pdf keys complete', implode(',', $missing));
}

echo sprintf("F29 PDF localization: %d passed, %d failed\n", $passed, $failed);
exit($failed === 0 ? 0 : 1);
