<?php

namespace App\Http\Controllers;

use App\Models\AnomalyFlag;
use App\Models\PayrollItem;
use App\Models\PayrollRun;
use App\Services\Payroll\PayrollRunService;
use App\Services\Payroll\PayslipDeliveryService;
use App\Services\Payroll\PayslipPdfService;
use App\Services\Payroll\StatutoryExportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class PayrollRunController extends Controller
{
    public function __construct(
        private readonly PayrollRunService $runService,
        private readonly PayslipPdfService $pdfService,
        private readonly PayslipDeliveryService $deliveryService,
        private readonly StatutoryExportService $exportService,
    ) {}

    public function index(): View
    {
        $runs = PayrollRun::withCount(['items', 'anomalyFlags as open_anomalies_count' => fn ($q) => $q->whereNull('resolved_at')])
            ->orderByDesc('period')
            ->get();

        return view('admin.payroll.index', compact('runs'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'period' => ['required', 'regex:/^\d{4}-\d{2}$/', 'unique:payroll_runs,period'],
            'pay_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $run = $this->runService->createDraftRun($data['period'], $data['pay_date'] ?? null, $data['notes'] ?? null);

            return redirect()->route('payroll.show', $run)->with('success', "Draft payroll run for {$run->period} generated and scanned for anomalies.");
        } catch (Throwable $e) {
            return back()->withErrors(['period' => $e->getMessage()]);
        }
    }

    public function show(PayrollRun $payrollRun): View
    {
        $payrollRun->load([
            'statutoryRuleVersion',
            'items.employee.activeContract',
            'items.deliveries',
            'anomalyFlags.employee',
            'approver',
        ]);

        $whatsappLinks = [];
        foreach ($payrollRun->items as $item) {
            $whatsappLinks[$item->id] = $this->deliveryService->buildWhatsAppShareUrl($item);
        }

        return view('admin.payroll.show', [
            'run' => $payrollRun,
            'whatsappLinks' => $whatsappLinks,
        ]);
    }

    public function updateItem(Request $request, PayrollItem $payrollItem): RedirectResponse
    {
        $data = $request->validate([
            'unpaid_leave_days' => ['required', 'numeric', 'min:0', 'max:31'],
            'overtime_normal_hours' => ['required', 'numeric', 'min:0', 'max:200'],
            'overtime_holiday_hours' => ['required', 'numeric', 'min:0', 'max:200'],
            'bonus' => ['required', 'numeric', 'min:0'],
        ]);

        try {
            $this->runService->updateItem($payrollItem, $data);

            return back()->with('success', "Recalculated {$payrollItem->employee->full_name} and re-ran smart anomaly checks.");
        } catch (Throwable $e) {
            return back()->withErrors(['item' => $e->getMessage()]);
        }
    }

    public function resolveAnomaly(Request $request, AnomalyFlag $anomalyFlag): RedirectResponse
    {
        $data = $request->validate([
            'resolution_note' => ['required', 'string', 'max:500'],
        ]);

        $anomalyFlag->update([
            'resolved_at' => now(),
            'resolved_by' => Auth::id(),
            'resolution_note' => $data['resolution_note'],
        ]);

        return back()->with('success', 'Anomaly resolved and logged in audit trail.');
    }

    public function approve(PayrollRun $payrollRun): RedirectResponse
    {
        try {
            $this->runService->approveRun($payrollRun, Auth::user());

            // Pre-generate PDFs for all items on approval
            foreach ($payrollRun->items as $item) {
                $this->pdfService->generate($item, true);
            }

            return back()->with('success', "Payroll {$payrollRun->period} approved, locked, and PDF payslips generated.");
        } catch (Throwable $e) {
            return back()->withErrors(['approve' => $e->getMessage()]);
        }
    }

    public function markPaid(PayrollRun $payrollRun): RedirectResponse
    {
        if ($payrollRun->status !== 'approved') {
            return back()->withErrors(['paid' => 'Approve the payroll run before marking it paid.']);
        }

        $payrollRun->update(['status' => 'paid']);

        return back()->with('success', "Payroll {$payrollRun->period} marked as PAID.");
    }

    public function downloadPayslip(PayrollItem $payrollItem): BinaryFileResponse
    {
        $user = Auth::user();
        if (! $user->isAdmin() && $payrollItem->employee->user_id !== $user->id) {
            abort(403);
        }

        $path = $this->pdfService->generate($payrollItem);

        return response()->download(
            Storage::disk('local')->path($path),
            "Payslip-{$payrollItem->employee->staff_no}-{$payrollItem->payrollRun->period}.pdf"
        );
    }

    public function signedDownloadPayslip(PayrollItem $payrollItem): BinaryFileResponse
    {
        $path = $this->pdfService->generate($payrollItem);

        return response()->download(
            Storage::disk('local')->path($path),
            "Payslip-{$payrollItem->employee->staff_no}-{$payrollItem->payrollRun->period}.pdf"
        );
    }

    public function sendEmail(PayrollItem $payrollItem): RedirectResponse
    {
        $delivery = $this->deliveryService->sendEmail($payrollItem);

        if ($delivery->status === 'sent') {
            return back()->with('success', "Payslip email dispatched to {$delivery->recipient}.");
        }

        return back()->withErrors(['email' => "Email failed for {$payrollItem->employee->full_name}: {$delivery->error_message}"]);
    }

    public function sendAllEmails(PayrollRun $payrollRun): RedirectResponse
    {
        $payrollRun->load('items.employee');
        $sent = 0;
        $failed = 0;

        foreach ($payrollRun->items as $item) {
            $delivery = $this->deliveryService->sendEmail($item);
            if ($delivery->status === 'sent') {
                $sent++;
            } else {
                $failed++;
            }
        }

        return back()->with('success', "Batch email dispatch finished: {$sent} sent, {$failed} failed.");
    }

    public function openWhatsApp(PayrollItem $payrollItem): RedirectResponse
    {
        $url = $this->deliveryService->buildWhatsAppShareUrl($payrollItem);
        if (! $url) {
            return back()->withErrors(['whatsapp' => 'Employee has no WhatsApp phone number configured.']);
        }

        $this->deliveryService->logWhatsAppShare($payrollItem);

        return redirect()->away($url);
    }

    public function export(PayrollRun $payrollRun, string $type): StreamedResponse
    {
        return $this->exportService->exportCsv($payrollRun, $type);
    }
}
