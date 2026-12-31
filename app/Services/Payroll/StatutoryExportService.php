<?php

namespace App\Services\Payroll;

use App\Models\PayrollItem;
use App\Models\PayrollRun;
use Illuminate\Support\Collection;
use OpenSpout\Common\Entity\Cell;
use OpenSpout\Common\Entity\Cell\NumericCell;
use OpenSpout\Common\Entity\Cell\StringCell;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Statutory returns, payment files and management reports for a payroll run, as CSV or Excel.
 *
 * Every column is typed: identifiers (NRC, SSN, TPIN, account numbers) are written as text so
 * Excel never turns them into 1.34E+08, and money columns as numbers with two decimals.
 */
class StatutoryExportService
{
    public const TEXT = 'text';

    public const MONEY = 'money';

    public const NUMBER = 'number';

    /** Export types shown on the payroll run page, grouped for the export bar. */
    public const TYPES = [
        'Statutory returns' => [
            'zra-paye' => 'ZRA PAYE',
            'napsa' => 'NAPSA',
            'nhima' => 'NHIMA',
            'sdl' => 'Skills Levy (SDL)',
            'wcfcb' => 'WCFCB',
        ],
        'Payments' => [
            'bank-batch' => 'Bank / mobile money batch',
        ],
        'Reports' => [
            'journal' => 'GL journal',
            'variance' => 'Variance vs last run',
            'gratuity' => 'Gratuity ledger',
        ],
    ];

    public const FORMATS = ['csv', 'xlsx'];

    /** Returns filed once a month for all runs together. */
    public const MONTHLY_RETURNS = ['zra-paye', 'napsa', 'nhima', 'sdl', 'wcfcb'];

    public static function label(string $type): ?string
    {
        foreach (self::TYPES as $types) {
            if (isset($types[$type])) {
                return $types[$type];
            }
        }

        return null;
    }

    public function export(PayrollRun $run, string $type, string $format = 'csv'): StreamedResponse
    {
        abort_unless(self::label($type) !== null, 404, 'Unknown export type.');
        abort_unless(in_array($format, self::FORMATS, true), 404, 'Unknown export format.');

        $run->loadMissing(['items.employee', 'statutoryRuleVersion', 'company']);
        if ($type === 'napsa' && $format === 'xlsx') {
            $allItems = $this->monthItems($run);
            $exemptItems = $allItems->filter(fn (PayrollItem $item) => (bool) $item->employee->napsa_exempt)->values();
            [$filename, $columns, $rows] = $this->build($run, $type);

            $auditSheet = [
                'title' => 'Exempt Staff',
                'columns' => [
                    ['Staff No', self::TEXT],
                    ['Full Name', self::TEXT],
                    ['NRC', self::TEXT],
                    ['Exemption Category', self::TEXT],
                    ['Reference / Fund No', self::TEXT],
                    ['Scheme Joined', self::TEXT],
                    ['Proof Uploaded', self::TEXT],
                ],
                'rows' => $exemptItems->map(fn (PayrollItem $item) => [
                    $item->employee->staff_no,
                    $item->employee->full_name,
                    $item->employee->nrc_number,
                    $item->employee->napsaExemptionLabel(),
                    $item->employee->napsa_exemption_ref,
                    $item->employee->napsa_exemption_scheme_joined_at?->format('Y-m-d'),
                    $item->employee->napsa_exemption_document_id ? 'Yes' : 'No',
                ])->all(),
            ];

            return $this->streamXlsx("{$filename}.xlsx", $columns, $rows, $exemptItems->isNotEmpty() ? [$auditSheet] : []);
        }

        [$filename, $columns, $rows] = $this->build($run, $type);

        return $format === 'xlsx'
            ? $this->streamXlsx("{$filename}.xlsx", $columns, $rows)
            : $this->streamCsv("{$filename}.csv", $columns, $rows);
    }

