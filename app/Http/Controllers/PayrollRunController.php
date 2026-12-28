<?php

namespace App\Http\Controllers;

use App\Support\Tenant;
use Illuminate\Validation\Rule;
use App\Models\AnomalyFlag;
use App\Models\PayComponent;
use App\Models\PayrollItem;
use App\Models\PayrollRun;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use App\Services\Payroll\PayrollCalculatorService;
use App\Services\Payroll\PayrollRunService;
use App\Services\Payroll\PayslipDeliveryService;
use App\Services\Payroll\PayslipPdfService;
use App\Services\Payroll\StatutoryExportService;
use App\Services\Payroll\PayrollInputImportService;
use App\Jobs\SendPayslipEmailJob;
use App\Models\ActivityLog;
use App\Models\PayslipDelivery;
use Illuminate\Bus\Batch;
use Illuminate\Support\Facades\Bus;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;
use App\Services\ApprovalService;
use Illuminate\Auth\Access\AuthorizationException;
use RuntimeException;

class PayrollRunController extends Controller
{
    use Concerns\DecidesApprovals;

    public function __construct(
        private readonly PayrollRunService $runService,
        private readonly PayrollCalculatorService $calculatorService,
        private readonly PayslipPdfService $pdfService,
        private readonly PayslipDeliveryService $deliveryService,
        private readonly StatutoryExportService $exportService,
    ) {}

    public function index(): View
    {
        $runs = PayrollRun::withCount(['items', 'anomalyFlags as open_anomalies_count' => fn ($q) => $q->whereNull('resolved_at')])
            ->orderByDesc('period')
            ->orderByDesc('sequence')
            ->get();

        $employees = \App\Models\Employee::where('status', 'active')->orderBy('first_name')->get(['id', 'first_name', 'last_name', 'staff_no']);

        // USD contracts need a rate per run; suggest the last one used.
        $hasUsd = \App\Models\EmployeeContract::where('is_active', true)->where('currency', '!=', 'ZMW')
            ->whereHas('employee', fn ($q) => $q->where('status', 'active'))->exists();
        $lastRate = $hasUsd ? PayrollRun::whereNotNull('exchange_rate')->latest('id')->value('exchange_rate') : null;

        return view('admin.payroll.index', compact('runs', 'employees', 'hasUsd', 'lastRate'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'period' => ['required', 'regex:/^\d{4}-\d{2}$/'],
            'pay_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:500'],
            'run_type' => ['nullable', Rule::in(array_keys(PayrollRun::RUN_TYPES))],
            'label' => ['nullable', 'string', 'max:120'],
            'employee_ids' => ['nullable', 'array'],
            'employee_ids.*' => ['integer', Rule::exists('employees', 'id')->where('company_profile_id', Tenant::id())],
            'exchange_rate' => ['nullable', 'numeric', 'min:0.01', 'max:100000'],
        ]);

        $runType = $data['run_type'] ?? 'regular';

