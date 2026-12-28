<?php

namespace App\Services;

use App\Mail\ApprovalDecidedMail;
use App\Mail\ApprovalNeededMail;
use App\Models\ActivityLog;
use App\Models\ApprovalAction;
use App\Models\ApprovalPolicy;
use App\Models\ApprovalRequest;
use App\Models\BankDetailChange;
use App\Models\CompanyProfile;
use App\Models\ContractorPayment;
use App\Models\EmployeeLoan;
use App\Models\LeaveRequest;
use App\Models\PayrollRun;
use App\Models\User;
use App\Services\Approvals\ApprovalHandler;
use App\Services\Approvals\BankChangeApprovalHandler;
use App\Services\Approvals\ContractorPaymentApprovalHandler;
use App\Services\Approvals\LeaveApprovalHandler;
use App\Services\Approvals\LoanApprovalHandler;
use App\Services\Approvals\PayrollRunApprovalHandler;
use App\Support\Tenant;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use RuntimeException;
use Throwable;

/**
 * Approval chains. Each employer sets, per type of request, up to three steps (line manager,
 * HR, Admin, any staff or named people), optionally only above an amount. This service starts a
 * chain when something is submitted, works out who may act on the current step, records every
 * decision, and applies the final approval or a rejection through the item's own service.
 *
 * Rules:
 *  - The employee a request is about never approves it, and (when "block self-approval" is on)
 *    neither do the people who prepared it. The person who asked for a bank detail change never
 *    approves it. Exception: the only person who could act on a step may always act on it, so a
 *    one-admin employer can still run payroll.
 *  - One person approves at most one step of the same request (same exception).
 *  - Steps nobody can act on (no line manager, no HR user) are skipped and recorded.
 */
class ApprovalService
{
    public const TYPES = [
        PayrollRun::class => 'payroll_run',
        LeaveRequest::class => 'leave',
        EmployeeLoan::class => 'loan',
        BankDetailChange::class => 'bank_change',
        ContractorPayment::class => 'contractor_payment',
    ];

    private const HANDLERS = [
        'payroll_run' => PayrollRunApprovalHandler::class,
        'leave' => LeaveApprovalHandler::class,
        'loan' => LoanApprovalHandler::class,
        'bank_change' => BankChangeApprovalHandler::class,
        'contractor_payment' => ContractorPaymentApprovalHandler::class,
    ];

    /** @var array<string, Collection> */
    private array $candidateCache = [];

    public function handler(string $type): ApprovalHandler
    {
        return app(self::HANDLERS[$type] ?? throw new RuntimeException("Unknown approval type {$type}."));
    }

    public function typeOf(Model $subject): string
    {
        return self::TYPES[$subject::class] ?? throw new RuntimeException('This item has no approval chain.');
    }

    /**
     * Workflow matrix & multi-step approval chains are open to ALL plans.
     *
     * @return array{max_steps: int, line_manager: bool, thresholds: bool, named: bool}
     */
    public function limits(?CompanyProfile $company): array
    {
        return [
            'max_steps' => (int) config('approvals.max_steps', 4),
            'line_manager' => true,
            'thresholds' => true,
            'named' => true,
        ];
    }

    /**
     * The chain set up for a type (or the built-in default) as plain arrays.
     *
     * @return array{steps: array<int, array{label: string, approver: string, user_ids: array<int,int>, min_amount: ?float}>, block_self: bool, configured: bool, preset: ?string}
     */
    public function chain(string $type, ?CompanyProfile $company = null): array
    {
        $company ??= Tenant::company();
        $policy = $company ? ApprovalPolicy::withoutGlobalScopes()->where('company_profile_id', $company->id)->where('type', $type)->with('steps')->first() : null;

        if ($policy && $policy->steps->isNotEmpty()) {
            return [
                'steps' => $policy->steps->map(fn ($s) => [
                    'label' => $s->label,
                    'stage' => $s->stage ?: 'approve',
                    'is_optional' => (bool) ($s->is_optional ?? false),
                    'approver' => $s->approver_type,
                    'org_role_id' => $s->org_role_id ? (int) $s->org_role_id : null,
                    'user_ids' => array_map('intval', $s->approver_user_ids ?? []),
                    'min_amount' => $s->min_amount,
                ])->all(),
                'block_self' => (bool) $policy->block_self_approval,
                'configured' => true,
                'preset' => $policy->preset,
                'matrix' => [
                    'initiate' => $policy->initiator_roles ?? [],
                    'prepare' => $policy->preparer_roles ?? [],
                    'check' => $policy->checker_roles ?? [],
                    'approve' => $policy->approver_roles ?? [],
                    'require_checker' => (bool) $policy->require_checker,
                ],
            ];
        }

        return [
            'steps' => $this->normalise(config("approvals.types.{$type}.default", [])),
            'block_self' => $this->defaultBlockSelf($type, $company),
            'configured' => false,
            'preset' => null,
            'matrix' => [
                'initiate' => [],
                'prepare' => [],
                'check' => [],
                'approve' => ['admin'],
                'require_checker' => false,
            ],
        ];
    }