    /**
     * Any table as CSV or Excel, with the same typed columns as the statutory returns.
     *
     * @param  array<int, array{0: string, 1: string}>  $columns
     * @param  array<int, array<int, mixed>>  $rows
     */
    public function streamTable(string $filename, array $columns, array $rows, string $format = 'csv'): StreamedResponse
    {
        abort_unless(in_array($format, self::FORMATS, true), 404, 'Unknown export format.');

        return $format === 'xlsx'
            ? $this->streamXlsx("{$filename}.xlsx", $columns, $rows)
            : $this->streamCsv("{$filename}.csv", $columns, $rows);
    }

    /** Kept for callers of the original CSV-only API. */
    public function exportCsv(PayrollRun $run, string $type): StreamedResponse
    {
        return $this->export($run, $type, 'csv');
    }

    /**
     * @return array{0: string, 1: array<int, array{0: string, 1: string}>, 2: array<int, array<int, mixed>>}
     */
    public function build(PayrollRun $run, string $type): array
    {
        // Statutory returns are monthly: they cover every locked run of the month, combined per employee.
        $items = in_array($type, self::MONTHLY_RETURNS, true) ? $this->monthItems($run) : $run->items;
        $suffix = $run->isOffCycle() ? "_{$run->run_type}_{$run->sequence}" : '';
        $reference = $run->isOffCycle()
            ? strtoupper(str_replace('_', ' ', $run->run_type))." {$run->period}"
            : "SALARY {$run->period}";

        return match ($type) {
            'zra-paye' => [
                "ZRA_PAYE_{$run->period}",
                [['TPIN', self::TEXT], ['Staff No', self::TEXT], ['Employee Name', self::TEXT], ['NRC', self::TEXT],
                    ['Gross Pay (ZMW)', self::MONEY], ['Taxable Pay (ZMW)', self::MONEY], ['PAYE Deducted (ZMW)', self::MONEY]],
                $items->map(fn (PayrollItem $item) => [
                    $item->employee->tpin, $item->employee->staff_no, $item->employee->full_name, $item->employee->nrc_number,
                    $item->gross_pay, $item->taxable_pay, $item->paye,
                ])->all(),
            ],
            'napsa' => [
                "NAPSA_Return_{$run->period}",
                [['NAPSA SSN', self::TEXT], ['NRC', self::TEXT], ['Full Name', self::TEXT], ['Insurable Earnings (ZMW)', self::MONEY],
                    ['Employee (ZMW)', self::MONEY], ['Employer (ZMW)', self::MONEY], ['Total (ZMW)', self::MONEY]],
                $items->reject(fn (PayrollItem $item) => (bool) $item->employee->napsa_exempt)
                    ->map(fn (PayrollItem $item) => [
                        $item->employee->napsa_ssn, $item->employee->nrc_number, $item->employee->full_name,
                        $this->napsaInsurableEarnings($run, $item),
                        $item->napsa_employee, $item->napsa_employer, $item->napsa_employee + $item->napsa_employer,
                    ])->values()->all(),
            ],
            'nhima' => [
                "NHIMA_Return_{$run->period}",
                [['NHIMA Number', self::TEXT], ['NRC', self::TEXT], ['Full Name', self::TEXT], ['Basic Salary (ZMW)', self::MONEY],
                    ['Employee (ZMW)', self::MONEY], ['Employer (ZMW)', self::MONEY], ['Total (ZMW)', self::MONEY]],
                $items->map(fn (PayrollItem $item) => [
                    $item->employee->nhima_number, $item->employee->nrc_number, $item->employee->full_name, $item->basic_salary,
                    $item->nhima_employee, $item->nhima_employer, $item->nhima_employee + $item->nhima_employer,
                ])->all(),
            ],
            'sdl' => [
                "SDL_Return_{$run->period}",
                [['Staff No', self::TEXT], ['Employee Name', self::TEXT], ['TPIN', self::TEXT], ['Gross Emoluments (ZMW)', self::MONEY], ['SDL (ZMW)', self::MONEY]],
                $this->withTotal($items->map(fn (PayrollItem $item) => [
                    $item->employee->staff_no, $item->employee->full_name, $item->employee->tpin, $item->gross_pay, $item->sdl_employer,
                ]), [3, 4]),
            ],
            'wcfcb' => [
                "WCFCB_Return_{$run->period}",
                [['Staff No', self::TEXT], ['Employee Name', self::TEXT], ['NRC', self::TEXT], ['Gross Earnings (ZMW)', self::MONEY], ['WCFCB (ZMW)', self::MONEY]],
                $this->withTotal($items->map(fn (PayrollItem $item) => [
                    $item->employee->staff_no, $item->employee->full_name, $item->employee->nrc_number, $item->gross_pay, $item->wcfcb_employer,
                ]), [3, 4]),
            ],
            'bank-batch' => [
                "Bank_Payment_Batch_{$run->period}{$suffix}",
                [['Staff No', self::TEXT], ['Beneficiary Name', self::TEXT], ['Payment Method', self::TEXT], ['Bank / Provider', self::TEXT],
                    ['Branch', self::TEXT], ['Account / Mobile No', self::TEXT], ['Net Pay (ZMW)', self::MONEY], ['Reference', self::TEXT]],
                $items->map(fn (PayrollItem $item) => [
                    $item->employee->staff_no, $item->employee->full_name, strtoupper((string) $item->employee->payment_method),
                    $item->employee->bank_name, $item->employee->bank_branch, $item->employee->bank_account_no,
                    $item->net_pay, $reference,
                ])->all(),
            ],
            'journal' => ["Payroll_Journal_{$run->period}{$suffix}", [['Account', self::TEXT], ['Debit (ZMW)', self::MONEY], ['Credit (ZMW)', self::MONEY]], $this->journalRows($items)],
            'variance' => $this->varianceReport($run),
            'gratuity' => $this->gratuityReport($run),
        };
    }

