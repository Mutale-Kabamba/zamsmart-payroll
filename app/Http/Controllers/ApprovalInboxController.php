<?php

namespace App\Http\Controllers;

use App\Models\ApprovalRequest;
use App\Services\ApprovalService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

/** "Waiting for me" lists for staff (dashboard nav) and line managers (portal), and the decide action. */
class ApprovalInboxController extends Controller
{
    public function __construct(private readonly ApprovalService $approvals) {}

    public function index(Request $request): View
    {
        $waiting = $this->approvals->waitingOn($request->user());

        return view('admin.approvals.index', [
            'waiting' => $waiting,
            'inProgress' => $this->approvals->inProgress()->reject(fn ($r) => $waiting->contains('id', $r->id))->values(),
            'approvals' => $this->approvals,
            'tab' => $request->query('tab') === 'progress' ? 'progress' : 'mine',
        ]);
    }

    /** Line managers approve their team's leave, loans and payment detail changes from the portal. */
    public function portal(Request $request): View
    {
        $employee = $request->user()->employee;
        // Only line managers approve from the portal; everyone else asks for things there.
        abort_unless($employee && $employee->directReports()->exists(), 403);

        return view('portal.approvals', [
            'employee' => $employee,
            'waiting' => $this->approvals->waitingOn($request->user(), ['leave', 'loan', 'bank_change']),
            'approvals' => $this->approvals,
        ]);
    }

    public function decide(Request $request, ApprovalRequest $approvalRequest): RedirectResponse
    {
        $noteRequired = in_array($approvalRequest->type, ['loan', 'bank_change', 'payroll_run'], true);
        $data = $request->validate([
            'decision' => ['required', 'in:approve,reject,send_back'],
            'note' => [($noteRequired ? 'required_if:decision,reject,send_back' : 'required_if:decision,send_back'), 'nullable', 'string', 'max:500'],
        ], ['note.required_if' => 'Add a short note saying why.']);

        $subject = $approvalRequest->subject ?? abort(404);

        try {
            $message = $this->approvals->decide($subject, $request->user(), $data['decision'], $data['note'] ?? null);
        } catch (AuthorizationException $e) {
            abort(403, $e->getMessage());
        } catch (RuntimeException $e) {
            return back()->withErrors(['approval' => $e->getMessage()]);
        }

        return back()->with('success', $message);
    }
}
