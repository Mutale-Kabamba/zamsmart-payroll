<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\PieceWorkLog;
use App\Services\PieceWorkService;
use App\Support\Tenant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;

class PieceWorkController extends Controller
{
    public function __construct(private readonly PieceWorkService $service) {}

    public function index(Request $request): View
    {
        $period = preg_match('/^\d{4}-\d{2}$/', (string) $request->query('period'))
            ? (string) $request->query('period')
            : now()->format('Y-m');

        $logs = PieceWorkLog::with(['employee.activeContract', 'creator', 'approver'])
            ->where('period', $period)
            ->latest('work_date')
            ->latest('id')
            ->get();

        $employees = Employee::with('activeContract')
            ->where('status', 'active')
            ->orderBy('first_name')
            ->orderBy('last_name')
            ->get();

        $counted = $logs->whereIn('status', ['approved', 'paid']);

        return view('admin.piece-work.index', [
            'period' => $period,
            'logs' => $logs,
            'employees' => $employees,
            'totals' => [
                'pending' => $logs->where('status', 'pending')->sum('total_amount'),
                'approved' => $counted->sum('total_amount'),
                'hours' => $counted->sum('hours_worked'),
                'entries' => $logs->count(),
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'employee_id' => ['required', 'integer', Rule::exists('employees', 'id')->where('company_profile_id', Tenant::id())],
            'work_date' => ['required', 'date'],
            'unit_label' => ['nullable', 'string', 'max:40'],
            'quantity' => ['required', 'numeric', 'gt:0'],
            'rate_per_unit' => ['nullable', 'numeric', 'min:0'],
            'hours_worked' => ['nullable', 'numeric', 'min:0', 'max:24'],
            'notes' => ['nullable', 'string', 'max:255'],
            'auto_approve' => ['nullable', 'boolean'],
        ]);

        $log = $this->service->record($data, Auth::user(), $request->boolean('auto_approve'));

        return redirect()->route('piece-work.index', ['period' => $log->period])
            ->with('success', "Logged {$log->quantity} {$log->unit_label}(s) — K".number_format($log->total_amount, 2)." ({$log->status}).");
    }

    public function decide(Request $request, PieceWorkLog $pieceWorkLog): RedirectResponse
    {
        $action = $request->validate(['action' => ['required', 'in:approve,reject']])['action'];

        try {
            if ($action === 'approve') {
                $this->service->approve($pieceWorkLog, Auth::user());
                $msg = 'Piece-work log approved and ready for payroll.';
            } else {
                $this->service->reject($pieceWorkLog, Auth::user());
                $msg = 'Piece-work log rejected.';
            }
        } catch (RuntimeException $e) {
            return back()->withErrors(['piece_work' => $e->getMessage()]);
        }

        return back()->with('success', $msg);
    }

    public function destroy(PieceWorkLog $pieceWorkLog): RedirectResponse
    {
        if ($pieceWorkLog->status === 'paid' || $pieceWorkLog->payroll_run_id !== null) {
            return back()->withErrors(['piece_work' => 'Paid piece-work logs locked to a payroll run cannot be deleted.']);
        }

        $pieceWorkLog->delete();

        return back()->with('success', 'Piece-work log removed.');
    }
}
