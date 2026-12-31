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

        return view('admin.reports.builder', [
            'runs' => $runs,
            'fields' => CustomReportService::AVAILABLE_FIELDS,
        ]);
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
