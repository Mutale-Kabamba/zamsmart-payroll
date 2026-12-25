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
        return $this->attempt(fn () => $this->changes->approve($change, $request->user(), $request->input('note')), "Approved. {$change->employee->first_name} will be paid to the new details.");
    }

    public function reject(Request $request, BankDetailChange $change): RedirectResponse
    {
        $data = $request->validate(['note' => ['required', 'string', 'max:500']]);

        return $this->attempt(fn () => $this->changes->reject($change, $request->user(), $data['note']), 'Declined. The current payment details stay in place.');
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