    /**
     * This run's items, or for a locked run in a month with several locked runs, one combined row per
     * employee across all of them (summed amounts on an unsaved PayrollItem).
     *
     * @return Collection<int, PayrollItem>
     */
    private function monthItems(PayrollRun $run): Collection
    {
        if (! $run->isLocked()) {
            return $run->items;
        }

        $runIds = PayrollRun::where('period', $run->period)->whereIn('status', ['approved', 'paid'])->pluck('id');
        if ($runIds->count() < 2) {
            return $run->items;
        }

        $sumFields = ['basic_salary', 'gross_pay', 'taxable_pay', 'paye', 'napsa_employee', 'napsa_employer', 'napsa_insurable',
            'nhima_employee', 'nhima_employer', 'sdl_employer', 'wcfcb_employer', 'net_pay'];

        return PayrollItem::whereIn('payroll_run_id', $runIds)->with('employee')->get()
            ->groupBy('employee_id')
            ->map(function (Collection $rows) use ($sumFields) {
                $combined = new PayrollItem;
                foreach ($sumFields as $field) {
                    $combined->{$field} = round((float) $rows->sum($field), 2);
                }
                $combined->setRelation('employee', $rows->first()->employee);

                return $combined;
            })
            ->sortBy(fn (PayrollItem $i) => $i->employee?->staff_no)
            ->values();
    }

    /** Earnings NAPSA was actually charged on: basic or gross (per the rule set), capped at the insurable ceiling. */
    private function napsaInsurableEarnings(PayrollRun $run, PayrollItem $item): float
    {
        if ((float) $item->napsa_insurable > 0) {
            return round((float) $item->napsa_insurable, 2);
        }

        $rules = $run->statutoryRuleVersion;
        $base = ($rules?->napsa_base === 'basic') ? $item->basic_salary : $item->gross_pay;
        $ceiling = (float) ($rules?->napsa_insurable_ceiling ?? 0);

        return round($ceiling > 0 ? min($base, $ceiling) : $base, 2);
    }

