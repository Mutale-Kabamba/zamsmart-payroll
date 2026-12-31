<?php

namespace App\Services\Payroll;

use App\Models\PayrollItem;
use App\Models\PayrollRun;
use Carbon\Carbon;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Custom Report Builder: configurable column export from a PayrollRun with
 * dynamic period tokens ({MONTH}, {YEAR}, {PERIOD}), filtering by
 * department / branch / cost centre / contract type, and optional header row.
 */
class CustomReportService
{
    public const AVAILABLE_FIELDS = [
        'staff_no' => 'Staff No',
        'full_name' => 'Full Name',
        'nrc_number' => 'NRC Number',
        'tpin' => 'TPIN',
        'napsa_ssn' => 'NAPSA SSN',
        'nhima_number' => 'NHIMA Number',
        'department' => 'Department',
        'branch' => 'Branch',
        'cost_centre' => 'Cost Centre',
        'project' => 'Project',
        'job_title' => 'Job Title',
        'contract_type' => 'Contract Type',
        'bank_name' => 'Bank Name',
        'bank_branch' => 'Bank Branch',
        'bank_sort_code' => 'Sort Code',
        'bank_account_no' => 'Account Number',
        'basic_salary' => 'Basic Salary (ZMW)',
        'gross_pay' => 'Gross Pay (ZMW)',
        'taxable_pay' => 'Taxable Pay (ZMW)',
        'paye' => 'PAYE (ZMW)',
        'napsa_employee' => 'NAPSA Employee (ZMW)',
        'napsa_employer' => 'NAPSA Employer (ZMW)',
        'nhima_employee' => 'NHIMA Employee (ZMW)',
        'nhima_employer' => 'NHIMA Employer (ZMW)',
        'voluntary_deductions' => 'Other Deductions (ZMW)',
        'total_deductions' => 'Total Deductions (ZMW)',
        'net_pay' => 'Net Pay (ZMW)',
        'gratuity_accrual' => 'Gratuity Accrual (ZMW)',
    ];

    /**
     * @param  array<int, array{field: string, heading?: ?string, fixed?: ?string}>  $columns
     * @param  array{department?: ?string, branch?: ?string, cost_centre?: ?string, contract_type?: ?string}  $filters
     */
    public function streamCsv(PayrollRun $run, array $columns, array $filters = [], bool $includeHeader = true): StreamedResponse
    {
        $run->loadMissing(['items.employee.activeContract']);
        $date = Carbon::createFromFormat('Y-m', $run->period);
        $tokens = [
            '{MONTH}' => strtoupper($date->format('M')),
            '{MONTH_FULL}' => strtoupper($date->format('F')),
            '{YEAR}' => $date->format('Y'),
            '{PERIOD}' => $run->period,
        ];

        $items = $run->items->filter(function (PayrollItem $item) use ($filters) {
            $e = $item->employee;
            if (! $e) {
                return false;
            }
            if (! empty($filters['department']) && $e->department !== $filters['department']) {
                return false;
            }
            if (! empty($filters['branch']) && $e->branch !== $filters['branch']) {
                return false;
            }
            if (! empty($filters['cost_centre']) && $e->cost_centre !== $filters['cost_centre']) {
                return false;
            }
            if (! empty($filters['contract_type']) && $e->activeContract?->contract_type !== $filters['contract_type']) {
                return false;
            }

            return true;
        })->values();

        $filename = "Custom_Report_{$run->period}.csv";

        return response()->streamDownload(function () use ($columns, $items, $tokens, $includeHeader) {
            $out = fopen('php://output', 'w');
            if ($includeHeader) {
                fputcsv($out, array_map(
                    fn ($col) => strtr($col['heading'] ?: (self::AVAILABLE_FIELDS[$col['field']] ?? $col['field']), $tokens),
                    $columns
                ));
            }
            foreach ($items as $item) {
                $row = [];
                foreach ($columns as $col) {
                    if ($col['field'] === '__fixed__') {
                        $row[] = strtr((string) ($col['fixed'] ?? ''), $tokens);
                    } else {
                        $row[] = $this->valueFor($item, $col['field']);
                    }
                }
                fputcsv($out, $row);
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function valueFor(PayrollItem $item, string $field): mixed
    {
        $e = $item->employee;

        return match ($field) {
            'staff_no' => $e?->staff_no,
            'full_name' => $e?->full_name,
            'nrc_number' => $e?->nrc_number,
            'tpin' => $e?->tpin,
            'napsa_ssn' => $e?->napsa_ssn,
            'nhima_number' => $e?->nhima_number,
            'department' => $e?->department,
            'branch' => $e?->branch,
            'cost_centre' => $e?->cost_centre,
            'project' => $e?->project,
            'job_title' => $e?->job_title,
            'contract_type' => $e?->activeContract?->contract_type,
            'bank_name' => $e?->bank_name,
            'bank_branch' => $e?->bank_branch,
            'bank_sort_code' => $e?->bank_sort_code,
            'bank_account_no' => $e?->bank_account_no,
            'voluntary_deductions' => number_format((float) $item->lines->where('category', 'deduction')->sum('amount'), 2, '.', ''),
            default => is_numeric($item->{$field} ?? null)
                ? number_format((float) $item->{$field}, 2, '.', '')
                : ($item->{$field} ?? ''),
        };
    }
}