    /** Before an employer sets anything up, approvals work exactly as they did before chains. */
    public function defaultBlockSelf(string $type, ?CompanyProfile $company): bool
    {
        return match ($type) {
            'payroll_run', 'contractor_payment' => (bool) $company?->require_dual_approval,
            'bank_change' => true,
            default => false,
        };
    }

    /** @return array<int, array{label: string, stage: string, is_optional: bool, approver: string, org_role_id: ?int, user_ids: array<int,int>, min_amount: ?float}> */
    public function normalise(array $steps): array
    {
        return array_values(array_map(function ($s) {
            $stage = (string) ($s['stage'] ?? 'approve');

            return [
                'label' => (string) ($s['label'] ?? 'Approval'),
                'stage' => in_array($stage, ['initiate', 'prepare', 'check', 'approve'], true) ? $stage : 'approve',
                'is_optional' => (bool) ($s['is_optional'] ?? false),
                'approver' => (string) ($s['approver'] ?? 'admin'),
                'org_role_id' => ! empty($s['org_role_id']) ? (int) $s['org_role_id'] : null,
                'user_ids' => array_values(array_map('intval', $s['user_ids'] ?? [])),
                'min_amount' => isset($s['min_amount']) && $s['min_amount'] !== '' ? (float) $s['min_amount'] : null,
            ];
        }, $steps));
    }

    /** The steps that apply to one item: amount thresholds and plan limits applied. */
    public function resolveSteps(string $type, ?float $amount, CompanyProfile $company): array
    {
        $limits = $this->limits($company);
        $steps = [];

        foreach ($this->chain($type, $company)['steps'] as $step) {
            if ($step['approver'] === 'line_manager' && ! $limits['line_manager']) {
                continue;
            }
            if ($step['approver'] === 'users' && ! $limits['named']) {
                $step['approver'] = 'admin';
                $step['user_ids'] = [];
            }
            if ($step['min_amount'] !== null && $limits['thresholds'] && $amount !== null && $amount <= $step['min_amount']) {
                continue;
            }
            $steps[] = $step;
        }

        // Plan allows fewer steps: keep the first ones and always the final sign-off.
        if (count($steps) > $limits['max_steps']) {
            $last = array_pop($steps);
            $steps = [...array_slice($steps, 0, $limits['max_steps'] - 1), $last];
        }

        return $steps ?: $this->normalise(config("approvals.types.{$type}.default", []));
    }

    /**
     * Put an item into its approval chain. With $autoApprove, steps the requester may approve
     * themselves are approved straight away (e.g. an admin recording a loan, as before chains).
     */
    public function start(Model $subject, User $requester, bool $autoApprove = false, bool $notify = true): ApprovalRequest
    {
        $type = $this->typeOf($subject);
        $handler = $this->handler($type);
        $company = $subject->company_profile_id ? CompanyProfile::find($subject->company_profile_id) : Tenant::company();
        $amount = $handler->amount($subject);

        $this->openRequests($subject)->each(fn (ApprovalRequest $r) => $r->update(['status' => 'withdrawn']));

        $request = ApprovalRequest::create([
            'company_profile_id' => $company->id,
            'subject_type' => $subject::class,
            'subject_id' => $subject->getKey(),
            'type' => $type,
            'amount' => $amount,
            'about_employee_id' => $handler->about($subject)?->id,
            'requested_by' => $requester->id,
            'block_self_approval' => $this->chain($type, $company)['block_self'],
            'steps' => $this->resolveSteps($type, $amount, $company),
            'current_step' => 1,
            'status' => 'pending',
        ]);
        $request->setRelation('subject', $subject);

        // If nobody at all could approve any step (e.g. only "line manager" and none is set), fall back to the default chain.
        if (collect($request->steps)->every(fn ($step, $i) => $this->candidates($request, $i + 1)->isEmpty())) {
            $request->update(['steps' => $this->normalise(config("approvals.types.{$type}.default", []))]);
            $this->candidateCache = [];
        }

        $this->skipEmptySteps($request);

        if ($autoApprove) {
            while ($request->isPending() && $this->canAct($requester, $request)) {
                $this->approveStep($request, $requester, null);
            }
        }

        if ($request->isPending() && $notify) {
            $this->notifyApprovers($request, $requester);
        }

        return $request;
    }

