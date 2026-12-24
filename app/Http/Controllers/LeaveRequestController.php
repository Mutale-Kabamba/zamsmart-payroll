<?php

namespace App\Http\Controllers;

use App\Models\LeaveRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class LeaveRequestController extends Controller
{
    public function index(): View
    {
        $requests = LeaveRequest::with(['employee', 'reviewer'])->latest()->get();

        return view('admin.leave.index', compact('requests'));
    }

    public function decide(Request $request, LeaveRequest $leaveRequest): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', 'in:approved,rejected'],
            'review_note' => ['nullable', 'string', 'max:400'],
        ]);

        if ($leaveRequest->status !== 'pending') {
            return back()->withErrors(['leave' => 'This leave request has already been processed.']);
        }

        $leaveRequest->update([
            'status' => $data['status'],
            'reviewed_by' => Auth::id(),
            'reviewed_at' => now(),
            'review_note' => $data['review_note'] ?? null,
        ]);

        if ($data['status'] === 'approved' && $leaveRequest->leave_type === 'annual' && $leaveRequest->is_paid) {
            $employee = $leaveRequest->employee;
            $employee->update([
                'annual_leave_balance' => max(0, $employee->annual_leave_balance - $leaveRequest->days),
            ]);
        }

        return back()->with('success', "Leave request {$data['status']}.");
    }
}
