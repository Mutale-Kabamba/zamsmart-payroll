<?php

namespace App\Http\Controllers;

use App\Models\CompanyProfile;
use App\Models\EmployeeDocument;
use App\Models\LeaveRequest;
use App\Models\PayrollItem;
use App\Services\EmployeeDocumentService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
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

        $payslips = PayrollItem::query()
            ->where('employee_id', $employee->id)
            ->whereHas('payrollRun', fn ($q) => $q->whereIn('status', ['approved', 'paid']))
            ->with('payrollRun')
            ->get()
            ->sortByDesc(fn ($item) => $item->payrollRun->period);

        $currentYear = now()->format('Y');
        $ytdItems = $payslips->filter(fn ($item) => str_starts_with($item->payrollRun->period, $currentYear));

        $ytd = [
            'year' => $currentYear,
            'gross_pay' => round((float) $ytdItems->sum('gross_pay'), 2),
            'paye' => round((float) $ytdItems->sum('paye'), 2),
            'napsa_employee' => round((float) $ytdItems->sum('napsa_employee'), 2),
            'nhima_employee' => round((float) $ytdItems->sum('nhima_employee'), 2),
            'net_pay' => round((float) $ytdItems->sum('net_pay'), 2),
            'gratuity_accrual' => round((float) $ytdItems->sum('gratuity_accrual'), 2),
        ];

        $leaveRequests = LeaveRequest::where('employee_id', $employee->id)->latest()->get();

        $documents = $employee->documents()
            ->with('requirement')
            ->get()
            ->sortBy(fn (EmployeeDocument $d) => match ($d->status) {
                'rejected' => 0,
                'requested' => 1,
                'uploaded' => 2,
                default => 3,
            })
            ->values();

        return view('portal.index', compact('employee', 'payslips', 'ytd', 'leaveRequests', 'documents'));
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

    public function storeLeave(Request $request): RedirectResponse
    {
        $employee = Auth::user()->employee;
        if (! $employee) {
            abort(403);
        }

        $data = $request->validate([
            'leave_type' => ['required', 'in:annual,sick,maternity,paternity,compassionate,unpaid'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'days' => ['required', 'numeric', 'min:0.5', 'max:120'],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        LeaveRequest::create([
            'employee_id' => $employee->id,
            'leave_type' => $data['leave_type'],
            'start_date' => $data['start_date'],
            'end_date' => $data['end_date'],
            'days' => $data['days'],
            'is_paid' => $data['leave_type'] !== 'unpaid',
            'reason' => $data['reason'] ?? null,
            'status' => 'pending',
        ]);

        return back()->with('success', 'Leave request submitted for HR approval.');
    }

    public function downloadP9(?string $year = null): Response
    {
        $employee = Auth::user()->employee;
        if (! $employee) {
            abort(403);
        }

        $year = $year ?: now()->format('Y');
        $company = CompanyProfile::current();

        $items = PayrollItem::query()
            ->where('employee_id', $employee->id)
            ->whereHas('payrollRun', fn ($q) => $q->where('period', 'like', "{$year}-%")->whereIn('status', ['approved', 'paid']))
            ->with('payrollRun')
            ->get()
            ->sortBy(fn ($item) => $item->payrollRun->period);

        $pdf = Pdf::loadView('pdf.p9', compact('company', 'employee', 'items', 'year'))->setPaper('a4', 'landscape');

        return $pdf->download("P9-Tax-Summary-{$employee->staff_no}-{$year}.pdf");
    }
}