        try {
            $run = $this->runService->createDraftRun(
                $data['period'], $data['pay_date'] ?? null, $data['notes'] ?? null,
                $runType, $data['label'] ?? null, $runType === 'regular' ? null : ($data['employee_ids'] ?? null),
                isset($data['exchange_rate']) ? (float) $data['exchange_rate'] : null,
            );

            return redirect()->route('payroll.show', $run)->with('success', $run->isOffCycle()
                ? "Off-cycle run {$run->displayName()} created. Add the bonus or arrears amounts to each payslip; tax is worked out on the month to date."
                : "Draft payroll run for {$run->period} generated and scanned for anomalies.");
        } catch (Throwable $e) {
            return back()->withErrors(['period' => $e->getMessage()]);
        }
    }

    public function show(PayrollRun $payrollRun): View
    {
        PayComponent::ensureDefaultsSeeded();

        $payrollRun->load([
            'statutoryRuleVersion',
            'items.employee.activeContract',
            'items.lines',
            'items.deliveries',
            'anomalyFlags.employee',
            'approver',
            'revisions.reopener',
        ]);

        $whatsappLinks = [];
        $drawerItems = [];
        $rules = $payrollRun->statutoryRuleVersion;

        foreach ($payrollRun->items as $item) {
            $whatsappLinks[$item->id] = $this->deliveryService->buildWhatsAppShareUrl($item);

            try {
                $contract = $item->employee->activeContract?->forRun($payrollRun);
            } catch (\RuntimeException) {
                $contract = null; // USD contract without a rate yet: the page asks for it
            }
            $contractBasic = (float) ($contract?->basic_salary ?? $item->basic_salary);
            $hourlyRate = round($contractBasic / max(1.0, (float) $rules->standard_monthly_hours), 2);

            $lines = $item->lines->isNotEmpty()
                ? $item->lines->map(fn ($l) => [
                    'pay_component_id' => $l->pay_component_id,
                    'category' => $l->category,
                    'code' => $l->code,
                    'name' => $l->name,
                    'calculation_type' => $l->calculation_type,
                    'rate' => (float) $l->rate,
                    'quantity' => (float) $l->quantity,
                    'amount' => (float) $l->amount,
                    'is_taxable' => (bool) $l->is_taxable,
                    'is_pro_rata' => (bool) $l->is_pro_rata,
                    'consent_signed' => (bool) $l->consent_signed,
                    'source' => $l->source,
                    'save_to_contract' => false,
                    'notes' => $l->notes,
                ])->values()->all()
                : ($contract ? $this->calculatorService->buildDefaultLines($contract) : []);

            $defaultLines = $contract ? $this->calculatorService->buildDefaultLines($contract) : [];

            $drawerItems[$item->id] = [
                'id' => $item->id,
                'employee_name' => $item->employee->full_name,
                'first_name' => $item->employee->first_name,
                'staff_no' => $item->employee->staff_no,
                'job_title' => $item->employee->job_title,
                'contract_basic' => $contractBasic,
                'hourly_rate' => $hourlyRate,
                'ot_normal_mult' => (float) $rules->overtime_normal_multiplier,
                'ot_holiday_mult' => (float) $rules->overtime_holiday_multiplier,
                'working_days_in_month' => (float) $item->working_days_in_month,
                'unpaid_leave_days' => (float) $item->unpaid_leave_days,
                'overtime_normal_hours' => (float) $item->overtime_normal_hours,
                'overtime_holiday_hours' => (float) $item->overtime_holiday_hours,
                'overtime_pay' => (float) $item->overtime_pay,
                'basic_salary' => (float) $item->basic_salary,
                'gross_pay' => (float) $item->gross_pay,
                'taxable_pay' => (float) $item->taxable_pay,
                'paye' => (float) $item->paye,
                'napsa_employee' => (float) $item->napsa_employee,
                'nhima_employee' => (float) $item->nhima_employee,
                'voluntary_deductions_total' => (float) $item->voluntary_deductions_total,
                'total_deductions' => (float) $item->total_deductions,
                'net_pay' => (float) $item->net_pay,
                'lines' => $lines,
                'default_lines' => $defaultLines,
                'preview_url' => route('payroll.items.preview', $item),
                'update_url' => route('payroll.items.update', $item),
                'bulk_apply_url' => route('payroll.items.bulk-apply', $item),
            ];
        }

        $payComponents = PayComponent::active()->get()->map(fn (PayComponent $c) => [
            'id' => $c->id,
            'code' => $c->code,
            'name' => $c->name,
            'category' => $c->category,
            'calculation_type' => $c->calculation_type,
            'default_value' => (float) $c->default_value,
            'is_taxable' => (bool) $c->is_taxable,
            'is_pro_rata' => (bool) $c->is_pro_rata,
            'requires_consent' => (bool) $c->requires_consent,
        ])->values()->all();

        return view('admin.payroll.show', [
            'run' => $payrollRun,
            ...$this->approvalState($payrollRun),
            'emailProgress' => $this->emailProgress($payrollRun),
            'insights' => app(\App\Services\Payroll\PayrollInsightsService::class)->forRun($payrollRun),
            'payouts' => $payrollRun->isLocked() ? app(\App\Services\Payroll\PaymentFileService::class)->check($payrollRun, $payrollRun->company->payout_bank_layout) : null,
            'whatsappLinks' => $whatsappLinks,
            'drawerItems' => $drawerItems,
            'payComponents' => $payComponents,
        ]);
    }

    public function previewItem(Request $request, PayrollItem $payrollItem): JsonResponse
    {
        $data = $this->validateItemPayload($request);
        $preview = $this->runService->previewItem($payrollItem, $data);

        return response()->json($preview);
    }

    public function updateItem(Request $request, PayrollItem $payrollItem): RedirectResponse|JsonResponse
    {
        $data = $this->validateItemPayload($request);

        try {
            $updated = $this->runService->updateItem($payrollItem, $data);

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => "Recalculated {$payrollItem->employee->full_name} and re-ran smart anomaly checks.",
                    'item' => $updated,
                ]);
            }

            return back()->with('success', "Recalculated {$payrollItem->employee->full_name} and re-ran smart anomaly checks.");
        } catch (Throwable $e) {
            if ($request->expectsJson()) {
                return response()->json(['message' => $e->getMessage()], 422);
            }

            return back()->withErrors(['item' => $e->getMessage()]);
        }
    }

    /** Apply edited basic pay, allowances, and/or deductions to all or selected employees in the same draft run. */
    public function bulkApplyItem(Request $request, PayrollItem $payrollItem): JsonResponse
    {
        $run = $payrollItem->payrollRun;
        if ($run->isLocked()) {
            return response()->json(['message' => 'This payroll run is locked and cannot be edited.'], 422);
        }

        $data = $this->validateItemPayload($request);
        $extra = $request->validate([
            'scope' => ['required', Rule::in(['all', 'selected'])],
            'target_item_ids' => ['nullable', 'array'],
            'target_item_ids.*' => ['integer'],
            'save_to_contract' => ['nullable', 'boolean'],
            'apply_basic' => ['nullable', 'boolean'],
            'basic_salary' => ['nullable', 'numeric', 'min:0'],
            'apply_earnings' => ['nullable', 'boolean'],
            'apply_deductions' => ['nullable', 'boolean'],
        ]);

        $saveToContract = $request->boolean('save_to_contract');
        $applyBasic = $request->boolean('apply_basic') && isset($extra['basic_salary']) && $extra['basic_salary'] !== '';
        $applyEarnings = $request->boolean('apply_earnings');
        $applyDeductions = $request->boolean('apply_deductions');

        if (! $applyBasic && ! $applyEarnings && ! $applyDeductions) {
            return response()->json(['message' => 'Tick at least one item to apply (Basic pay, Allowances, or Deductions).'], 422);
        }

        $query = PayrollItem::with(['employee.activeContract', 'lines'])->where('payroll_run_id', $run->id);
        if ($extra['scope'] === 'selected') {
            $ids = array_values(array_unique(array_map('intval', $extra['target_item_ids'] ?? [])));
            if (empty($ids)) {
                return response()->json(['message' => 'Select at least one employee to apply these changes to.'], 422);
            }
            $query->whereIn('id', $ids);
        }

        $targets = $query->get();
        $sourceLines = collect($data['lines'] ?? []);
        $linesToMerge = $sourceLines->filter(function (array $l) use ($applyEarnings, $applyDeductions) {
            return ($l['category'] === 'earning' && $applyEarnings)
                || ($l['category'] === 'deduction' && $applyDeductions);
        })->map(function (array $l) use ($saveToContract) {
            $l['source'] = $saveToContract ? 'contract' : 'one_off';
            $l['save_to_contract'] = $saveToContract;

            return $l;
        })->values();

        $updatedCount = 0;

        \Illuminate\Support\Facades\DB::transaction(function () use ($targets, $applyBasic, $extra, $saveToContract, $linesToMerge, &$updatedCount) {
            foreach ($targets as $target) {
                $contract = $target->employee?->activeContract;
                if ($applyBasic && $contract) {
                    if ($saveToContract) {
                        $contract->update(['basic_salary' => (float) $extra['basic_salary']]);
                        $target->employee->unsetRelation('activeContract');
                    } else {
                        // Once-off basic pay override for this draft run only: update item basic directly before recalc.
                        $target->basic_salary = (float) $extra['basic_salary'];
                        $target->save();
                    }
                }

                // Merge chosen lines by code/name so unrelated loans/unique items on target employees are preserved.
                $existing = $target->lines->map(fn ($l) => [
                    'pay_component_id' => $l->pay_component_id,
                    'category' => $l->category,
                    'code' => $l->code,
                    'name' => $l->name,
                    'calculation_type' => $l->calculation_type,
                    'rate' => (float) $l->rate,
                    'quantity' => (float) $l->quantity,
                    'is_taxable' => (bool) $l->is_taxable,
                    'is_pro_rata' => (bool) $l->is_pro_rata,
                    'consent_signed' => (bool) $l->consent_signed,
                    'source' => in_array($l->source, ['contract', 'one_off'], true) ? $l->source : 'one_off',
                    'save_to_contract' => false,
                    'notes' => $l->notes,
                ])->values()->all();

                $merged = $existing;
                foreach ($linesToMerge as $incoming) {
                    $keyMatch = function (array $row) use ($incoming) {
                        if ($row['category'] !== $incoming['category']) {
                            return false;
                        }
                        if (! empty($incoming['code']) && ! empty($row['code'])) {
                            return strtoupper((string) $row['code']) === strtoupper((string) $incoming['code']);
                        }

                        return strcasecmp(trim((string) $row['name']), trim((string) $incoming['name'])) === 0;
                    };

                    $found = false;
                    foreach ($merged as $i => $row) {
                        if ($keyMatch($row)) {
                            $merged[$i] = $incoming;
                            $found = true;
                            break;
                        }
                    }
                    if (! $found) {
                        $merged[] = $incoming;
                    }
                }

                $this->runService->updateItem($target, [
                    'working_days_in_month' => (float) $target->working_days_in_month,
                    'unpaid_leave_days' => (float) $target->unpaid_leave_days,
                    'overtime_normal_hours' => (float) $target->overtime_normal_hours,
                    'overtime_holiday_hours' => (float) $target->overtime_holiday_hours,
                    'lines' => $merged,
                ]);

                // If once-off basic pay was requested without saving to contract, preserve the override on the draft item.
                if ($applyBasic && ! $saveToContract) {
                    $target->refresh();
                    $target->update(['basic_salary' => (float) $extra['basic_salary']]);
                }

                $updatedCount++;
            }
        });

        $modeLabel = $saveToContract ? 'saved to contracts' : 'applied as once-off for this run';
        \App\Models\ActivityLog::record('payroll', "Bulk-applied payroll changes to {$updatedCount} employees ({$modeLabel}) in {$run->displayName()}", route('payroll.show', $run));

        return response()->json([
            'message' => "Applied changes to {$updatedCount} ".($updatedCount === 1 ? 'employee' : 'employees')." ({$modeLabel}).",
            'updated' => $updatedCount,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function validateItemPayload(Request $request): array
    {
        $rules = [
            'working_days_in_month' => ['nullable', 'numeric', 'min:1', 'max:31'],
            'unpaid_leave_days' => ['required', 'numeric', 'min:0', 'max:31'],
            'overtime_normal_hours' => ['required', 'numeric', 'min:0', 'max:200'],
            'overtime_holiday_hours' => ['required', 'numeric', 'min:0', 'max:200'],
            'bonus' => ['nullable', 'numeric', 'min:0'],
            'lines' => ['nullable', 'array'],
            'lines.*.pay_component_id' => ['nullable', 'integer', Rule::exists('pay_components', 'id')->where('company_profile_id', Tenant::id())],
            'lines.*.category' => ['required_with:lines', 'in:earning,deduction'],
            'lines.*.code' => ['nullable', 'string', 'max:50'],
            'lines.*.name' => ['required_with:lines', 'string', 'max:120'],
            'lines.*.calculation_type' => ['required_with:lines', 'in:fixed,percentage_basic,percentage_gross,rate_x_qty'],
            'lines.*.rate' => ['required_with:lines', 'numeric', 'min:0'],
            'lines.*.quantity' => ['nullable', 'numeric', 'min:0'],
            'lines.*.is_taxable' => ['nullable', 'boolean'],
            'lines.*.is_pro_rata' => ['nullable', 'boolean'],
            'lines.*.consent_signed' => ['nullable', 'boolean'],
            'lines.*.source' => ['nullable', 'in:contract,one_off'],
            'lines.*.save_to_contract' => ['nullable', 'boolean'],
            'lines.*.notes' => ['nullable', 'string', 'max:255'],
        ];

        $validated = $request->validate($rules);

        if ($request->has('lines')) {
            $validated['lines'] = $validated['lines'] ?? [];
        } else {
            unset($validated['lines']);
        }

        return $validated;
    }

    public function resolveAnomaly(Request $request, AnomalyFlag $anomalyFlag): RedirectResponse
    {
        $data = $request->validate([
            'resolution_note' => ['required', 'string', 'max:500'],
        ]);

        $anomalyFlag->update([
            'resolved_at' => now(),
            'resolved_by' => Auth::id(),
            'resolution_note' => $data['resolution_note'],
        ]);

        return back()->with('success', 'Anomaly resolved and logged in audit trail.');
    }

    /**
     * Approve the run's current approval step. If the run hasn't been submitted yet, it is
     * submitted now and every step this person may approve is approved straight away (with the
     * default chain, an admin approves in one click as before).
     */
    public function approve(PayrollRun $payrollRun): RedirectResponse
    {
        $approvals = app(ApprovalService::class);

        try {
            if (! $approvals->pendingFor($payrollRun, create: false)) {
                // Only someone who could approve the first step may use Approve; others submit instead.
                $preview = $approvals->preview($payrollRun, Auth::user());
                abort_unless($preview['candidate'], 403, 'Use "Submit for approval": you are not an approver for this payroll.');
                if ($preview['reason']) {
                    return back()->withErrors(['approve' => $preview['reason']]);
                }

                $this->ensureApprovable($payrollRun);
                $request = $approvals->start($payrollRun, Auth::user(), autoApprove: true);
                $message = $request->isPending()
                    ? 'Submitted for approval. Waiting for '.$approvals->approverLabel($request, $request->current_step).'.'
                    : null;
            } else {
                $message = $approvals->decide($payrollRun, Auth::user(), 'approve');
            }
        } catch (AuthorizationException $e) {
            abort(403, $e->getMessage());
        } catch (HttpExceptionInterface $e) {
            throw $e;
        } catch (Throwable $e) {
            return back()->withErrors(['approve' => $e->getMessage()]);
        }

        if ($payrollRun->fresh()->isLocked()) {
            return back()->with('success', "Payroll {$payrollRun->period} approved, locked, and PDF payslips generated.");
        }

        return back()->with('success', $message);
    }

    /** Send a draft run into the approval chain without approving any step. */
    public function submit(PayrollRun $payrollRun): RedirectResponse
    {
        $approvals = app(ApprovalService::class);

        if ($approvals->pendingFor($payrollRun, create: false)) {
            return back()->withErrors(['approve' => 'This payroll is already waiting for approval.']);
        }

        try {
            $this->ensureApprovable($payrollRun);
        } catch (RuntimeException $e) {
            return back()->withErrors(['approve' => $e->getMessage()]);
        }

        $request = $approvals->start($payrollRun, Auth::user());
        ActivityLog::record('payroll', "Submitted payroll {$payrollRun->displayName()} for approval", route('payroll.show', $payrollRun));

        return back()->with('success', 'Submitted for approval. Waiting for '.$approvals->approverLabel($request, $request->current_step).'.');
    }

    /** Take a submitted run back to make changes; its approvals start again when resubmitted. */
    public function withdraw(PayrollRun $payrollRun): RedirectResponse
    {
        $approvals = app(ApprovalService::class);
        $request = $approvals->pendingFor($payrollRun, create: false);

        if (! $request) {
            return back()->withErrors(['approve' => 'This payroll is not waiting for approval.']);
        }

        $approvals->withdraw($request, Auth::user(), 'Taken back to make changes.');
        ActivityLog::record('payroll', "Withdrew payroll {$payrollRun->displayName()} from approval", route('payroll.show', $payrollRun));

        return back()->with('success', 'Taken back from approval. Make your changes, then submit it again.');
    }

    /**
     * What the payroll page shows about approval: the chain in progress (and whether this person can
     * act on it), or, before submission, whether they could approve it straight away.
     *
     * @return array{approval: ?\App\Models\ApprovalRequest, approvalCanAct: bool, approvalBlock: ?string, approvalPreview: ?array}
     */
    private function approvalState(PayrollRun $run): array
    {
        $approvals = app(ApprovalService::class);
        $user = Auth::user();

        if ($run->isLocked()) {
            return ['approval' => $approvals->latestFor($run), 'approvalCanAct' => false, 'approvalBlock' => null, 'approvalPreview' => null];
        }

        if ($request = $approvals->pendingFor($run, create: false)) {
            $request->load('actions.user');

            return [
                'approval' => $request,
                'approvalCanAct' => $approvals->canAct($user, $request),
                'approvalBlock' => $approvals->isCandidate($user, $request) ? $approvals->whyCannotAct($user, $request) : null,
                'approvalPreview' => null,
            ];
        }

        $preview = $approvals->preview($run, $user);

        return [
            'approval' => null,
            'approvalCanAct' => false,
            'approvalBlock' => $preview['candidate'] ? $preview['reason'] : null,
            'approvalPreview' => $preview,
        ];
    }

    private function ensureApprovable(PayrollRun $run): void
    {
        if ($run->isLocked()) {
            throw new RuntimeException('This payroll run is already approved.');
        }

        $blockers = $run->anomalyFlags()->where('severity', 'blocker')->whereNull('resolved_at')->count();
        if ($blockers > 0) {
            throw new RuntimeException("Resolve the {$blockers} blocker alert(s) before submitting this payroll for approval.");
        }
    }

    public function reopen(Request $request, PayrollRun $payrollRun): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'min:5', 'max:500']]);

        try {
            $this->runService->reopenRun($payrollRun, $request->user(), $data['reason']);
        } catch (Throwable $e) {
            return back()->withErrors(['reopen' => $e->getMessage()]);
        }

        return back()->with('success', "Payroll {$payrollRun->displayName()} reopened for correction. Leave accrual, loan repayments and payslip verification were reversed; approve it again when done.");
    }

    public function destroy(PayrollRun $payrollRun): RedirectResponse
    {
        if ($payrollRun->isLocked()) {
            return back()->withErrors(['delete' => 'Approved payroll cannot be deleted.']);
        }

        DB::transaction(function () use ($payrollRun) {
            foreach ($payrollRun->items as $item) {
                $item->lines()->delete();
            }
            $payrollRun->anomalyFlags()->delete();
            $payrollRun->items()->delete();
            $payrollRun->delete();
        });
        ActivityLog::record('payroll', "Deleted draft payroll {$payrollRun->displayName()}", route('payroll.index'));

        return redirect()->route('payroll.index')->with('success', "Draft {$payrollRun->displayName()} deleted.");
    }

    /** Adds (or replaces) a BACK_PAY line for a salary increase dated before this run. */
    public function backPay(Request $request, PayrollItem $payrollItem): RedirectResponse
    {
        $data = $request->validate(['effective_period' => ['required', 'date_format:Y-m']]);

        try {
            $result = $this->runService->backPayFor($payrollItem, $data['effective_period']);
            if ($result['amount'] <= 0) {
                return back()->withErrors(['back_pay' => 'No back pay is due: the basic paid since '.$data['effective_period'].' already matches the current salary.']);
            }

            $lines = $payrollItem->lines()->get()
                ->reject(fn ($l) => $l->code === 'BACK_PAY')
                ->map(fn ($l) => $l->only(['pay_component_id', 'category', 'code', 'name', 'calculation_type', 'rate', 'quantity', 'is_taxable', 'is_pro_rata', 'consent_signed', 'source', 'save_to_contract', 'notes']))
                ->values()->all();
            $lines[] = [
                'pay_component_id' => null, 'category' => 'earning', 'code' => 'BACK_PAY', 'name' => 'Salary arrears (back pay)',
                'calculation_type' => 'fixed', 'rate' => $result['amount'], 'quantity' => 1, 'is_taxable' => true, 'is_pro_rata' => false,
                'consent_signed' => true, 'source' => 'one_off', 'save_to_contract' => false,
                'notes' => collect($result['months'])->filter(fn ($m) => $m['difference'] > 0)
                    ->map(fn ($m) => $m['period'].': K'.number_format($m['difference'], 2))->implode(', '),
            ];

            $this->runService->updateItem($payrollItem, [
                'lines' => $lines,
                'unpaid_leave_days' => (float) $payrollItem->unpaid_leave_days,
                'working_days_in_month' => (float) $payrollItem->working_days_in_month,
                'overtime_normal_hours' => (float) $payrollItem->overtime_normal_hours,
                'overtime_holiday_hours' => (float) $payrollItem->overtime_holiday_hours,
            ]);
        } catch (Throwable $e) {
            return back()->withErrors(['back_pay' => $e->getMessage()]);
        }

        $count = count(array_filter($result['months'], fn ($m) => $m['difference'] > 0));

        return back()->with('success', 'Back pay of K'.number_format($result['amount'], 2)." added for {$count} ".Str::plural('month', $count).'.');
    }

    public function markPaid(PayrollRun $payrollRun): RedirectResponse
    {
        if ($payrollRun->status !== 'approved') {
            return back()->withErrors(['paid' => 'Approve the payroll run before marking it paid.']);
        }

        $payrollRun->update(['status' => 'paid']);
        ActivityLog::record('payroll', "Marked payroll {$payrollRun->displayName()} as paid", route('payroll.show', $payrollRun));

        return back()->with('success', "Payroll {$payrollRun->period} marked as PAID.");
    }

    public function downloadPayslip(PayrollItem $payrollItem): StreamedResponse
    {
        $user = Auth::user();
        if (! $user->isEmployerStaff() && $payrollItem->employee->user_id !== $user->id) {
            abort(403);
        }

        $path = $this->pdfService->generate($payrollItem);

        return Storage::disk()->download(
            $path,
            "Payslip-{$payrollItem->employee->staff_no}-{$payrollItem->payrollRun->period}.pdf"
        );
    }

    public function signedDownloadPayslip(PayrollItem $payrollItem): StreamedResponse
    {
        $path = $this->pdfService->generate($payrollItem);

        return Storage::disk()->download(
            $path,
            "Payslip-{$payrollItem->employee->staff_no}-{$payrollItem->payrollRun->period}.pdf"
        );
    }

    public function sendEmail(PayrollItem $payrollItem): RedirectResponse
    {
        $delivery = $this->deliveryService->sendEmail($payrollItem);

        if ($delivery->status === 'sent') {
            return back()->with('success', "Payslip email dispatched to {$delivery->recipient}.");
        }

        return back()->withErrors(['email' => "Email failed for {$payrollItem->employee->full_name}: {$delivery->error_message}"]);
    }

    public function sendAllEmails(PayrollRun $payrollRun, PayslipDeliveryService $deliveries): RedirectResponse
    {
        $items = $payrollRun->items()->with('employee', 'payrollRun.company')->get();
        if ($items->isEmpty()) {
            return back()->withErrors(['email' => 'This run has no payslips to email.']);
        }

        // Send directly so payslips are always delivered immediately even without a background queue worker.
        @set_time_limit(180);

        $sent = 0;
        $failed = 0;
        $firstError = null;

        foreach ($items as $item) {
            $delivery = $deliveries->sendEmail($item);
            if ($delivery->status === 'sent') {
                $sent++;
            } else {
                $failed++;
                $firstError ??= ($item->employee?->full_name ?? 'Staff').': '.$delivery->error_message;
            }
        }

        ActivityLog::record('payroll', "Emailed {$sent} payslips for {$payrollRun->period}".($failed ? " ({$failed} failed)" : ''), route('payroll.show', $payrollRun));

        if ($sent === 0 && $failed > 0) {
            return back()->withErrors(['email' => "Could not send any payslips ({$failed} failed). First error: {$firstError}"]);
        }

        $msg = "Emailed {$sent} of {$items->count()} payslips.";
        if ($failed > 0) {
            $msg .= " {$failed} failed ({$firstError}).";
        }

        return back()->with('success', $msg);
    }

    /** Bulk send payslips via Email, WhatsApp (WaAPI), or Both. */
    public function sendAll(Request $request, PayrollRun $payrollRun): RedirectResponse
    {
        $data = $request->validate([
            'channel' => ['required', 'in:email,whatsapp,both'],
        ]);

        $channel = $data['channel'];
        $sendEmail = in_array($channel, ['email', 'both'], true);
        $sendWa = in_array($channel, ['whatsapp', 'both'], true);

        if ($sendWa && ! app(\App\Services\WhatsApp\WaApiClient::class)->isConfigured()) {
            return back()->withErrors(['whatsapp' => 'WaAPI is not configured yet. Enable it in Platform → WhatsApp & WaAPI before sending WhatsApp payslips in bulk.']);
        }

        $items = $payrollRun->items()->with('employee')->get();
        $emailed = 0;
        $emailFailed = 0;
        $emailSkipped = 0;
        $waSent = 0;
        $waFailed = 0;
        $waSkipped = 0;
        $firstError = null;

        foreach ($items as $item) {
            if ($sendEmail) {
                if (blank($item->employee?->email)) {
                    $emailSkipped++;
                } else {
                    try {
                        $delivery = $this->deliveryService->sendEmail($item);
                        if ($delivery->status === 'sent') {
                            $emailed++;
                        } else {
                            $emailFailed++;
                            $firstError ??= $delivery->error_message;
                        }
                    } catch (\Throwable $e) {
                        $emailFailed++;
                        $firstError ??= $e->getMessage();
                    }
                }
            }

            if ($sendWa) {
                if (blank($item->employee?->whatsapp_phone)) {
                    $waSkipped++;
                } else {
                    $res = $this->deliveryService->sendViaWaApi($item);
                    if ($res['ok']) {
                        $waSent++;
                    } else {
                        $waFailed++;
                        $firstError ??= $res['error'] ?? 'WaAPI error';
                    }
                }
            }
        }

        $parts = [];
        if ($sendEmail) {
            $parts[] = "{$emailed} emailed".($emailSkipped ? " ({$emailSkipped} no email)" : '').($emailFailed ? " ({$emailFailed} failed)" : '');
        }
        if ($sendWa) {
            $parts[] = "{$waSent} via WhatsApp".($waSkipped ? " ({$waSkipped} no phone)" : '').($waFailed ? " ({$waFailed} failed)" : '');
        }

        $summary = 'Payslips sent: '.implode(' · ', $parts).'.';
        ActivityLog::record('payroll', $summary." ({$payrollRun->period})", route('payroll.show', $payrollRun));

        if (($emailed + $waSent) === 0 && ($emailFailed + $waFailed) > 0) {
            return back()->withErrors(['send' => "{$summary} First error: {$firstError}"]);
        }

        return back()->with('success', $summary);
    }

    /** JSON progress of the background payslip email batch, polled by the run page. */
    public function emailStatus(PayrollRun $payrollRun): JsonResponse
    {
        return response()->json($this->emailProgress($payrollRun));
    }

    /** @return array<string, mixed>|null */
    private function emailProgress(PayrollRun $payrollRun): ?array
    {
        $batch = $this->emailBatch($payrollRun);
        if (! $batch) {
            return null;
        }

        $deliveries = PayslipDelivery::query()
            ->whereIn('payroll_item_id', $payrollRun->items()->select('id'))
            ->where('channel', 'email')
            ->where('created_at', '>=', $batch->createdAt)
            ->selectRaw("SUM(CASE WHEN status = 'sent' THEN 1 ELSE 0 END) as sent, SUM(CASE WHEN status = 'failed' THEN 1 ELSE 0 END) as failed")
            ->first();

        return [
            'total' => $batch->totalJobs,
            'processed' => $batch->processedJobs(),
            'sent' => (int) ($deliveries->sent ?? 0),
            'failed' => (int) ($deliveries->failed ?? 0),
            'finished' => $batch->finished(),
            'started_at' => $batch->createdAt->toIso8601String(),
        ];
    }

    private function emailBatch(PayrollRun $payrollRun): ?Batch
    {
        return $payrollRun->email_batch_id ? Bus::findBatch($payrollRun->email_batch_id) : null;
    }

    public function openWhatsApp(Request $request, PayrollItem $payrollItem): RedirectResponse|JsonResponse
    {
        if (app(\App\Services\WhatsApp\WaApiClient::class)->isConfigured()) {
            $sent = $this->deliveryService->sendViaWaApi($payrollItem);

            if ($request->expectsJson()) {
                return response()->json([
                    'ok' => $sent['ok'],
                    'message' => $sent['ok']
                        ? 'Payslip PDF sent to '.($payrollItem->employee?->full_name ?? 'employee').' via WhatsApp.'
                        : ($sent['error'] ?? 'Could not send payslip via WhatsApp.'),
                    'error' => $sent['error'] ?? null,
                ], $sent['ok'] ? 200 : 422);
            }

            return $sent['ok']
                ? back()->with('success', 'Payslip sent via WhatsApp.')
                : back()->withErrors(['whatsapp' => $sent['error'] ?? 'Could not send payslip via WhatsApp.']);
        }

        $url = $this->deliveryService->buildWhatsAppShareUrl($payrollItem);
        if (! $url) {
            if ($request->expectsJson()) {
                return response()->json(['ok' => false, 'error' => 'Employee has no WhatsApp phone number configured.'], 422);
            }

            return back()->withErrors(['whatsapp' => 'Employee has no WhatsApp phone number configured.']);
        }

        $this->deliveryService->logWhatsAppShare($payrollItem);

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'fallback_url' => $url, 'message' => 'Opening WhatsApp share link…']);
        }

        return redirect()->away($url);
    }

    /** Pre-filled month-end inputs sheet for a draft run. */
    public function inputsTemplate(PayrollRun $payrollRun, PayrollInputImportService $inputs): BinaryFileResponse
    {
        $path = tempnam(sys_get_temp_dir(), 'zsi').'.xlsx';
        $inputs->writeTemplate($payrollRun, $path);

        return response()->download($path, "Payroll_Inputs_{$payrollRun->period}.xlsx")->deleteFileAfterSend();
    }

    public function importInputs(Request $request, PayrollRun $payrollRun, PayrollInputImportService $inputs): RedirectResponse
    {
        $request->validate(['file' => ['required', 'file', 'max:5120', 'mimes:xlsx,csv,txt']], ['file.mimes' => 'Upload an Excel (.xlsx) or CSV file.']);

        try {
            $report = $inputs->apply($payrollRun, $request->file('file'));
        } catch (\RuntimeException $e) {
            return back()->withErrors(['inputs' => $e->getMessage()]);
        } catch (Throwable $e) {
            report($e);

            return back()->withErrors(['inputs' => 'We could not read that file. Save it as .xlsx or .csv and try again.']);
        }

        ActivityLog::record('payroll', "Imported inputs for {$report['updated']} payslips ({$payrollRun->period})", route('payroll.show', $payrollRun));

        $message = "Inputs imported: {$report['updated']} payslips recalculated, {$report['unchanged']} unchanged.";
        $notes = [];
        if ($report['unknown_staff']) {
            $notes[] = 'Not in this run: '.implode(', ', array_slice($report['unknown_staff'], 0, 10)).(count($report['unknown_staff']) > 10 ? '…' : '');
        }
        if ($report['ignored_columns']) {
            $notes[] = 'Columns ignored: '.implode(', ', $report['ignored_columns']);
        }

        $response = back()->with('success', $message.($notes ? ' '.implode(' • ', $notes) : ''));

        return $report['errors'] ? $response->withErrors(['inputs' => implode(' ', array_slice($report['errors'], 0, 5))]) : $response;
    }

    public function export(Request $request, PayrollRun $payrollRun, string $type): StreamedResponse
    {
        $format = $request->query('format') === 'xlsx' ? 'xlsx' : 'csv';

        return $this->exportService->export($payrollRun, $type, $format);
    }

    /** Change a draft run's exchange rate; USD payslips are recalculated. */
    public function exchangeRate(Request $request, PayrollRun $payrollRun): RedirectResponse
    {
        $data = $request->validate(['exchange_rate' => ['required', 'numeric', 'min:0.01', 'max:100000']]);

        try {
            $count = $this->runService->setExchangeRate($payrollRun, (float) $data['exchange_rate']);
        } catch (\RuntimeException $e) {
            return back()->withErrors(['exchange_rate' => $e->getMessage()]);
        }

        return back()->with('success', 'Exchange rate set to K '.number_format((float) $data['exchange_rate'], 4)." per USD; {$count} USD ".($count === 1 ? 'payslip' : 'payslips').' recalculated.');
    }

    /** Bank / mobile money payout file in the chosen layout. Locked runs only: amounts must not change after upload. */
    public function payouts(Request $request, PayrollRun $payrollRun, string $layout): StreamedResponse|RedirectResponse
    {
        if (! $payrollRun->isLocked()) {
            return back()->withErrors(['payouts' => 'Approve and lock the payroll before making payment files.']);
        }
        abort_unless(array_key_exists($layout, config('payment_layouts')), 404);
        if (config("payment_layouts.{$layout}.channel") === 'bank') {
            $payrollRun->company->update(['payout_bank_layout' => $layout]);
        }
        \App\Models\ActivityLog::record('payroll', 'Downloaded '.config("payment_layouts.{$layout}.label")." file for {$payrollRun->displayName()}", route('payroll.show', $payrollRun));

        return app(\App\Services\Payroll\PaymentFileService::class)->download($payrollRun, $layout, $request->query('format') === 'xlsx' ? 'xlsx' : 'csv');
    }

    /** Full in-app Wage Bill preview (Draft, Approved, or Paid). */
    public function wageBill(PayrollRun $payrollRun): View
    {
        return view('admin.payroll.wage-bill', $this->buildWageBillData($payrollRun));
    }

    /** Downloadable A4 Landscape PDF Wage Bill report. */
    public function wageBillPdf(PayrollRun $payrollRun)
    {
        $data = $this->buildWageBillData($payrollRun);
        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.wage-bill', $data)
            ->setPaper('a4', 'landscape');

        $suffix = $payrollRun->isLocked() ? '' : '-DRAFT';
        $filename = "Wage-Bill-{$payrollRun->period}{$suffix}.pdf";

        return $pdf->download($filename);
    }

    /** Downloadable Excel (.xlsx) or CSV Wage Bill report. */
    public function wageBillExport(Request $request, PayrollRun $payrollRun): StreamedResponse
    {
        $data = $this->buildWageBillData($payrollRun);
        $format = $request->query('format') === 'csv' ? 'csv' : 'xlsx';
        $suffix = $payrollRun->isLocked() ? '' : '-DRAFT';
        $filename = "Wage-Bill-{$payrollRun->period}{$suffix}.{$format}";

        $columns = [
            'Staff No', 'Full Name', 'NRC', 'TPIN', 'Bank / MoMo',
            'Basic Salary', 'Housing', 'Transport', 'Overtime', 'Other Earnings', 'Gross Pay',
            'PAYE', 'NAPSA (Emp)', 'NHIMA (Emp)', 'Voluntary / Loans / Benefits', 'Total Deductions', 'Net Pay',
            'NAPSA (Er)', 'NHIMA (Er)', 'SDL', 'WCFCB', 'Extra Benefit (Er)', 'Gratuity Accrual', 'Total Employer Cost',
        ];

        $rows = [];
        foreach ($data['rows'] as $r) {
            $rows[] = [
                $r['staff_no'], $r['full_name'], $r['nrc'], $r['tpin'], $r['bank'],
                $r['basic'], $r['housing'], $r['transport'], $r['overtime'], $r['other_earnings'], $r['gross'],
                $r['paye'], $r['napsa_emp'], $r['nhima_emp'], $r['voluntary'], $r['total_deductions'], $r['net'],
                $r['napsa_er'], $r['nhima_er'], $r['sdl'], $r['wcfcb'], $r['benefit_er'], $r['gratuity'], $r['employer_cost'],
            ];
        }

        $t = $data['totals'];
        $rows[] = [
            '', 'TOTAL ('.$t['headcount'].' staff)', '', '', '',
            $t['basic'], $t['housing'], $t['transport'], $t['overtime'], $t['other_earnings'], $t['gross'],
            $t['paye'], $t['napsa_emp'], $t['nhima_emp'], $t['voluntary'], $t['total_deductions'], $t['net'],
            $t['napsa_er'], $t['nhima_er'], $t['sdl'], $t['wcfcb'], $t['benefit_er'], $t['gratuity'], $t['employer_cost'],
        ];

        return $this->exportService->streamTable($filename, $columns, $rows, $format);
    }

    /** @return array{run: PayrollRun, company: mixed, rows: array<int, array<string, mixed>>, totals: array<string, mixed>} */
    private function buildWageBillData(PayrollRun $payrollRun): array
    {
        $payrollRun->load([
            'company',
            'statutoryRuleVersion',
            'creator',
            'approver',
            'items.employee',
            'items.benefits',
        ]);

        $rows = [];
        $totals = [
            'headcount' => 0,
            'basic' => 0.0, 'housing' => 0.0, 'transport' => 0.0, 'overtime' => 0.0, 'other_earnings' => 0.0, 'gross' => 0.0,
            'paye' => 0.0, 'napsa_emp' => 0.0, 'nhima_emp' => 0.0, 'voluntary' => 0.0, 'total_deductions' => 0.0, 'net' => 0.0,
            'napsa_er' => 0.0, 'nhima_er' => 0.0, 'sdl' => 0.0, 'wcfcb' => 0.0, 'benefit_er' => 0.0, 'gratuity' => 0.0, 'employer_cost' => 0.0,
        ];

        foreach ($payrollRun->items->sortBy(fn ($i) => $i->employee?->staff_no) as $item) {
            $emp = $item->employee;
            $basic = (float) $item->basic_salary;
            $housing = (float) $item->housing_allowance;
            $transport = (float) $item->transport_allowance;
            $overtime = (float) $item->overtime_pay;
            $other = (float) $item->other_taxable_allowances + (float) $item->non_taxable_allowances + (float) $item->bonus;
            $gross = (float) $item->gross_pay;
            $paye = (float) $item->paye;
            $napsaEmp = (float) $item->napsa_employee;
            $nhimaEmp = (float) $item->nhima_employee;
            $voluntary = (float) $item->voluntary_deductions_total;
            $totDed = (float) $item->total_deductions;
            $net = (float) $item->net_pay;
            $napsaEr = (float) $item->napsa_employer;
            $nhimaEr = (float) $item->nhima_employer;
            $sdl = (float) $item->sdl_employer;
            $wcfcb = (float) $item->wcfcb_employer;
            $benefitEr = round((float) $item->benefits->sum('employer_amount'), 2);
            $gratuity = (float) $item->gratuity_accrual;
            $erCost = round($gross + $napsaEr + $nhimaEr + $sdl + $wcfcb + $benefitEr, 2);

            $rows[] = [
                'staff_no' => $emp?->staff_no ?? '',
                'full_name' => $emp?->full_name ?? '',
                'nrc' => $emp?->nrc_number ?? '',
                'tpin' => $emp?->tpin ?? '',
                'bank' => trim(($emp?->bank_name ?? '').' '.($emp?->bank_account_no ?? '')),
                'basic' => $basic, 'housing' => $housing, 'transport' => $transport, 'overtime' => $overtime, 'other_earnings' => $other, 'gross' => $gross,
                'paye' => $paye, 'napsa_emp' => $napsaEmp, 'nhima_emp' => $nhimaEmp, 'voluntary' => $voluntary, 'total_deductions' => $totDed, 'net' => $net,
                'napsa_er' => $napsaEr, 'nhima_er' => $nhimaEr, 'sdl' => $sdl, 'wcfcb' => $wcfcb, 'benefit_er' => $benefitEr, 'gratuity' => $gratuity, 'employer_cost' => $erCost,
            ];

            $totals['headcount']++;
            foreach (['basic', 'housing', 'transport', 'overtime', 'other_earnings', 'gross', 'paye', 'napsa_emp', 'nhima_emp', 'voluntary', 'total_deductions', 'net', 'napsa_er', 'nhima_er', 'sdl', 'wcfcb', 'benefit_er', 'gratuity', 'employer_cost'] as $k) {
                $totals[$k] = round($totals[$k] + end($rows)[$k], 2);
            }
        }

        return [
            'run' => $payrollRun,
            'company' => $payrollRun->company,
            'rows' => $rows,
            'totals' => $totals,
        ];
    }
}