    /**
     * What would happen if $user submitted $subject now, without saving anything:
     * ['reason' => why they could not approve the first step (null = they could), 'candidate' => they fill
     * that step's role, 'steps' => the chain that would apply, 'label' => who would approve first].
     *
     * @return array{reason: ?string, candidate: bool, steps: array, label: string}
     */
    public function preview(Model $subject, User $user): array
    {
        DB::beginTransaction();

        try {
            $request = $this->start($subject, $user, notify: false);
            $result = [
                'reason' => $request->isPending() ? $this->whyCannotAct($user, $request) : null,
                'candidate' => ! $request->isPending() || $this->isCandidate($user, $request),
                'steps' => $request->steps,
                'label' => $request->isPending() ? $this->approverLabel($request, $request->current_step) : '',
            ];
        } finally {
            DB::rollBack();
            $this->candidateCache = [];
        }

        return $result;
    }

    /** Emails whoever can act on the current step now (used after a submission that was not emailed yet). */
    public function notifyCurrent(ApprovalRequest $request, ?User $actor): void
    {
        if ($request->isPending()) {
            $this->notifyApprovers($request, $actor);
        }
    }

    /** @return Collection<int, ApprovalRequest> */
    private function openRequests(Model $subject): Collection
    {
        return ApprovalRequest::where('subject_type', $subject::class)->where('subject_id', $subject->getKey())->where('status', 'pending')->get();
    }

    /** The latest chain for an item (any status), for showing its progress. */
    public function latestFor(Model $subject): ?ApprovalRequest
    {
        return ApprovalRequest::where('subject_type', $subject::class)->where('subject_id', $subject->getKey())
            ->with('actions.user')->latest('id')->first();
    }

    /**
     * The chain waiting on an item. Items from before chains existed get one on first use.
     * A chain whose item was decided elsewhere is closed.
     */
    public function pendingFor(Model $subject, bool $create = true): ?ApprovalRequest
    {
        $type = $this->typeOf($subject);
        $handler = $this->handler($type);
        $request = $this->openRequests($subject)->sortByDesc('id')->first();

        if ($request && ! $handler->isOpen($subject)) {
            $request->update(['status' => 'withdrawn']);

            return null;
        }

        if (! $request && $create && $handler->isOpen($subject) && $handler->openQuery() !== null) {
            $request = $this->start($subject, $this->originalRequester($subject) ?? auth()->user());
        }

        $request?->setRelation('subject', $subject);

        return $request;
    }

    private function originalRequester(Model $subject): ?User
    {
        $id = $subject->requested_by ?? $subject->created_by ?? $subject->employee?->user_id ?? null;

        return $id ? User::find($id) : null;
    }

    /** Users who fill a step's approver role (before the self-approval rules). */
    public function candidates(ApprovalRequest $request, int $stepNumber): Collection
    {
        $step = $request->steps[$stepNumber - 1] ?? null;
        if (! $step || ! empty($step['skipped'])) {
            return collect();
        }

        $key = $request->id.':'.$stepNumber.':'.md5(json_encode($step));

        return $this->candidateCache[$key] ??= (function () use ($request, $step) {
            $companyId = $request->company_profile_id;

            return match ($step['approver']) {
                'line_manager' => collect([$request->aboutEmployee?->reportsTo?->user])
                    ->filter(fn ($u) => $u && $u->deactivated_at === null && $u->id !== $request->aboutEmployee?->user_id)->values(),
                'hr' => User::query()->staffOf($companyId, User::ROLE_HR)->get(),
                'hr_manager' => User::query()->staffOf($companyId, User::ROLE_HR_MANAGER)->get(),
                'payroll_officer' => User::query()->staffOf($companyId, User::ROLE_PAYROLL_OFFICER)->get(),
                'approver' => User::query()->staffOf($companyId, User::ROLE_APPROVER)->get(),
                'viewer' => User::query()->staffOf($companyId, User::ROLE_VIEWER)->get(),
                'admin' => User::query()->staffOf($companyId, User::ROLE_ADMIN)->get(),
                'org_role' => ! empty($step['org_role_id'])
                    ? User::query()
                        ->whereNull('users.deactivated_at')
                        ->whereHas('memberships', fn ($m) => $m
                            ->where('company_profile_id', $companyId)
                            ->where('org_role_id', (int) $step['org_role_id'])
                            ->whereNull('deactivated_at'))
                        ->get()
                    : collect(),
                'staff' => User::query()->staffOf($companyId)->get(),
                'users' => User::query()->staffOf($companyId)->whereIn('users.id', $step['user_ids'] ?: [0])->get(),
                default => collect(),
            };
        })();
    }

