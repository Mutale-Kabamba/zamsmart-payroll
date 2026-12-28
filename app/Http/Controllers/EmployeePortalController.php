<?php

namespace App\Http\Controllers;

use App\Support\Tenant;
use App\Models\EmployeeDocument;
use App\Models\BankDetailChange;
use App\Models\ContractDocument;
use App\Models\EmployeeLoan;
use App\Models\LeaveRequest;
use App\Models\PayrollItem;
use App\Services\EmployeeDocumentService;
use App\Services\BankDetailChangeService;
use App\Services\LoanService;
use App\Services\LeaveService;
use App\Services\ContractDocumentService;
use App\Support\LeaveCalendar;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class EmployeePortalController extends Controller
{
    public function __construct(
        private readonly EmployeeDocumentService $documentService,
    ) {}

    public function index(): View
    {
        $employee = Auth::user()->employee()->with('activeContract')->first();

        if (! $employee) {
            return view('portal.unlinked');
        }

        $payslips = $this->employeePayslips($employee->id);
        $ytd = $this->buildYtd($payslips);

        $documents = $this->employeeDocuments($employee);
        $pendingDocsCount = $documents->filter(fn (EmployeeDocument $d) => $d->isPendingAction())->count();
        $leavePendingCount = LeaveRequest::where('employee_id', $employee->id)->where('status', 'pending')->count();
        $activeLoansCount = EmployeeLoan::where('employee_id', $employee->id)->whereIn('status', ['pending', 'active'])->count();
        $contracts = ContractDocument::where('employee_id', $employee->id)->whereIn('status', ['sent', 'accepted'])->latest()->get();
        $attendance = $this->buildAttendance($employee);

        return view('portal.index', compact(
            'employee',
            'payslips',
            'ytd',
            'pendingDocsCount',
            'leavePendingCount',
            'activeLoansCount',
            'contracts',
            'attendance',
        ));
    }

    public function payslips(): View
    {
        $employee = Auth::user()->employee()->with('activeContract')->first();

        if (! $employee) {
            return view('portal.unlinked');
        }

        $payslips = $this->employeePayslips($employee->id);
        $ytd = $this->buildYtd($payslips);

        return view('portal.payslips', compact('employee', 'payslips', 'ytd'));
    }

    public function leave(): View
    {
        $employee = Auth::user()->employee()->with('activeContract')->first();

        if (! $employee) {
            return view('portal.unlinked');
        }

        $leaveRequests = LeaveRequest::where('employee_id', $employee->id)->latest()->get();
        $leaveBalances = app(LeaveService::class)->balances($employee);
        $holidays = LeaveCalendar::holidayListForJs();

        return view('portal.leave', compact('employee', 'leaveRequests', 'leaveBalances', 'holidays'));
    }

    public function documents(): View
    {
        $employee = Auth::user()->employee()->with('activeContract')->first();

        if (! $employee) {
            return view('portal.unlinked');
        }

        $documents = $this->employeeDocuments($employee);
        $contracts = ContractDocument::where('employee_id', $employee->id)->whereIn('status', ['sent', 'accepted'])->latest()->get();
        $ytd = $this->buildYtd($this->employeePayslips($employee->id));

        return view('portal.documents', compact('employee', 'documents', 'contracts', 'ytd'));
    }

    public function requests(): View
    {
        $employee = Auth::user()->employee()->with('activeContract')->first();

        if (! $employee) {
            return view('portal.unlinked');
        }

        $loans = EmployeeLoan::where('employee_id', $employee->id)->latest()->get();
        $bankChange = BankDetailChange::where('employee_id', $employee->id)->whereIn('status', ['pending', 'rejected'])
            ->where('created_at', '>=', now()->subDays(60))->latest()->first();

        return view('portal.requests', compact('employee', 'loans', 'bankChange'));
    }

    private function employeePayslips(int $employeeId)
    {
        return PayrollItem::query()
            ->where('employee_id', $employeeId)
            ->whereHas('payrollRun', fn ($q) => $q->whereIn('status', ['approved', 'paid']))
            ->with('payrollRun')
            ->get()
            ->sortByDesc(fn ($item) => $item->payrollRun->period);
    }

    /**
     * @return array<string, mixed>
     */
    private function buildYtd($payslips): array
    {
        $currentYear = now()->format('Y');
        $ytdItems = $payslips->filter(fn ($item) => str_starts_with($item->payrollRun->period, $currentYear));

        return [
            'year' => $currentYear,
            'gross_pay' => round((float) $ytdItems->sum('gross_pay'), 2),
            'paye' => round((float) $ytdItems->sum('paye'), 2),
            'napsa_employee' => round((float) $ytdItems->sum('napsa_employee'), 2),
            'nhima_employee' => round((float) $ytdItems->sum('nhima_employee'), 2),
            'net_pay' => round((float) $ytdItems->sum('net_pay'), 2),
            'gratuity_accrual' => round((float) $ytdItems->sum('gratuity_accrual'), 2),
        ];
    }

    private function employeeDocuments($employee)
    {
        return $employee->documents()
            ->with('requirement')
            ->get()
            ->sortBy(fn (EmployeeDocument $d) => match ($d->status) {
                'rejected' => 0,
                'requested' => 1,
                'uploaded' => 2,
                default => 3,
            })
            ->values();
    }

    /**
     * @return array<string, mixed>|null
     */
    private function buildAttendance($employee): ?array
    {
        if (! Auth::user()->can('use-attendance')) {
            return null;
        }

        $service = app(\App\Services\AttendanceService::class);
        $upcoming = \App\Models\ShiftAssignment::with('template', 'site')->where('employee_id', $employee->id)->whereNotNull('published_at')
            ->onDates(today()->toDateString(), today()->addDays(13)->toDateString())->orderBy('work_date')->get();

        return [
            'open' => $service->openRecord($employee),
            'current' => $service->currentAssignment($employee),
            'eligibility' => app(\App\Services\AttendanceAutomationService::class)->checkEligibility($employee),
            'apologies' => \App\Models\AttendanceApology::where('employee_id', $employee->id)->latest('work_date')->limit(10)->get(),
            'vapidPublicKey' => app(\App\Services\WebPushService::class)->publicKey(),
            'pushSubscribed' => \App\Models\PushSubscription::where('user_id', Auth::id())->exists(),
            'upcoming' => $upcoming,
            'month' => $service->monthSummary($employee, now()->format('Y-m')),
            'incoming' => \App\Models\ShiftSwap::with('requesterAssignment.employee', 'requesterAssignment.template', 'colleagueAssignment.template')
                ->where('colleague_id', $employee->id)->where('status', 'pending')->get(),
            'mine' => \App\Models\ShiftSwap::with('colleague', 'requesterAssignment')->whereIn('requester_assignment_id', $upcoming->pluck('id'))->latest()->get(),
            'colleagues' => \App\Models\Employee::where('status', 'active')->whereKeyNot($employee->id)->orderBy('first_name')->get(['id', 'first_name', 'last_name']),
            'colleagueShifts' => \App\Models\ShiftAssignment::with('template')->whereNotNull('published_at')->where('employee_id', '!=', $employee->id)
                ->onDates(today()->toDateString(), today()->addDays(13)->toDateString())->orderBy('work_date')->get()
                ->groupBy('employee_id')->map(fn ($g) => $g->map(fn ($a) => ['id' => $a->id, 'label' => $a->work_date->format('D d M').' '.$a->template->name])->values()),
        ];
    }

    /** Employee asks to be paid to a different account; an admin approves before payroll uses it. */
    public function storeBankChange(Request $request, BankDetailChangeService $changes): RedirectResponse
    {
        $employee = Auth::user()->employee;
        abort_unless($employee, 403);

        $data = $request->validate([
            'payment_method' => ['required', Rule::in(array_keys(BankDetailChange::PAYMENT_METHODS))],
            'bank_name' => ['required_unless:payment_method,cash', 'nullable', 'string', 'max:100'],
            'bank_code' => ['nullable', 'string', 'max:20'],
            'bank_swift_code' => ['nullable', 'string', 'max:20'],
            'bank_branch' => ['nullable', 'string', 'max:100'],
            'bank_sort_code' => ['nullable', 'string', 'max:20', 'regex:/^[0-9 \-]*$/'],
            'bank_account_no' => ['required_unless:payment_method,cash', 'nullable', 'string', 'max:50', 'regex:/^[0-9 +\-]+$/'],
            'reason' => ['nullable', 'string', 'max:300'],
        ], [
            'bank_account_no.regex' => 'Use digits only for the account or mobile number.',
        ]);

        $details = \App\Support\PaymentDetails::normalize(collect($data)->except('reason')->all());
        if ($problems = \App\Support\PaymentDetails::problems($details['payment_method'], $details['bank_name'] ?? null, $details['bank_account_no'] ?? null)) {
            return back()->withErrors(['bank_account_no' => $problems])->withInput();
        }

        // Security gate: when WaAPI is active and employee has a WhatsApp phone, confirm 6-digit OTP.
        if (app(\App\Services\WhatsApp\WaApiClient::class)->isConfigured() && filled($employee->whatsapp_phone)) {
            $otpCode = trim((string) $request->input('whatsapp_otp', ''));
            if ($otpCode === '') {
                return back()->withErrors(['whatsapp_otp' => 'Please enter the 6-digit WhatsApp security code before submitting a bank change.'])->withInput();
            }
            $check = app(\App\Services\WhatsApp\WhatsAppOtpService::class)->verifyOtp(Auth::user(), $otpCode);
            if (! $check['ok']) {
                return back()->withErrors(['whatsapp_otp' => $check['error'] ?? 'Invalid or expired WhatsApp security code.'])->withInput();
            }
        }

        $change = $changes->propose($employee, $details, Auth::user(), 'portal', $data['reason'] ?? null);

        return back()->with('success', $change
            ? 'Request sent. You will keep being paid to your current account until HR approves the change.'
            : 'Those are already your payment details.');
    }

    /** Employee asks for a salary advance; HR / an admin reviews it on the Loans page. */
    public function storeAdvance(Request $request, LoanService $loans): RedirectResponse
    {
        $employee = Auth::user()->employee;
        abort_unless($employee, 403);

        $data = $request->validate([
            'principal' => ['required', 'numeric', 'min:1', 'max:10000000'],
            'months' => ['required', 'integer', 'min:1', 'max:24'],
            'reason' => ['required', 'string', 'max:500'],
            'consent_signed' => ['accepted'],
        ], [
            'consent_signed.accepted' => 'Please agree to the salary deductions so HR can process your request.',
        ]);

        if (EmployeeLoan::where('employee_id', $employee->id)->where('status', 'pending')->exists()) {
            return back()->withErrors(['advance' => 'You already have a request waiting for approval.']);
        }

        $loans->request([
            'employee_id' => $employee->id,
            'type' => 'salary_advance',
            'principal' => $data['principal'],
            'months' => $data['months'],
            'start_period' => now()->addMonthNoOverflow()->format('Y-m'),
            'reason' => $data['reason'],
            'consent_signed' => true,
        ], Auth::user());

        return back()->with('success', 'Your advance request was sent to HR. You will see the decision here.');
    }

    public function uploadDocument(Request $request, EmployeeDocument $employeeDocument): RedirectResponse
    {
        $employee = Auth::user()->employee;
        if (! $employee || $employeeDocument->employee_id !== $employee->id) {
            abort(403);
        }

        $data = $request->validate([
            'file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png,webp,doc,docx', 'max:5120'],
            'expires_at' => ['nullable', 'date'],
        ]);

        $this->documentService->uploadFile(
            $employeeDocument,
            $request->file('file'),
            Auth::user(),
            $data['expires_at'] ?? null,
            false
        );

        return back()->with('success', "Uploaded \"{$employeeDocument->title}\". HR will review and verify it shortly.");
    }

    public function storeLeave(Request $request, LeaveService $leaveService): RedirectResponse
    {
        $employee = Auth::user()->employee;
        if (! $employee) {
            abort(403);
        }

        $data = $request->validate([
            'leave_type' => ['required', 'string', 'max:40'],
            'start_date' => ['required', 'date', 'after_or_equal:'.now()->subDays(30)->toDateString()],
            'end_date' => ['required', 'date', 'after_or_equal:start_date', 'before_or_equal:'.now()->addYear()->toDateString()],
            'half_day' => ['nullable', 'boolean'],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $leave = $leaveService->request($employee, [...$data, 'half_day' => $request->boolean('half_day')], Auth::user());
        } catch (\RuntimeException $e) {
            return back()->withErrors(['leave' => $e->getMessage()])->withInput();
        }

        $days = rtrim(rtrim(number_format($leave->days, 1), '0'), '.');

        return back()->with('success', "Leave request for {$days} working ".($leave->days == 1.0 ? 'day' : 'days').' sent for approval.');
    }

    public function contractPdf(ContractDocument $contract): Response
    {
        $this->ownContract($contract);
        abort_unless(in_array($contract->status, ['sent', 'accepted'], true) && $contract->pdf_path, 404);

        return response(Storage::disk()->get($contract->pdf_path), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="employment-contract.pdf"',
        ]);
    }

    public function acceptContract(Request $request, ContractDocument $contract, ContractDocumentService $contracts): RedirectResponse
    {
        $this->ownContract($contract);
        $data = $request->validate([
            'typed_name' => ['required', 'string', 'max:150'],
            'agree' => ['accepted'],
        ], ['agree.accepted' => 'Tick the box to confirm you have read and agree to the contract.']);

        try {
            $contracts->accept($contract, Auth::user(), $data['typed_name'], $request->ip(), $request->userAgent());
        } catch (\RuntimeException $e) {
            return back()->withErrors(['contract' => $e->getMessage()]);
        }

        return back()->with('success', 'Thank you. Your signed contract is saved below; you can download it any time.');
    }

    public function declineContract(Request $request, ContractDocument $contract, ContractDocumentService $contracts): RedirectResponse
    {
        $this->ownContract($contract);
        $data = $request->validate(['reason' => ['required', 'string', 'max:1000']]);

        try {
            $contracts->decline($contract, Auth::user(), $data['reason']);
        } catch (\RuntimeException $e) {
            return back()->withErrors(['contract' => $e->getMessage()]);
        }

        return back()->with('success', 'HR has been told what you would like changed.');
    }

    private function ownContract(ContractDocument $contract): void
    {
        $employee = Auth::user()->employee;
        abort_unless($employee && $contract->employee_id === $employee->id, 404);
    }

    /** Employees can withdraw a request still waiting, or approved leave that has not started. */
    public function cancelLeave(LeaveRequest $leaveRequest, LeaveService $leaveService): RedirectResponse
    {
        $employee = Auth::user()->employee;
        abort_unless($employee && $leaveRequest->employee_id === $employee->id, 404);

        try {
            $leaveService->cancel($leaveRequest, Auth::user());
        } catch (\RuntimeException $e) {
            return back()->withErrors(['leave' => $e->getMessage()]);
        }

        return back()->with('success', 'Leave request withdrawn.');
    }

    public function downloadP9(?string $year = null): Response
    {
        $employee = Auth::user()->employee;
        if (! $employee) {
            abort(403);
        }

        $year = $year ?: now()->format('Y');
        $company = Tenant::company();

        $items = PayrollItem::query()
            ->where('employee_id', $employee->id)
            ->whereHas('payrollRun', fn ($q) => $q->where('period', 'like', "{$year}-%")->whereIn('status', ['approved', 'paid']))
            ->with('payrollRun')
            ->get()
            ->sortBy(fn ($item) => $item->payrollRun->period);

        $pdf = Pdf::loadView('pdf.p9', compact('company', 'employee', 'items', 'year'))->setPaper('a4', 'landscape');
        \App\Support\PdfLock::apply($pdf, $employee);

        return $pdf->download("P9-Tax-Summary-{$employee->staff_no}-{$year}.pdf");
    }

    /** Instant self-service Employment Verification & Salary Confirmation Letter PDF. */
    public function employmentLetter(Request $request): Response
    {
        $employee = Auth::user()->employee()->with('activeContract')->first();
        abort_unless($employee, 403);

        $data = $request->validate([
            'addressed_to' => ['nullable', 'string', 'max:160'],
            'purpose' => ['nullable', 'string', 'max:120'],
        ]);

        $company = Tenant::company();
        $brand = \App\Support\CompanyBrand::for($company);
        $contract = $employee->activeContract;

        $basicSalary = (float) ($contract?->basic_salary ?? 0);
        $monthlyGross = $basicSalary
            + (float) ($contract?->housing_allowance ?? 0)
            + (float) ($contract?->transport_allowance ?? 0)
            + (float) ($contract?->other_taxable_allowances ?? 0)
            + (float) ($contract?->non_taxable_allowances ?? 0);

        $issuedAt = now();
        $addressedTo = trim((string) ($data['addressed_to'] ?? '')) ?: 'To Whom It May Concern';
        $purpose = trim((string) ($data['purpose'] ?? '')) ?: null;
        $reference = 'EVL-'.$issuedAt->format('Ymd').'-'.$employee->id.'-'.strtoupper(substr(md5($employee->id.$issuedAt->format('Ymd')), 0, 5));

        $filename = 'Employment_Letter_'.preg_replace('/[^A-Za-z0-9_-]/', '_', $employee->full_name).'.pdf';

        $pdf = Pdf::loadView('pdf.employment-letter', compact(
            'company',
            'brand',
            'employee',
            'contract',
            'basicSalary',
            'monthlyGross',
            'issuedAt',
            'addressedTo',
            'purpose',
            'reference'
        ))->setPaper('a4');
        \App\Support\PdfLock::apply($pdf, $employee);

        return $pdf->download($filename);
    }
}
