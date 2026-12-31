<?php

namespace App\Services\Payroll;

use App\Models\PayComponent;
use App\Models\PayrollItem;
use App\Models\PayrollRun;
use App\Support\Spreadsheet;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use OpenSpout\Common\Entity\Cell\NumericCell;
use OpenSpout\Common\Entity\Cell\StringCell;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;
use RuntimeException;

/**
 * Month-end variable inputs for a draft payroll run, from one spreadsheet: overtime hours,
 * unpaid days and amounts for any pay component (bonus, commission, advances…) by its code.
 *
 * Blank cells leave a payslip unchanged; 0 removes that one-off line. Each changed payslip is
 * recalculated through PayrollRunService::updateItem, so tax, anomalies and totals stay correct.
 */
class PayrollInputImportService
{
    private const BASE_COLUMNS = [
        'overtime_normal_hours' => ['Overtime hours (1.5x)', ['overtime', 'ot', 'ot hours', 'overtime hours', 'overtime hours 1 5x', 'normal ot']],
        'overtime_holiday_hours' => ['Holiday overtime hours (2x)', ['holiday ot', 'holiday overtime', 'holiday overtime hours 2x', 'double time', 'sunday ot']],
        'unpaid_leave_days' => ['Unpaid days', ['unpaid days', 'unpaid leave', 'unpaid leave days', 'absent days', 'days absent', 'lwop']],
    ];

    public function __construct(private readonly PayrollRunService $runs) {}

    /** Pre-filled template: every payslip in the run, current values and one column per active pay component. */
    public function writeTemplate(PayrollRun $run, string $path): void
    {
        $run->loadMissing('items.employee', 'items.lines');
        $components = PayComponent::active()->get();

        $header = new Style(fontBold: true, fontColor: 'FFFFFF', backgroundColor: '05214F');
        $locked = new Style(fontColor: '64748B');

        $writer = new XlsxWriter;
        $writer->openToFile($path);
        $writer->addRow(new Row(array_map(fn ($label) => new StringCell($label, $header), [
            'Staff No', 'Employee',
            ...array_column(self::BASE_COLUMNS, 0),
            ...$components->map(fn ($c) => "{$c->code} - {$c->name}")->all(),
        ])));

        foreach ($run->items->sortBy(fn ($item) => $item->employee->staff_no) as $item) {
            $oneOff = $item->lines->keyBy('code');
            $cells = [
                new StringCell((string) $item->employee->staff_no, $locked),
                new StringCell($item->employee->full_name, $locked),
                new NumericCell((float) $item->overtime_normal_hours),
                new NumericCell((float) $item->overtime_holiday_hours),
                new NumericCell((float) $item->unpaid_leave_days),
            ];
            foreach ($components as $component) {
                $line = $oneOff->get($component->code);
                $cells[] = $line && $line->source === 'one_off' && $line->calculation_type === 'fixed'
                    ? new NumericCell((float) $line->rate)
                    : new StringCell('');
            }
            $writer->addRow(new Row($cells));
        }

        $writer->close();
    }

    /**
     * @return array{updated: int, unchanged: int, unknown_staff: array<int, string>, ignored_columns: array<int, string>, errors: array<int, string>}
     */
    public function apply(PayrollRun $run, UploadedFile $file): array
    {
        if ($run->isLocked()) {
            throw new RuntimeException('This payroll is approved and locked.');
        }

        $rows = Spreadsheet::read($file, 5000);
        if (count($rows) < 2) {
            throw new RuntimeException('The file needs a header row and at least one employee.');
        }

        $headers = array_shift($rows);
        $components = PayComponent::query()->get()->keyBy(fn ($c) => strtoupper($c->code));
        [$staffColumn, $columns, $ignored] = $this->mapColumns($headers, $components);
        if ($staffColumn === null) {
            throw new RuntimeException('Add a "Staff No" column so we know which payslip each row belongs to.');
        }

        $items = $run->items()->with(['employee', 'lines'])->get()->keyBy(fn ($item) => strtoupper((string) $item->employee->staff_no));
        $report = ['updated' => 0, 'unchanged' => 0, 'unknown_staff' => [], 'ignored_columns' => $ignored, 'errors' => []];

        DB::transaction(function () use ($rows, $staffColumn, $columns, $components, $items, &$report) {
            foreach ($rows as $i => $row) {
                $staffNo = strtoupper(trim($row[$staffColumn] ?? ''));
                if ($staffNo === '') {
                    continue;
                }
                $item = $items->get($staffNo);
                if (! $item) {
                    $report['unknown_staff'][] = $row[$staffColumn];

                    continue;
                }

                $changes = [];
                foreach ($columns as $index => $target) {
                    $raw = trim(str_replace([',', ' '], '', $row[$index] ?? ''));
                    if ($raw === '') {
                        continue;
                    }
                    if (! is_numeric($raw) || (float) $raw < 0) {
                        $report['errors'][] = 'Line '.($i + 2).": \"{$row[$index]}\" is not a valid amount.";

                        continue 2;
                    }
                    $changes[$target] = (float) $raw;
                }

                if ($changes === [] || ! $this->applyToItem($item, $changes, $components)) {
                    $report['unchanged']++;

                    continue;
                }
                $report['updated']++;
            }
        });

        // Record batch history for maker-checker audit trail (non-blocking if auth context is absent).
        if (class_exists(\App\Models\PayrollInputBatch::class)) {
            \App\Models\PayrollInputBatch::create([
                'company_profile_id' => $run->company_profile_id,
                'payroll_run_id' => $run->id,
                'filename' => method_exists($file, 'getClientOriginalName') ? $file->getClientOriginalName() : basename((string) $file),
                'line_count' => (int) ($report['updated'] ?? 0),
                'flagged_count' => count($report['errors'] ?? []) + count($report['unknown_staff'] ?? []),
                'status' => 'pending',
                'imported_by' => \Illuminate\Support\Facades\Auth::id(),
            ]);
        }

        return $report;
    }