    /** People who may not approve the current step (subject employee, preparers, earlier approvers). */
    private function blockedIds(ApprovalRequest $request): array
    {
        $handler = $this->handler($request->type);
        $subject = $request->subject;
        $ids = [];

        if ($request->aboutEmployee?->user_id) {
            $ids[] = $request->aboutEmployee->user_id;
        }
        if ($request->block_self_approval || $handler->requesterNeverApproves()) {
            // Whoever clicks Approve on a payroll run only "requests" it; the run's preparers are what count.
            if ($request->type !== 'payroll_run' || $handler->requesterNeverApproves()) {
                $ids[] = $request->requested_by;
            }
            if ($request->block_self_approval && $subject) {
                array_push($ids, ...$handler->preparers($subject));
            }
        }
        array_push($ids, ...$request->actions()->where('decision', 'approved')->pluck('user_id')->all());

        return array_values(array_unique(array_filter($ids)));
    }

    /** The user fills the current step's approver role (they may still be held back by the self-approval rules). */
    public function isCandidate(User $user, ApprovalRequest $request): bool
    {
        return $request->isPending() && $this->candidates($request, $request->current_step)->contains('id', $user->id);
    }

    public function canAct(?User $user, ApprovalRequest $request): bool
    {
        return $user !== null && $this->whyCannotAct($user, $request) === null;
    }

    /** Null when the user may approve or reject the current step; otherwise the reason. */
    public function whyCannotAct(User $user, ApprovalRequest $request): ?string
    {
        if (! $request->isPending()) {
            return 'This has already been decided.';
        }

        $step = $request->currentStep();
        $candidates = $this->candidates($request, $request->current_step)->pluck('id')->all();
        if (! $step || ! in_array($user->id, $candidates, true)) {
            return 'Waiting for '.$this->approverLabel($request, $request->current_step).'.';
        }

        $blocked = $this->blockedIds($request);
        if (! in_array($user->id, $blocked, true)) {
            return null;
        }

        // They are the only person who could act on this step: let them, so a one-admin employer is never stuck.
        if (count($candidates) === 1) {
            return null;
        }

        if ($this->handler($request->type)->requesterNeverApproves() && $user->id === $request->requested_by) {
            return 'You asked for this change, so someone else must approve it.';
        }

        return match (true) {
            $user->id === $request->aboutEmployee?->user_id => 'This is about you, so someone else must approve it.',
            $request->actions()->where('decision', 'approved')->where('user_id', $user->id)->exists() => 'You approved an earlier step, so someone else must approve this one.',
            default => 'You prepared or asked for this, so someone else must approve it.',
        };
    }

    /** e.g. "HR / Accountant", "your line manager (Mwansa Banda)", "Jane Phiri or Peter Zulu". */
    public function approverLabel(ApprovalRequest $request, int $stepNumber): string
    {
        $step = $request->steps[$stepNumber - 1] ?? null;
        if (! $step) {
            return 'approval';
        }

        return match ($step['approver']) {
            'line_manager' => 'the line manager'.(($m = $request->aboutEmployee?->reportsTo) ? " ({$m->full_name})" : ''),
            'org_role' => ! empty($step['org_role_id'])
                ? (\App\Models\OrgRole::withoutGlobalScopes()->find((int) $step['org_role_id'])?->name ?? 'Custom org role')
                : 'Custom org role',
            'users' => $this->candidates($request, $stepNumber)->pluck('name')->join(', ', ' or ') ?: 'the named approvers',
            default => config("approvals.approvers.{$step['approver']}", 'an approver'),
        };
    }

