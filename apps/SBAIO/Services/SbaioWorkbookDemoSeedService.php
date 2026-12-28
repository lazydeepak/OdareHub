<?php

declare(strict_types=1);

namespace Apps\SBAIO\Services;

use App\Core\DB;

/**
 * SBAIO workbook money/timecard demo seeding (relocated Pass 277
 * from Core App\Services\SbaioWorkbookDemoSeedService under
 * OWNER-DEC-20261228T135224Z-CORE34; behavior verbatim). Owns
 * SBAIO-table seeding from HR-parsed workbook references:
 * salary monthly rates, payroll fixed profiles, sales/expenses,
 * timecard generation/approval and payroll scaffolding. Workbook
 * parsing and HR-table seeding live in the HR-owned companion
 * service; small workbook helpers are mirrored here for the
 * sales/expenses sheet reads.
 */
final class SbaioWorkbookDemoSeedService
{
    /**
     * Seed SBAIO-owned money/timecard records from parsed workbook
     * references plus the HR-seeded staff map and attendance months.
     *
     * @param array<string,array<string,mixed>> $salaryReferences
     * @param array<string,array<string,mixed>> $fixedProfiles
     * @param array<string,array{rows:array<int,array<string,string>>}> $workbook
     * @param array<string,array{id:int,full_name:string,name_ref:string,employee_code:string,salary_type:string}> $staffMap
     * @param array<string,mixed> $attendanceSeed
     * @return array<string,int>
     */
    public function seedMoney(array $salaryReferences, array $fixedProfiles, array $workbook, array $staffMap, array $attendanceSeed): array
    {
        $salaryCount = $this->seedSalaryReferences($salaryReferences, $staffMap);
        $fixedCount = $this->seedFixedProfiles($fixedProfiles, $staffMap);
        $opsCounts = $this->seedSalesAndExpenses($workbook);
        $generated = $this->generateTimecards($attendanceSeed['months'], array_values(array_map(
            static fn (array $row): int => (int)($row['id'] ?? 0),
            $staffMap
        )));
        $this->approveGeneratedPeriods($generated['period_keys']);
        $payrollCounts = $this->scaffoldLatestPayrollRun($generated['period_keys']);

        return [
            'sbaio_salary_monthly_rates' => $salaryCount,
            'sbaio_payroll_fixed_profiles' => $fixedCount,
            'sbaio_sales' => $opsCounts['sales'],
            'sbaio_expenses' => $opsCounts['expenses'],
            'sbaio_timecards_daily' => $generated['daily_rows'],
            'sbaio_timecard_periods' => $generated['period_rows'],
            'sbaio_payroll_runs' => $payrollCounts['runs'],
            'sbaio_payroll_records' => $payrollCounts['records'],
        ];
    }


    private const SALARY_SOURCE_LABEL = 'workbook_salary_sheet_demo';

    private const FIXED_SOURCE_LABEL = 'workbook_fulltime_rates_demo';

    private const SALE_REF_PREFIX = 'WB-SBAIO-SALE-';

    private const EXPENSE_REF_PREFIX = 'WB-SBAIO-EXP-';

    private function seedSalaryReferences(array $salaryReferences, array $staffMap): int
    {
        $count = 0;
        foreach ($salaryReferences as $nameRef => $row) {
            if (!isset($staffMap[$nameRef])) {
                continue;
            }
            $salaryType = $this->normalizeSalaryType((string)($row['salary_type'] ?? ''));
            foreach ((array)($row['months'] ?? []) as $month => $amount) {
                if (!is_numeric($amount)) {
                    continue;
                }
                DB::query(
                    'INSERT INTO sbaio_salary_monthly_rates (staff_id, legacy_name_ref, salary_type, period_year, period_month, reference_amount, source_label)
                     VALUES (?,?,?,?,?,?,?)',
                    [
                        $staffMap[$nameRef]['id'],
                        $nameRef,
                        $salaryType !== '' ? $salaryType : null,
                        (int)date('Y'),
                        (int)$month,
                        round((float)$amount, 2),
                        self::SALARY_SOURCE_LABEL,
                    ]
                );
                $count++;
            }
        }

        return $count;
    }