    /**
     * @param  array<int, string>  $headers
     * @param  Collection<string, PayComponent>  $components
     * @return array{0: ?int, 1: array<int, string>, 2: array<int, string>}
     */
    private function mapColumns(array $headers, Collection $components): array
    {
        $staffColumn = null;
        $columns = [];
        $ignored = [];

        foreach ($headers as $index => $header) {
            $normalized = Spreadsheet::normalizeHeader($header);
            if ($staffColumn === null && in_array($normalized, ['staff no', 'staff number', 'employee no', 'emp no', 'employee id', 'man no'], true)) {
                $staffColumn = $index;

                continue;
            }
            if (in_array($normalized, ['employee', 'name', 'employee name', 'full name'], true)) {
                continue;
            }
            foreach (self::BASE_COLUMNS as $field => [$label, $synonyms]) {
                if (in_array($normalized, [...$synonyms, Spreadsheet::normalizeHeader($label)], true)) {
                    $columns[$index] = $field;

                    continue 2;
                }
            }
            $code = strtoupper(trim(explode(' - ', $header, 2)[0]));
            if ($components->has($code)) {
                $columns[$index] = 'component:'.$code;

                continue;
            }
            if (trim($header) !== '') {
                $ignored[] = $header;
            }
        }

        return [$staffColumn, $columns, $ignored];
    }

    /**
     * @param  array<string, float>  $changes
     * @param  Collection<string, PayComponent>  $components
     */
    private function applyToItem(PayrollItem $item, array $changes, Collection $components): bool
    {
        $lines = $item->lines->map(fn ($l) => $l->only([
            'pay_component_id', 'category', 'code', 'name', 'calculation_type', 'rate', 'quantity',
            'is_taxable', 'is_pro_rata', 'consent_signed', 'source', 'save_to_contract', 'notes',
        ]))->values()->all();
        $before = json_encode([$lines, (float) $item->overtime_normal_hours, (float) $item->overtime_holiday_hours, (float) $item->unpaid_leave_days]);

        $inputs = [
            'working_days_in_month' => $item->working_days_in_month,
            'unpaid_leave_days' => $changes['unpaid_leave_days'] ?? (float) $item->unpaid_leave_days,
            'overtime_normal_hours' => $changes['overtime_normal_hours'] ?? (float) $item->overtime_normal_hours,
            'overtime_holiday_hours' => $changes['overtime_holiday_hours'] ?? (float) $item->overtime_holiday_hours,
        ];

        foreach ($changes as $target => $amount) {
            if (! str_starts_with($target, 'component:')) {
                continue;
            }
            $component = $components->get(substr($target, 10));
            $existing = collect($lines)->search(fn ($l) => strtoupper((string) $l['code']) === $component->code);

            if ($amount == 0.0) {
                // 0 clears a one-off amount; recurring contract lines are left alone.
                if ($existing !== false && $lines[$existing]['source'] === 'one_off') {
                    array_splice($lines, $existing, 1);
                }

                continue;
            }

            $line = [
                'pay_component_id' => $component->id,
                'category' => $component->category,
                'code' => $component->code,
                'name' => $component->name,
                'calculation_type' => 'fixed',
                'rate' => $amount,
                'quantity' => 1,
                'is_taxable' => $component->category === 'earning' ? (bool) $component->is_taxable : false,
                'is_pro_rata' => false,
                // Deductions needing written consent (ECA s.68) stay flagged until HR confirms consent.
                'consent_signed' => $component->category === 'earning' || ! $component->requires_consent,
                'source' => 'one_off',
                'save_to_contract' => false,
                'notes' => 'Imported '.now()->format('d M Y'),
            ];
            if ($existing !== false) {
                $lines[$existing] = array_merge($lines[$existing], array_intersect_key($line, array_flip(['calculation_type', 'rate', 'quantity', 'notes'])));
            } else {
                $lines[] = $line;
            }
        }

        $after = json_encode([$lines, $inputs['overtime_normal_hours'], $inputs['overtime_holiday_hours'], $inputs['unpaid_leave_days']]);
        if ($after === $before) {
            return false;
        }

        $this->runs->updateItem($item, [...$inputs, 'lines' => $lines]);

        return true;
    }
}