    /**
     * Approve or reject the current step for a user. Returns a message for the user.
     *
     * @throws AuthorizationException when the user may not act
     * @throws RuntimeException when the item can't be decided (already decided, changed, blocked…)
     */
    public function decide(Model $subject, User $user, string $decision, ?string $note = null): string
    {
        $request = $this->pendingFor($subject) ?? throw new RuntimeException('Nothing is waiting for approval here.');

        if ($request->type === 'payroll_run' && $this->payrollChangedSince($subject, $request)) {
            $this->withdraw($request, $user, 'The payroll changed after it was submitted.');

            throw new RuntimeException('The payroll changed after it was submitted, so its approvals have restarted. Submit it again.');
        }

        if ($reason = $this->whyCannotAct($user, $request)) {
            // Not an approver for this step at all: forbidden. An approver held back by the rules: a message.
            throw $this->isCandidate($user, $request) ? new RuntimeException($reason) : new AuthorizationException($reason);
        }

        return DB::transaction(function () use ($request, $user, $decision, $note, $subject) {
            if ($decision === 'reject') {
                ApprovalAction::create(['approval_request_id' => $request->id, 'step' => $request->current_step, 'user_id' => $user->id, 'decision' => 'rejected', 'note' => $note]);
                $request->update(['status' => 'rejected']);
                $this->handler($request->type)->reject($subject, $user, $note);
                $this->log($request, "Rejected: {$this->summary($request)}");
                $this->notifyDecided($request, $user, false, $note);

                return 'Rejected.';
            }

            if ($decision === 'send_back') {
                ApprovalAction::create([
                    'approval_request_id' => $request->id,
                    'step' => $request->current_step,
                    'user_id' => $user->id,
                    'decision' => 'sent_back',
                    'note' => $note,
                ]);
                // Return to the earliest active prepare step (or step 1) so the preparer can revise and re-submit.
                $prepareIdx = collect($request->steps)->search(fn ($s) => ($s['stage'] ?? 'approve') === 'prepare' && empty($s['skipped']));
                $returnStep = $prepareIdx !== false ? ($prepareIdx + 1) : 1;
                $request->update(['current_step' => $returnStep]);
                $this->log($request, "Sent back to step {$returnStep}: {$this->summary($request)}");
                $this->notifyApprovers($request, $user);

                return "Sent back to step {$returnStep} (".$this->approverLabel($request, $returnStep).') with your note.';
            }

            $this->approveStep($request, $user, $note);

            return $request->isPending()
                ? 'Approved — sent on to '.$this->approverLabel($request, $request->current_step).' for step '.$request->current_step.' of '.$request->stepCount().'.'
                : 'Approved.';
        });
    }

    private function approveStep(ApprovalRequest $request, User $user, ?string $note): void
    {
        ApprovalAction::create(['approval_request_id' => $request->id, 'step' => $request->current_step, 'user_id' => $user->id, 'decision' => 'approved', 'note' => $note]);
        $request->current_step++;
        $request->save();
        $this->skipEmptySteps($request);

        if ($request->current_step > $request->stepCount()) {
            $request->update(['status' => 'approved']);
            $this->handler($request->type)->approve($request->subject, $user, $note);
            $this->log($request, "Approved: {$this->summary($request)}");
            $this->notifyDecided($request, $user, true, $note);

            return;
        }

        $this->log($request, "Approved step ".($request->current_step - 1).": {$this->summary($request)}");
        $this->notifyApprovers($request, $user);
    }

    /** Steps no one can act on (no line manager, nobody in that role) are skipped and recorded. */
    private function skipEmptySteps(ApprovalRequest $request): void
    {
        while ($request->current_step <= $request->stepCount() && $this->candidates($request, $request->current_step)->isEmpty()) {
            $step = $request->currentStep();
            ApprovalAction::create([
                'approval_request_id' => $request->id, 'step' => $request->current_step, 'user_id' => null, 'decision' => 'skipped',
                'note' => $step['approver'] === 'line_manager' ? 'No line manager with a ZamSmart login.' : 'No one is set up for this step.',
            ]);
            $request->current_step++;
            $request->save();
        }
    }

    public function withdraw(ApprovalRequest $request, ?User $by, string $reason): void
    {
        if (! $request->isPending()) {
            return;
        }
        ApprovalAction::create(['approval_request_id' => $request->id, 'step' => $request->current_step, 'user_id' => $by?->id, 'decision' => 'withdrawn', 'note' => $reason]);
        $request->update(['status' => 'withdrawn']);
    }

    private function payrollChangedSince(Model $run, ApprovalRequest $request): bool
    {
        return $run->items()->where('updated_at', '>', $request->created_at)->exists();
    }