    private function seedFixedProfiles(array $fixedProfiles, array $staffMap): int
    {
        $count = 0;
        foreach ($fixedProfiles as $nameRef => $row) {
            if (!isset($staffMap[$nameRef])) {
                continue;
            }

            DB::query(
                'INSERT INTO sbaio_payroll_fixed_profiles (
                    staff_id, legacy_name_ref, basic_salary_amount, taxable_earnings_amount, social_ins_subject_amount, actual_gross_pay_amount,
                    gross_pay_amount, health_insurance_amount, pension_insurance_amount, employment_insurance_amount, social_insurance_total,
                    taxable_income_amount, income_tax_amount, basic_insurance_amount, specified_insurance_amount, long_term_care_insurance_amount,
                    fixed_tax_reduction_amount, total_deductions_amount, cash_payment_amount, net_pay_amount, dependents_count, source_label
                ) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
                [
                    $staffMap[$nameRef]['id'],
                    $nameRef,
                    $row['basic_salary_amount'] ?? null,
                    $row['taxable_earnings_amount'] ?? null,
                    $row['social_ins_subject_amount'] ?? null,
                    $row['actual_gross_pay_amount'] ?? null,
                    $row['gross_pay_amount'] ?? null,
                    $row['health_insurance_amount'] ?? null,
                    $row['pension_insurance_amount'] ?? null,
                    $row['employment_insurance_amount'] ?? null,
                    $row['social_insurance_total'] ?? null,
                    $row['taxable_income_amount'] ?? null,
                    $row['income_tax_amount'] ?? null,
                    $row['basic_insurance_amount'] ?? null,
                    $row['specified_insurance_amount'] ?? null,
                    $row['long_term_care_insurance_amount'] ?? null,
                    $row['fixed_tax_reduction_amount'] ?? null,
                    $row['total_deductions_amount'] ?? null,
                    $row['cash_payment_amount'] ?? null,
                    $row['net_pay_amount'] ?? null,
                    $row['dependents_count'] ?? null,
                    self::FIXED_SOURCE_LABEL,
                ]
            );
            $count++;
        }

