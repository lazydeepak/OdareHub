<?php

declare(strict_types=1);

/**
 * CORE-3 qualification (Pass 277, OWNER-DEC-20261228T135224Z-CORE34):
 * the Core demo-seed service is removed and its responsibilities
 * live in the owning Apps (HR workbook parsing + HR tables;
 * SBAIO money/timecard seeding). Verifies Core absence, owning
 * service APIs, missing-workbook parity, empty-seed safety, and
 * full seed execution against a minimal XLSX fixture in the
 * disposable database.
 */

$repositoryRoot = trim((string)(getenv('OH_IPM_REPO') ?: dirname(__DIR__, 2)));
require_once $repositoryRoot . '/scripts/testing/DisposableDbTestEntryPointGuard.php';

try {
    $guard = DisposableDbTestEntryPointGuard::authorize('OH_IPM', $repositoryRoot);
} catch (Throwable $e) {
    echo "INCONCLUSIVE: workbook demo-seed authorization unavailable: {$e->getMessage()}\n";
    exit(2);
}

define('APP_ROOT', $guard['app_root']);
require_once APP_ROOT . '/vendor/autoload.php';

$_SESSION = [];
\App\Core\Auth::bootSession();

use App\Core\DB;
use App\Services\AppMigrationService;
use Apps\Hr\Services\HrWorkbookDemoSeedService;
use Apps\SBAIO\Services\SbaioWorkbookDemoSeedService;

$passed = 0;
$failed = 0;
$check = static function (bool $condition, string $label, string $detail = '') use (&$passed, &$failed): void {
    echo ($condition ? 'PASS ' : 'FAIL ') . $label . ($detail !== '' ? ": {$detail}" : '') . "\n";
    $condition ? $passed++ : $failed++;
};

$migration = new AppMigrationService();
$migration->ensureCoreTables();
$migrationSql = (string)file_get_contents(APP_ROOT . '/apps/Hr/migrations/001_hr_core_tables.sql');
$migrationSql = trim((string)preg_replace('/^--.*$/m', '', $migrationSql));
foreach (array_filter(array_map('trim', explode(';', $migrationSql))) as $statement) {
    DB::query($statement);
}

$check(!is_file(APP_ROOT . '/app/Services/SbaioWorkbookDemoSeedService.php'), 'Core demo-seed service file removed');
$check(!class_exists('App\\Services\\SbaioWorkbookDemoSeedService', false), 'Core demo-seed class no longer declared');
$check(class_exists(HrWorkbookDemoSeedService::class) && class_exists(SbaioWorkbookDemoSeedService::class), 'owning-app demo-seed services exist');

$missingWorkbookMessage = '';
try {
    (new HrWorkbookDemoSeedService())->seed();
} catch (\Throwable $e) {
    $missingWorkbookMessage = $e->getMessage();
}
$check(str_contains($missingWorkbookMessage, 'SBAIO workbook demo source was not found'), 'missing workbook still fails with parity exception', $missingWorkbookMessage);

$emptyMoney = (new SbaioWorkbookDemoSeedService())->seedMoney([], [], [], [], ['months' => []]);
$check($emptyMoney === [
    'sbaio_salary_monthly_rates' => 0,
    'sbaio_payroll_fixed_profiles' => 0,
    'sbaio_sales' => 0,
    'sbaio_expenses' => 0,
    'sbaio_timecards_daily' => 0,
    'sbaio_timecard_periods' => 0,
    'sbaio_payroll_runs' => 0,
    'sbaio_payroll_records' => 0,
], 'SBAIO empty seedMoney returns zero counts without writes', json_encode($emptyMoney));

// Minimal XLSX fixture: Staffs2026 sheet with header row 4 + one staff row.
$demoDir = APP_ROOT . '/storage/demo';
if (!is_dir($demoDir)) {
    mkdir($demoDir, 0775, true);
}
$workbookPath = $demoDir . '/sbaio-foundation.xlsm';
$zip = new ZipArchive();
if ($zip->open($workbookPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
    echo "FAIL could not create XLSX fixture\n";
    exit(1);
}
$zip->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
    . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
    . '<sheets><sheet name="Staffs2026" sheetId="1" r:id="rId1"/></sheets></workbook>');
$zip->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
    . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
    . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/></Relationships>');
$zip->addFromString('xl/sharedStrings.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
    . '<sst xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
    . '<si><t>SN</t></si><si><t>Full Name</t></si><si><t>Name Ref</t></si>'
    . '<si><t>WB-001</t></si><si><t>Test Person</t></si><si><t>TESTPERSON</t></si>'
    . '</sst>');
$zip->addFromString('xl/worksheets/sheet1.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
    . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>'
    . '<row r="4"><c r="B4" t="s"><v>0</v></c><c r="C4" t="s"><v>1</v></c><c r="M4" t="s"><v>2</v></c></row>'
    . '<row r="5"><c r="B5" t="s"><v>3</v></c><c r="C5" t="s"><v>4</v></c><c r="M5" t="s"><v>5</v></c></row>'
    . '</sheetData></worksheet>');
$zip->close();

$counts = (new HrWorkbookDemoSeedService())->seed();
$check(($counts['sbaio_staff'] ?? null) === 1, 'full seed execution inserts one staff row', json_encode($counts));
$staffRow = DB::fetchOne('SELECT full_name, name_ref, employee_code, employment_status FROM sbaio_staff WHERE name_ref = ? LIMIT 1', ['TESTPERSON']);
$check(is_array($staffRow) && ($staffRow['full_name'] ?? '') === 'TESTPERSON' && str_starts_with((string)($staffRow['employee_code'] ?? ''), 'WB-SBAIO-'), 'seeded staff row carries workbook identity (name-ref-derived full name)', json_encode($staffRow));
$staffCount = (int)(DB::fetchOne('SELECT COUNT(*) AS c FROM sbaio_staff')['c'] ?? 0);
$check($staffCount === 1, 'seed execution writes exactly the fixture staff row', (string)$staffCount);

echo sprintf("RESULTS passed=%d failed=%d\n", $passed, $failed);
exit($failed === 0 ? 0 : 1);