    /**
     * Balanced double-entry summary of the run for the general ledger.
     *
     * @param  Collection<int, PayrollItem>  $items
     * @return array<int, array<int, mixed>>
     */
    private function journalRows(Collection $items): array
    {
        $sum = fn (string $field) => round((float) $items->sum($field), 2);

        $rows = [
            ['Salaries & wages expense', $sum('gross_pay'), null],
            ['Employer NAPSA expense', $sum('napsa_employer'), null],
            ['Employer NHIMA expense', $sum('nhima_employer'), null],
            ['Skills Development Levy expense', $sum('sdl_employer'), null],
            ['WCFCB expense', $sum('wcfcb_employer'), null],
            ['Gratuity expense', $sum('gratuity_accrual'), null],
            ['PAYE payable (ZRA)', null, $sum('paye')],
            ['NAPSA payable', null, round($sum('napsa_employee') + $sum('napsa_employer'), 2)],
            ['NHIMA payable', null, round($sum('nhima_employee') + $sum('nhima_employer'), 2)],
            ['SDL payable (ZRA)', null, $sum('sdl_employer')],
            ['WCFCB payable', null, $sum('wcfcb_employer')],
            ['Gratuity provision', null, $sum('gratuity_accrual')],
            ['Other deductions payable', null, $sum('voluntary_deductions_total')],
            ['Net salaries payable', null, $sum('net_pay')],
        ];

        $rows = array_values(array_filter($rows, fn ($row) => ($row[1] ?? 0) != 0 || ($row[2] ?? 0) != 0));
        $rows[] = ['Total', round(array_sum(array_column($rows, 1)), 2), round(array_sum(array_column($rows, 2)), 2)];

        return $rows;
    }

    /**
     * @return array{0: string, 1: array<int, array{0: string, 1: string}>, 2: array<int, array<int, mixed>>}
     */
    private function varianceReport(PayrollRun $run): array
    {
        $previous = $this->previousLockedRun($run);
        $previousItems = $previous ? $previous->items()->get()->keyBy('employee_id') : collect();

        $rows = $run->items->map(function (PayrollItem $item) use ($previousItems) {
            $before = $previousItems->get($item->employee_id);
            $prevGross = $before?->gross_pay;
            $prevNet = $before?->net_pay;
            $netChange = $prevNet === null ? null : round($item->net_pay - $prevNet, 2);

            return [
                $item->employee->staff_no, $item->employee->full_name,
                $prevGross, $item->gross_pay, $prevGross === null ? null : round($item->gross_pay - $prevGross, 2),
                $prevNet, $item->net_pay, $netChange,
                ($prevNet === null || $prevNet == 0.0) ? null : round($netChange / $prevNet * 100, 1),
                $before ? '' : 'New this run',
            ];
        });

        $current = $run->items->pluck('employee_id')->all();
        foreach ($previousItems->except($current) as $gone) {
            $gone->loadMissing('employee');
            $rows->push([$gone->employee?->staff_no, $gone->employee?->full_name, $gone->gross_pay, null, null, $gone->net_pay, null, null, null, 'Not in this run']);
        }

        return [
            "Variance_{$run->period}".($previous ? "_vs_{$previous->period}" : ''),
            [['Staff No', self::TEXT], ['Employee Name', self::TEXT], ['Previous Gross', self::MONEY], ['Current Gross', self::MONEY], ['Gross Change', self::MONEY],
                ['Previous Net', self::MONEY], ['Current Net', self::MONEY], ['Net Change', self::MONEY], ['Net Change %', self::NUMBER], ['Note', self::TEXT]],
            $rows->all(),
        ];
    }

    /**
     * @return array{0: string, 1: array<int, array{0: string, 1: string}>, 2: array<int, array<int, mixed>>}
     */
    private function gratuityReport(PayrollRun $run): array
    {
        $items = $run->items->filter(fn (PayrollItem $item) => $item->gratuity_accrual > 0);

        $accrued = PayrollItem::query()
            ->whereIn('employee_id', $items->pluck('employee_id'))
            ->whereKeyNot($items->modelKeys())
            ->whereHas('payrollRun', fn ($q) => $q->where('period', '<', $run->period)->whereIn('status', ['approved', 'paid']))
            ->selectRaw('employee_id, SUM(gratuity_accrual) as total')
            ->groupBy('employee_id')
            ->pluck('total', 'employee_id');

        $rows = $items->map(fn (PayrollItem $item) => [
            $item->employee->staff_no, $item->employee->full_name, $item->basic_salary, $item->gratuity_accrual,
            round((float) ($accrued[$item->employee_id] ?? 0) + $item->gratuity_accrual, 2),
        ]);

        return [
            "Gratuity_Ledger_{$run->period}",
            [['Staff No', self::TEXT], ['Employee Name', self::TEXT], ['Basic Salary (ZMW)', self::MONEY], ['Accrued This Run (ZMW)', self::MONEY], ['Accrued To Date (ZMW)', self::MONEY]],
            $this->withTotal($rows, [3, 4]),
        ];
    }

