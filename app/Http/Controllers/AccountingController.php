<?php

namespace App\Http\Controllers;

use App\Models\AccountingAccount;
use App\Models\PayrollRun;
use App\Services\Payroll\AccountingJournalService;
use App\Services\Payroll\CustomReportService;
use App\Services\Payroll\LiabilityScheduleService;
use App\Services\Payroll\PayslipPdfService;
use App\Services\Payroll\StatutoryExportService;
use App\Support\Tenant;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;
use ZipArchive;

class AccountingController extends Controller
{
    public function index(AccountingJournalService $journals): View
    {
        $companyId = Tenant::id();
        $map = AccountingAccount::mapFor($companyId);
        $runs = PayrollRun::orderByDesc('period')->orderByDesc('id')->limit(12)->get();
        $latestRun = $runs->first();

        return view('admin.accounting.index', [
            'map' => $map,
            'runs' => $runs,
            'latestRun' => $latestRun,
            'payrollJournal' => $latestRun ? $journals->payrollJournal($latestRun) : null,
            'bankJournal' => $latestRun ? $journals->bankPaymentJournal($latestRun) : null,
        ]);
    }

    public function updateAccounts(Request $request): RedirectResponse
    {
        $companyId = Tenant::id();
        $accounts = $request->validate([
            'accounts' => ['required', 'array'],
            'accounts.*.code' => ['required', 'string', 'max:30'],
            'accounts.*.name' => ['required', 'string', 'max:120'],
        ])['accounts'];

        foreach (AccountingAccount::DEFAULTS as $key => $def) {
            if (! isset($accounts[$key])) {
                continue;
            }
            AccountingAccount::withoutGlobalScopes()->updateOrCreate(
                ['company_profile_id' => $companyId, 'mapping_key' => $key],
                [
                    'account_code' => trim($accounts[$key]['code']),
                    'account_name' => trim($accounts[$key]['name']),
                    'category' => $def['category'],
                ]
            );
        }

        return back()->with('success', 'Chart of accounts mapping updated.');
    }

    public function exportJournal(PayrollRun $payrollRun, string $type, AccountingJournalService $journals): StreamedResponse
    {
        abort_unless(in_array($type, ['payroll', 'bank'], true), 404);
        $journal = $type === 'bank'
            ? $journals->bankPaymentJournal($payrollRun)
            : $journals->payrollJournal($payrollRun);
        $prefix = $type === 'bank' ? 'Bank_Payment_Journal' : 'Payroll_Journal';

        return $journals->streamCsv("{$prefix}_{$payrollRun->period}.csv", $journal);
    }

    public function exportPortalReturn(Request $request, PayrollRun $payrollRun, string $type, StatutoryExportService $exports): StreamedResponse
    {
        $includeHeader = $request->has('headers') ? $request->boolean('headers') : null;

        return $exports->exportPortalCsv($payrollRun, $type, $includeHeader);
    }

    public function approvalPack(
        PayrollRun $payrollRun,
        AccountingJournalService $journals,
        LiabilityScheduleService $liabilities
    ) {
        $payrollRun->loadMissing(['company', 'items.employee', 'items.lines', 'anomalyFlags']);

        return Pdf::loadView('pdf.approval-pack', [
            'run' => $payrollRun,
            'company' => $payrollRun->company ?? Tenant::company(),
            'payrollJournal' => $journals->payrollJournal($payrollRun),
            'bankJournal' => $journals->bankPaymentJournal($payrollRun),
            'liabilities' => $liabilities->forRun($payrollRun),
        ])->setPaper('a4', 'landscape')->download("Approval_Pack_{$payrollRun->period}.pdf");
    }

    public function liabilities(PayrollRun $payrollRun, LiabilityScheduleService $liabilities): View
    {
        return view('admin.payroll.liabilities', [
            'run' => $payrollRun,
            'schedule' => $liabilities->forRun($payrollRun),
        ]);
    }