        return $count;
    }

    private function seedSalesAndExpenses(array $workbook): array
    {
        $sales = 0;
        $expenses = 0;
        $dateCounters = [];

        foreach ($this->rowsAfterHeader($workbook, 'DayBook', 24) as $rowNumber => $row) {
            $date = $this->excelDate((string)($row['D'] ?? ''), true);
            $type = strtolower(trim((string)($row['E'] ?? '')));
            $accountName = trim((string)($row['F'] ?? ''));
            $description = trim((string)($row['G'] ?? ''));
            $amount = $this->numericValue((string)($row['H'] ?? ''));
            if (!($date instanceof \DateTimeImmutable) || $type === '' || $amount === null) {
                continue;
            }

            $dateKey = $date->format('Ymd');
            $dateCounters[$dateKey] = ($dateCounters[$dateKey] ?? 0) + 1;
            $suffix = str_pad((string)$dateCounters[$dateKey], 3, '0', STR_PAD_LEFT);

            if ($type === 'sales') {
                DB::query(
                    'INSERT INTO sbaio_sales (sale_ref, customer_name, amount, sale_status, sale_date) VALUES (?,?,?,?,?)',
                    [
                        self::SALE_REF_PREFIX . $dateKey . '-' . $suffix,
                        $this->nullIfBlank($description !== '' ? $description : $accountName),
                        $amount,
                        'posted',
                        $date->format('Y-m-d'),
                    ]
                );
                $sales++;
                continue;
            }

            if (!in_array($type, ['expense', 'purchase'], true)) {
                continue;
            }

            DB::query(
                'INSERT INTO sbaio_expenses (expense_ref, category_name, amount, expense_status, expense_date) VALUES (?,?,?,?,?)',
                [
                    self::EXPENSE_REF_PREFIX . $dateKey . '-' . $suffix,
                    $this->nullIfBlank($description !== '' ? $description : ($accountName !== '' ? $accountName : ucfirst($type))),
                    $amount,
                    'posted',
                    $date->format('Y-m-d'),
                ]
            );
            $expenses++;
        }

        return [
            'sales' => $sales,
            'expenses' => $expenses,
        ];
    }

    private function generateTimecards(array $months, array $staffIds): array
    {
        if ($months === [] || $staffIds === []) {
            return [
                'daily_rows' => 0,
                'period_rows' => 0,
                'period_keys' => [],
            ];
        }

        if (defined('APP_ROOT')) {
            require_once APP_ROOT . '/apps/SBAIO/modules/Timecards/Services/TimecardGenerationService.php';
        }

        $dailyRows = 0;
        $periodRows = 0;
        $periodKeys = [];
        foreach ($months as $monthKey) {
            $monthStart = new \DateTimeImmutable($monthKey . '-01');
            $monthEnd = $monthStart->modify('last day of this month');
            $result = \Plugins\Timecards\Services\TimecardGenerationService::generate(
                $monthStart->format('Y-m-d'),
                $monthEnd->format('Y-m-d'),
                $staffIds
            );
            $dailyRows += (int)($result['daily_rows'] ?? 0);
            $periodRows += (int)($result['period_rows'] ?? 0);
            $periodKeys[] = (string)($result['period_key'] ?? '');
        }

        return [
            'daily_rows' => $dailyRows,
            'period_rows' => $periodRows,
            'period_keys' => array_values(array_filter($periodKeys, static fn (string $value): bool => $value !== '')),
        ];
    }

    private function approveGeneratedPeriods(array $periodKeys): void
    {
        foreach ($periodKeys as $periodKey) {
            DB::query(
                "UPDATE sbaio_timecard_periods SET approval_status = 'approved' WHERE period_key = ?",
                [$periodKey]
            );
        }
    }

    private function scaffoldLatestPayrollRun(array $periodKeys): array
    {
        if ($periodKeys === []) {
            return ['runs' => 0, 'records' => 0];
        }

        $latest = end($periodKeys);
        if (!is_string($latest) || $latest === '') {
            return ['runs' => 0, 'records' => 0];
        }

        if (defined('APP_ROOT')) {
            require_once APP_ROOT . '/apps/SBAIO/modules/Payroll/Services/PayrollScaffoldService.php';
        }

        $result = \Plugins\Payroll\Services\PayrollScaffoldService::createFromApprovedPeriod($latest);
        return [
            'runs' => (int)(!empty($result['run_id']) ? 1 : 0),
            'records' => (int)($result['record_count'] ?? 0),
        ];
    }

    private function rowsAfterHeader(array $workbook, string $sheetName, int $headerRow): array
    {
        $rows = $workbook[$sheetName]['rows'] ?? [];
        if (!is_array($rows)) {
            return [];
        }

        $filtered = [];
        foreach ($rows as $rowNumber => $row) {
            if ($rowNumber <= $headerRow || !is_array($row)) {
                continue;
            }

            if ($this->rowIsEmpty($row)) {
                continue;
            }

            $filtered[$rowNumber] = $row;
        }

        return $filtered;
    }

    private function rowIsEmpty(array $row): bool
    {
        foreach ($row as $value) {
            if (trim((string)$value) !== '') {
                return false;
            }
        }
        return true;
    }

    private function normalizeSalaryType(string $value): string
    {
        $value = strtolower(trim($value));
        return match ($value) {
            'fixed', 'monthly', 'salary' => 'Fixed',
            'hourly', 'hour' => 'Hourly',
            'daily', 'day' => 'Daily',
            default => trim($value),
        };
    }

    private function nullIfBlank(?string $value): ?string
    {
        $value = trim((string)$value);
        return $value === '' ? null : $value;
    }

    private function numericValue(string $value): ?float
    {
        $value = trim($value);
        if ($value === '' || !is_numeric($value)) {
            return null;
        }
        return round((float)$value, 2);
    }

    private function excelDate(string $value, bool $shiftToCurrentYear): ?\DateTimeImmutable
    {
        $value = trim($value);
        if ($value === '' || !is_numeric($value)) {
            return null;
        }
        $serial = (float)$value;
        if ($serial <= 0) {
            return null;
        }
        $date = (new \DateTimeImmutable('1899-12-30 00:00:00'))->modify('+' . (string)floor($serial) . ' days');
        return $shiftToCurrentYear ? $this->normalizedToCurrentYear($date) : $date;
    }

    private function normalizedToCurrentYear(\DateTimeImmutable $date): \DateTimeImmutable
    {
        $currentYear = (int)date('Y');
        $year = (int)$date->format('Y');
        if ($year >= $currentYear) {
            return $date;
        }

        $month = (int)$date->format('n');
        $day = (int)$date->format('j');
        $lastDay = (int)(new \DateTimeImmutable(sprintf('%04d-%02d-01', $currentYear, $month)))->modify('last day of this month')->format('j');
        $safeDay = min($day, $lastDay);
        return $date->setDate($currentYear, $month, $safeDay);
    }
}