    /** Requests the user can act on now (the approvals inbox, dashboard and portal). */
    public function waitingOn(User $user, ?array $types = null): Collection
    {
        $this->ensureRequests();

        return $this->inProgress($types)->filter(fn (ApprovalRequest $r) => $this->canAct($user, $r))->values();
    }

    /** All chains still in progress at the current employer. */
    public function inProgress(?array $types = null): Collection
    {
        return ApprovalRequest::query()->where('status', 'pending')
            ->when($types, fn ($q) => $q->whereIn('type', $types))
            ->with(['subject', 'actions.user', 'aboutEmployee.reportsTo.user', 'requester'])
            ->latest('id')->get()
            ->filter(fn (ApprovalRequest $r) => $r->subject !== null)
            ->values();
    }

    /** Gives items from before chains existed (or added without one) a chain, so they show up. */
    public function ensureRequests(): void
    {
        if (! Tenant::id()) {
            return;
        }

        foreach (self::TYPES as $class => $type) {
            $query = $this->handler($type)->openQuery();
            if (! $query) {
                continue;
            }
            $covered = ApprovalRequest::where('subject_type', $class)->where('status', 'pending')->pluck('subject_id');
            $query->whereNotIn('id', $covered)->get()->each(function (Model $subject) {
                rescue(fn () => $this->start($subject, $this->originalRequester($subject) ?? auth()->user(), notify: false), report: true);
            });
        }
    }

    public function summary(ApprovalRequest $request): string
    {
        return $request->subject ? $this->handler($request->type)->summary($request->subject) : config("approvals.types.{$request->type}.label");
    }

    public function url(ApprovalRequest $request): string
    {
        return $request->subject ? $this->handler($request->type)->url($request->subject) : route('approvals.index');
    }

    private function log(ApprovalRequest $request, string $description): void
    {
        ActivityLog::record('approvals', str($description)->limit(290)->toString(), $this->url($request));
    }

    /** Emails the people who can act on the current step (not the person who just acted). */
    private function notifyApprovers(ApprovalRequest $request, ?User $actor): void
    {
        $blocked = $this->blockedIds($request);
        $candidates = $this->candidates($request, $request->current_step);
        $eligible = $candidates->reject(fn ($u) => in_array($u->id, $blocked, true));
        $to = ($eligible->isNotEmpty() ? $eligible : $candidates)->reject(fn ($u) => $u->id === $actor?->id);

        foreach ($to as $user) {
            try {
                Mail::to($user->email)->send((new ApprovalNeededMail($request, $user, $this->summary($request), $this->inboxUrlFor($user)))->fromCompany($request->company_profile_id));
            } catch (Throwable $e) {
                Log::warning('Approval request email failed', ['request' => $request->id, 'to' => $user->id, 'error' => $e->getMessage()]);
            }
            if ($company = \App\Models\CompanyProfile::find($request->company_profile_id)) {
                app(\App\Services\WhatsApp\WhatsAppNotificationService::class)->notifyApprovalNeeded(
                    $user,
                    $company,
                    ucfirst(str_replace('_', ' ', (string) ($request->type ?: class_basename((string) $request->subject_type)))),
                    $this->summary($request),
                    $this->inboxUrlFor($user)
                );
            }
        }
    }

    /** Tells the requester (and the employee it is about) the final decision. */
    private function notifyDecided(ApprovalRequest $request, ?User $decider, bool $approved, ?string $note): void
    {
        $ids = array_unique(array_filter([$request->requested_by, $request->aboutEmployee?->user_id]));

        foreach (User::whereIn('id', $ids)->get() as $user) {
            if ($user->id === $decider?->id) {
                continue;
            }
            try {
                Mail::to($user->email)->send((new ApprovalDecidedMail($request, $user, $this->summary($request), $approved, $note))->fromCompany($request->company_profile_id));
            } catch (Throwable $e) {
                Log::warning('Approval decision email failed', ['request' => $request->id, 'to' => $user->id, 'error' => $e->getMessage()]);
            }
            if ($user->employee) {
                app(\App\Services\WhatsApp\WhatsAppNotificationService::class)->notifyDecision(
                    $user->employee,
                    $this->summary($request),
                    $approved ? 'approved' : 'declined',
                    $note
                );
            }
        }
    }

    private function inboxUrlFor(User $user): string
    {
        return $user->isEmployerStaff() ? route('approvals.index') : route('portal.approvals');
    }
}