    public function reconciliation(PayrollRun $payrollRun): View
    {
        $payrollRun->loadMissing('items');
        $filings = \App\Models\StatutoryFiling::where('period', $payrollRun->period)->get()->keyBy('agency');

        $agencies = [
            'PAYE' => round((float) $payrollRun->items->sum('paye'), 2),
            'NAPSA' => round((float) $payrollRun->items->sum(fn ($i) => $i->napsa_employee + $i->napsa_employer), 2),
            'NHIMA' => round((float) $payrollRun->items->sum(fn ($i) => $i->nhima_employee + $i->nhima_employer), 2),
            'SDL' => round((float) $payrollRun->items->sum('sdl_employer'), 2),
        ];

        $rows = [];
        foreach ($agencies as $agency => $calculated) {
            $filing = $filings->get($agency);
            $paid = $filing && in_array($filing->status, ['filed', 'paid'], true)
                ? round((float) ($filing->amount_due ?? $calculated), 2)
                : 0.0;
            $variance = round($calculated - $paid, 2);

            $rows[] = [
                'agency' => $agency,
                'calculated' => $calculated,
                'paid' => $paid,
                'variance' => $variance,
                'status' => abs($variance) < 0.01 ? 'Reconciled' : ($filing?->status === 'filed' ? 'Variance' : 'Pending'),
            ];
        }

        return view('admin.accounting.reconciliation', [
            'run' => $payrollRun,
            'rows' => $rows,
        ]);
    }

    public function liabilitiesCsv(PayrollRun $payrollRun, LiabilityScheduleService $liabilities): StreamedResponse
    {
        $schedule = $liabilities->forRun($payrollRun);

        return response()->streamDownload(function () use ($schedule) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Staff No', 'Employee', 'Gratuity Opening', 'Gratuity Accrued', 'Gratuity Closing', 'Leave Open (Days)', 'Leave Accrued (Days)', 'Leave Taken (Days)', 'Leave Closing (Days)', 'Daily Rate (ZMW)', 'Leave Provision (ZMW)']);
            foreach ($schedule['rows'] as $row) {
                fputcsv($out, [
                    $row['staff_no'],
                    $row['employee_name'],
                    number_format($row['gratuity_opening'], 2, '.', ''),
                    number_format($row['gratuity_accrued'], 2, '.', ''),
                    number_format($row['gratuity_closing'], 2, '.', ''),
                    number_format($row['leave_opening_days'], 2, '.', ''),
                    number_format($row['leave_accrued_days'], 2, '.', ''),
                    number_format($row['leave_taken_days'], 2, '.', ''),
                    number_format($row['leave_closing_days'], 2, '.', ''),
                    number_format($row['daily_rate'], 2, '.', ''),
                    number_format($row['leave_closing_zmw'], 2, '.', ''),
                ]);
            }
            fclose($out);
        }, "Liability_Schedule_{$payrollRun->period}.csv", ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function remittanceSchedule(PayrollRun $payrollRun): StreamedResponse
    {
        $payrollRun->loadMissing(['items.employee', 'items.lines']);
        $grouped = [];

        foreach ($payrollRun->items as $item) {
            foreach ($item->lines->where('category', 'deduction') as $line) {
                $name = trim((string) $line->name);
                if ($name === '') {
                    continue;
                }
                if (! isset($grouped[$name])) {
                    $grouped[$name] = ['total' => 0.0, 'employees' => 0];
                }
                $grouped[$name]['total'] += (float) $line->amount;
                $grouped[$name]['employees']++;
            }
        }
        ksort($grouped);

        return response()->streamDownload(function () use ($grouped) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Deduction / Institution', 'Employees', 'Total Remittance (ZMW)']);
            foreach ($grouped as $name => $meta) {
                fputcsv($out, [$name, $meta['employees'], number_format($meta['total'], 2, '.', '')]);
            }
            fclose($out);
        }, "Remittance_Schedule_{$payrollRun->period}.csv", ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function payslipsZip(PayrollRun $payrollRun, PayslipPdfService $pdfs): BinaryFileResponse
    {
        $payrollRun->loadMissing(['items.employee']);
        $tmpDir = storage_path('app/tmp');
        if (! is_dir($tmpDir)) {
            mkdir($tmpDir, 0775, true);
        }
        $zipPath = "{$tmpDir}/Payslips_{$payrollRun->period}_{$payrollRun->id}.zip";

        $zip = new ZipArchive;
        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            abort(500, 'Could not create payslips ZIP archive.');
        }

        foreach ($payrollRun->items as $item) {
            $pdf = $pdfs->make($item);
            $safe = Str::slug(($item->employee?->staff_no ?: 'emp').'-'.($item->employee?->full_name ?: $item->id), '_');
            $zip->addFromString("{$safe}_{$payrollRun->period}.pdf", $pdf->output());
        }
        $zip->close();

        return response()->download($zipPath, "Payslips_{$payrollRun->period}.zip")->deleteFileAfterSend(true);
    }

    public function reportBuilder(): View
    {
        $runs = PayrollRun::orderByDesc('period')->orderByDesc('id')->limit(12)->get();
        $savedReports = \App\Models\SavedReport::orderByDesc('id')->get();

        return view('admin.reports.builder', [
            'runs' => $runs,
            'fields' => CustomReportService::AVAILABLE_FIELDS,
            'savedReports' => $savedReports,
        ]);
    }

    public function saveReport(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'fields' => ['required', 'array', 'min:1'],
            'fields.*' => ['required', 'string'],
            'department' => ['nullable', 'string'],
            'branch' => ['nullable', 'string'],
            'cost_centre' => ['nullable', 'string'],
            'contract_type' => ['nullable', 'string'],
            'include_header' => ['nullable', 'boolean'],
        ]);

