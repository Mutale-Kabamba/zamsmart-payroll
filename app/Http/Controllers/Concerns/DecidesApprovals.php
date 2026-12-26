<?php

namespace App\Http\Controllers\Concerns;

use App\Services\ApprovalService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use RuntimeException;

/**
 * Approve or reject an item through the employer's approval chain. People who are not an
 * approver for the current step get a 403; approvers held back by a rule get the reason.
 */
trait DecidesApprovals
{
    protected function decideApproval(Model $subject, string $decision, ?string $note, string $errorKey, ?callable $finalMessage = null): RedirectResponse
    {
        $approvals = app(ApprovalService::class);

        try {
            $message = $approvals->decide($subject, request()->user(), $decision, $note);
        } catch (AuthorizationException $e) {
            abort(403, $e->getMessage());
        } catch (RuntimeException $e) {
            return back()->withErrors([$errorKey => $e->getMessage()]);
        }

        // The chain finished: let the page say what happened in its own words.
        $request = $approvals->latestFor($subject->fresh());
        if ($finalMessage && $request && ! $request->isPending()) {
            $message = $finalMessage($request->status === 'approved') ?? $message;
        }

        return back()->with('success', $message);
    }
}
