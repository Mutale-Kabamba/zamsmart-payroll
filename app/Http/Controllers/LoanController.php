<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\EmployeeLoan;
use App\Services\LoanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;

/** Loans & salary advances for employer staff. Admins approve; HR records and prepares. */
class LoanController extends Controller
{
    use Concerns\DecidesApprovals;

    public function __construct(private readonly LoanService $loans) {}

    public function index(Request $request): View
    {
        $status = in_array($request->query('status'), array_keys(EmployeeLoan::STATUSES), true) ? $request->query('status') : null;

        $loans = EmployeeLoan::query()
            ->with(['employee', 'requester', 'repayments'])
            ->when($status, fn ($q) => $q->where('status', $status), fn ($q) => $q->whereIn('status', ['pending', 'active']))
            ->orderByRaw("CASE status WHEN 'pending' THEN 0 WHEN 'active' THEN 1 ELSE 2 END")
            ->latest()
            ->get();

        return view('admin.loans.index', [
            'loans' => $loans,
            'status' => $status,
            'counts' => EmployeeLoan::query()->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status'),
            'outstanding' => (float) EmployeeLoan::where('status', 'active')->sum('balance'),
            'employees' => Employee::where('status', 'active')->orderBy('first_name')->get(['id', 'first_name', 'last_name', 'staff_no']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'employee_id' => ['required', 'integer', Rule::exists('employees', 'id')->where('company_profile_id', \App\Support\Tenant::id())],
            'type' => ['required', Rule::in(array_keys(EmployeeLoan::TYPES))],
            'principal' => ['required', 'numeric', 'min:1', 'max:10000000'],
            'months' => ['nullable', 'integer', 'min:1', 'max:120'],
            'instalment' => ['nullable', 'numeric', 'min:1'],
            'start_period' => ['required', 'date_format:Y-m'],
            'reason' => ['nullable', 'string', 'max:500'],
            'consent_signed' => ['nullable', 'boolean'],
        ]);

        try {
            $loan = $this->loans->request([...$data, 'consent_signed' => $request->boolean('consent_signed')], $request->user());
        } catch (RuntimeException $e) {
            return back()->withErrors(['loan' => $e->getMessage()])->withInput();
        }

        return back()->with('success', $loan->status === 'active'
            ? "{$loan->typeLabel()} approved. K".number_format($loan->instalment, 2)." will be deducted from {$loan->employee->first_name}'s pay from {$loan->start_period}."
            : "{$loan->typeLabel()} recorded and waiting for an admin to approve it.");
    }

    public function approve(Request $request, EmployeeLoan $loan): RedirectResponse
    {
        return $this->decideApproval($loan, 'approve', $request->input('note'), 'loan',
            fn (bool $approved) => $approved ? 'Approved. Deductions start in '.$loan->start_period.'.' : null);
    }

    public function reject(Request $request, EmployeeLoan $loan): RedirectResponse
    {
        $data = $request->validate(['note' => ['required', 'string', 'max:500']]);

        return $this->decideApproval($loan, 'reject', $data['note'], 'loan', fn () => 'Request declined.');
    }

    public function payoff(Request $request, EmployeeLoan $loan): RedirectResponse
    {
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        return $this->attempt(fn () => $this->loans->recordEarlyPayoff($loan, (float) $data['amount'], $request->user(), $data['note'] ?? null), 'Payment recorded.');
    }

    public function cancel(EmployeeLoan $loan): RedirectResponse
    {
        return $this->attempt(fn () => $this->loans->cancel($loan), 'Cancelled.');
    }

    private function attempt(callable $action, string $success): RedirectResponse
    {
        try {
            $action();
        } catch (RuntimeException $e) {
            return back()->withErrors(['loan' => $e->getMessage()]);
        }

        return back()->with('success', $success);
    }
}
