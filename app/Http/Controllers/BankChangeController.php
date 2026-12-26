<?php

namespace App\Http\Controllers;

use App\Models\BankDetailChange;
use App\Services\BankDetailChangeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

class BankChangeController extends Controller
{
    use Concerns\DecidesApprovals;

    public function __construct(private readonly BankDetailChangeService $changes) {}

    public function index(): View
    {
        return view('admin.bank-changes.index', [
            'pending' => BankDetailChange::with(['employee', 'requester'])->where('status', 'pending')->oldest()->get(),
            'recent' => BankDetailChange::with(['employee', 'requester', 'decider'])->whereIn('status', ['approved', 'rejected'])->latest('decided_at')->limit(25)->get(),
        ]);
    }

    public function approve(Request $request, BankDetailChange $change): RedirectResponse
    {
        return $this->decideApproval($change, 'approve', $request->input('note'), 'bank_change',
            fn (bool $approved) => $approved ? "Approved. {$change->employee->first_name} will be paid to the new details." : null);
    }

    public function reject(Request $request, BankDetailChange $change): RedirectResponse
    {
        $data = $request->validate(['note' => ['required', 'string', 'max:500']]);

        return $this->decideApproval($change, 'reject', $data['note'], 'bank_change', fn () => 'Declined. The current payment details stay in place.');
    }

    private function attempt(callable $action, string $success): RedirectResponse
    {
        try {
            $action();
        } catch (RuntimeException $e) {
            return back()->withErrors(['bank_change' => $e->getMessage()]);
        }

        return back()->with('success', $success);
    }
}