        \App\Models\SavedReport::create([
            'name' => $data['name'],
            'fields' => array_values($data['fields']),
            'filters' => [
                'department' => $data['department'] ?? null,
                'branch' => $data['branch'] ?? null,
                'cost_centre' => $data['cost_centre'] ?? null,
                'contract_type' => $data['contract_type'] ?? null,
            ],
            'include_header' => $request->boolean('include_header', true),
            'created_by' => $request->user()?->id,
        ]);

        return back()->with('success', "Saved report layout \"{$data['name']}\".");
    }

    public function deleteReport(\App\Models\SavedReport $savedReport): RedirectResponse
    {
        $savedReport->delete();

        return back()->with('success', 'Saved report removed.');
    }

    public function missingDetails(): View
    {
        $employees = \App\Models\Employee::where('status', 'active')->orderBy('staff_no')->get();
        $gaps = $employees->map(function ($e) {
            $missing = array_values(array_filter([
                blank($e->tpin) ? 'TPIN' : null,
                (! $e->napsa_exempt && blank($e->napsa_ssn)) ? 'NAPSA SSN' : null,
                blank($e->nhima_number) ? 'NHIMA #' : null,
                ! $e->date_of_birth ? 'Date of Birth' : null,
                (($e->payment_method ?? 'bank') !== 'cash' && blank($e->bank_account_no)) ? 'Account / MoMo #' : null,
            ]));

            return ['employee' => $e, 'missing' => $missing];
        })->filter(fn ($row) => ! empty($row['missing']))->values();

        return view('admin.reports.missing-details', [
            'gaps' => $gaps,
            'totalActive' => $employees->count(),
        ]);
    }

    public function pivotSummary(Request $request, PayrollRun $payrollRun): View
    {
        $groupBy = in_array($request->query('group_by'), ['department', 'branch', 'cost_centre', 'project'], true)
            ? (string) $request->query('group_by')
            : 'department';

        $payrollRun->loadMissing('items.employee');
        $groups = [];
        foreach ($payrollRun->items as $item) {
            $key = trim((string) ($item->employee?->{$groupBy} ?? '')) ?: 'Unassigned';
            if (! isset($groups[$key])) {
                $groups[$key] = ['headcount' => 0, 'basic' => 0.0, 'gross' => 0.0, 'paye' => 0.0, 'napsa' => 0.0, 'nhima' => 0.0, 'net' => 0.0];
            }
            $groups[$key]['headcount']++;
            $groups[$key]['basic'] += (float) $item->basic_salary;
            $groups[$key]['gross'] += (float) $item->gross_pay;
            $groups[$key]['paye'] += (float) $item->paye;
            $groups[$key]['napsa'] += (float) ($item->napsa_employee + $item->napsa_employer);
            $groups[$key]['nhima'] += (float) ($item->nhima_employee + $item->nhima_employer);
            $groups[$key]['net'] += (float) $item->net_pay;
        }
        ksort($groups);

        return view('admin.reports.pivot', [
            'run' => $payrollRun,
            'groupBy' => $groupBy,
            'groups' => $groups,
        ]);
    }

    public function reverseRun(Request $request, PayrollRun $payrollRun): RedirectResponse
    {
        $reason = $request->validate(['reason' => ['required', 'string', 'max:255']])['reason'];
        if (! in_array($payrollRun->status, ['approved', 'paid'], true)) {
            return back()->withErrors(['payroll' => 'Only approved or paid payroll runs can be marked reversed.']);
        }

        $payrollRun->forceFill([
            'status' => 'reversed',
            'reversed_at' => now(),
            'reversed_by' => $request->user()?->id,
            'reversal_reason' => $reason,
        ])->save();

        \App\Models\ActivityLog::record('payroll', "Reversed payroll run {$payrollRun->period}: {$reason}", route('payroll.show', $payrollRun));

        return back()->with('success', "Payroll run {$payrollRun->period} marked as reversed (preserved in audit history).");
    }

    public function decideBatch(Request $request, \App\Models\PayrollInputBatch $batch): RedirectResponse
    {
        $action = $request->validate(['action' => ['required', 'in:approve,reject']])['action'];
        if ($batch->status !== 'pending') {
            return back()->withErrors(['batch' => 'This input batch has already been decided.']);
        }
        $company = Tenant::company();
        if ($action === 'approve' && $company?->require_dual_approval && $batch->imported_by === $request->user()?->id) {
            return back()->withErrors(['batch' => 'Another admin must approve a batch you imported (dual approval is on).']);
        }

        $batch->update([
            'status' => $action === 'approve' ? 'approved' : 'rejected',
            'approved_by' => $request->user()?->id,
            'approved_at' => now(),
        ]);

        return back()->with('success', "Input batch marked {$batch->status}.");
    }

    public function exportCustomReport(Request $request, CustomReportService $builder): StreamedResponse
    {
        $data = $request->validate([
            'payroll_run_id' => ['required', 'integer'],
            'fields' => ['required', 'array', 'min:1'],
            'fields.*' => ['required', 'string'],
            'headings' => ['nullable', 'array'],
            'department' => ['nullable', 'string'],
            'branch' => ['nullable', 'string'],
            'cost_centre' => ['nullable', 'string'],
            'contract_type' => ['nullable', 'string'],
            'include_header' => ['nullable', 'boolean'],
        ]);

        $run = PayrollRun::findOrFail($data['payroll_run_id']);
        $columns = [];
        foreach ($data['fields'] as $idx => $field) {
            $columns[] = [
                'field' => $field,
                'heading' => $data['headings'][$idx] ?? null,
            ];
        }

        return $builder->streamCsv(
            $run,
            $columns,
            [
                'department' => $data['department'] ?? null,
                'branch' => $data['branch'] ?? null,
                'cost_centre' => $data['cost_centre'] ?? null,
                'contract_type' => $data['contract_type'] ?? null,
            ],
            $request->boolean('include_header', true)
        );
    }
}