    private function previousLockedRun(PayrollRun $run): ?PayrollRun
    {
        return PayrollRun::query()
            ->where('period', '<', $run->period)
            ->where('sequence', 0)
            ->whereIn('status', ['approved', 'paid'])
            ->orderByDesc('period')
            ->first();
    }

    /**
     * @param  Collection<int, array<int, mixed>>  $rows
     * @param  array<int, int>  $moneyColumns
     * @return array<int, array<int, mixed>>
     */
    private function withTotal(Collection $rows, array $moneyColumns): array
    {
        if ($rows->isEmpty()) {
            return [];
        }

        $total = array_fill(0, count($rows->first()), null);
        $total[0] = 'Total';
        foreach ($moneyColumns as $column) {
            $total[$column] = round((float) $rows->sum(fn ($row) => (float) $row[$column]), 2);
        }

        return [...$rows->all(), $total];
    }

    /**
     * @param  array<int, array{0: string, 1: string}>  $columns
     * @param  array<int, array<int, mixed>>  $rows
     */
    private function streamCsv(string $filename, array $columns, array $rows): StreamedResponse
    {
        return response()->streamDownload(function () use ($columns, $rows) {
            $handle = fopen('php://output', 'w');
            // UTF-8 BOM so Microsoft Excel opens CSV cleanly
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, array_column($columns, 0));
            foreach ($rows as $row) {
                fputcsv($handle, array_map(fn ($value, $column) => match (true) {
                    $value === null => '',
                    $column[1] === self::MONEY => number_format((float) $value, 2, '.', ''),
                    default => (string) $value,
                }, $row, $columns));
            }
            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * @param  array<int, array{0: string, 1: string}>  $columns
     * @param  array<int, array<int, mixed>>  $rows
     * @param  array<int, array{title: string, columns: array<int, array{0: string, 1: string}>, rows: array<int, array<int, mixed>>}>  $extraSheets
     */
    private function streamXlsx(string $filename, array $columns, array $rows, array $extraSheets = []): StreamedResponse
    {
        return response()->streamDownload(function () use ($columns, $rows, $extraSheets) {
            $header = new Style(fontBold: true, fontColor: 'FFFFFF', backgroundColor: '05214F');
            $money = new Style(format: '#,##0.00');
            $text = new Style(format: '@');

            $path = tempnam(sys_get_temp_dir(), 'zsx');
            $writer = new XlsxWriter;
            $writer->openToFile($path);

            $writeRows = function (array $cols, array $data) use ($writer, $header, $money, $text) {
                $writer->addRow(new Row(array_map(fn ($column) => new StringCell($column[0], $header), $cols)));

                foreach ($data as $row) {
                    $writer->addRow(new Row(array_map(fn ($value, $column) => match (true) {
                        $value === null || $value === '' => Cell::fromValue(''),
                        $column[1] === self::MONEY => new NumericCell(round((float) $value, 2), $money),
                        $column[1] === self::NUMBER => new NumericCell((float) $value),
                        is_numeric($value) && $column[1] === self::TEXT => new StringCell((string) $value, $text),
                        default => new StringCell((string) $value),
                    }, $row, $cols)));
                }
            };

            $writeRows($columns, $rows);

            foreach ($extraSheets as $sheet) {
                $newSheet = $writer->addNewSheetAndMakeItCurrent();
                $newSheet->setName(substr($sheet['title'], 0, 31));
                $writeRows($sheet['columns'], $sheet['rows']);
            }

            $writer->close();
            readfile($path);
            @unlink($path);
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /**
     * Authority-exact portal upload CSV layouts (GemarPay handover §10):
     * - napsa-portal: no header by default, split Surname/First/Other, DOB DD/MM/YYYY
     * - nhima-portal: no header by default, split Surname/First/Other, DOB DD/MM/YYYY
     * - zra-paye-portal: camelCase header by default, PERMANENT / TEMPORAL, excludes gratuity
     */
    public function exportPortalCsv(PayrollRun $run, string $type, ?bool $includeHeader = null): StreamedResponse
    {
        abort_unless(in_array($type, ['napsa-portal', 'nhima-portal', 'zra-paye-portal'], true), 404);
        $items = $this->monthItems($run);
        $run->loadMissing('company');
        [$year, $month] = explode('-', $run->period);
        $defaultHeader = $type === 'zra-paye-portal';
        $withHeader = $includeHeader ?? $defaultHeader;

        $splitName = function (string $first, string $last): array {
            $parts = preg_split('/\s+/', trim($first)) ?: [''];

            return [
                'surname' => trim($last),
                'first' => $parts[0] ?? '',
                'other' => implode(' ', array_slice($parts, 1)),
            ];
        };

        [$filename, $headers, $rows] = match ($type) {
            'napsa-portal' => [
                "NAPSA_Portal_{$run->period}.csv",
                ['Employer Number', 'Year', 'Month', 'SSN', 'NRC', 'Surname', 'First Name', 'Other Name', 'DOB', 'Gross Salary', 'Employers', 'Employees'],
                $items->reject(fn (PayrollItem $i) => (bool) $i->employee?->napsa_exempt)->map(function (PayrollItem $i) use ($run, $year, $month, $splitName) {
                    $e = $i->employee;
                    $n = $splitName((string) $e->first_name, (string) $e->last_name);

                    return [
                        $run->company?->napsa_employer_no ?? '',
                        $year,
                        (int) $month,
                        $e->napsa_ssn ?? '',
                        $e->nrc_number ?? '',
                        $n['surname'],
                        $n['first'],
                        $n['other'],
                        $e->date_of_birth?->format('d/m/Y') ?? '',
                        number_format((float) $i->gross_pay, 2, '.', ''),
                        number_format((float) $i->napsa_employer, 2, '.', ''),
                        number_format((float) $i->napsa_employee, 2, '.', ''),
                    ];
                })->values()->all(),
            ],
            'nhima-portal' => [
                "NHIMA_Portal_{$run->period}.csv",
                ['Employer Account Number', 'Year', 'Month', 'NHIMA Membership No', 'NRC', 'Surname', 'First Name', 'Other Name', 'DOB', 'Basic Pay', 'Employer Share', 'Employee Share'],
                $items->map(function (PayrollItem $i) use ($run, $year, $month, $splitName) {
                    $e = $i->employee;
                    $n = $splitName((string) $e->first_name, (string) $e->last_name);

                    return [
                        $run->company?->nhima_employer_no ?? '',
                        $year,
                        (int) $month,
                        $e->nhima_number ?? '',
                        $e->nrc_number ?? '',
                        $n['surname'],
                        $n['first'],
                        $n['other'],
                        $e->date_of_birth?->format('d/m/Y') ?? '',
                        number_format((float) $i->basic_salary, 2, '.', ''),
                        number_format((float) $i->nhima_employer, 2, '.', ''),
                        number_format((float) $i->nhima_employee, 2, '.', ''),
                    ];
                })->values()->all(),
            ],
            'zra-paye-portal' => [
                "ZRA_PAYE_Portal_{$run->period}.csv",
                ['tpin', 'employmentNature', 'grossEmoluments', 'chargeableEmoluments', 'totalTaxCredit', 'taxDeducted', 'taxAdjusted'],
                $items->map(function (PayrollItem $i) {
                    $e = $i->employee;
                    $nature = $e->activeContract?->contract_type === 'permanent' ? 'PERMANENT' : 'TEMPORAL';

                    return [
                        $e->tpin ?? '',
                        $nature,
                        number_format((float) $i->gross_pay, 2, '.', ''),
                        number_format((float) $i->taxable_pay, 2, '.', ''),
                        '0.00',
                        number_format((float) $i->paye, 2, '.', ''),
                        '0.00',
                    ];
                })->values()->all(),
            ],
        };

        return response()->streamDownload(function () use ($withHeader, $headers, $rows) {
            $out = fopen('php://output', 'w');
            if ($withHeader) {
                fputcsv($out, $headers);
            }
            foreach ($rows as $row) {
                fputcsv($out, $row);
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
