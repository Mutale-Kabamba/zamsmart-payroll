<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\PayAdjustmentBatch;
use App\Models\PayComponent;
use App\Models\PayrollRun;
use App\Services\Payroll\PayAdjustmentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use RuntimeException;

class PayAdjustmentWizardController extends Controller
{
    public function __construct(
        private readonly PayAdjustmentService $service,
    ) {}

    public function index(): View
    {
        PayComponent::ensureDefaultsSeeded();

        $employees = Employee::query()
            ->where('status', 'active')
            ->with('activeContract')
            ->orderBy('first_name')
            ->orderBy('last_name')
            ->get();

        $departments = $employees->pluck('department')->filter()->unique()->sort()->values();
        $payComponents = PayComponent::active()->get();
        $draftRuns = PayrollRun::query()
            ->where('status', 'draft')
            ->where('run_type', 'regular')
            ->orderByDesc('period')
            ->get();

        $batches = PayAdjustmentBatch::query()
            ->with(['creator', 'approver', 'reverter', 'payrollRun'])
            ->latest()
            ->limit(30)
            ->get();

        return view('admin.payroll.adjustments', compact('employees', 'departments', 'payComponents', 'draftRuns', 'batches'));
    }

    public function preview(Request $request): JsonResponse
    {
        $data = $this->validatePayload($request);
        $preview = $this->service->preview($data['target_employee_ids'], $data['scope'], $data['rules']);

        return response()->json($preview);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validatePayload($request);
        $user = Auth::user();

        try {
            $batch = $this->service->createBatch($data, $user);

            // Admins may optionally approve & apply immediately.
            if ($request->boolean('apply_immediately') && $user->can('approve-payroll')) {
                $this->service->approveAndApply($batch, $user, 'Applied directly by Admin');

                return redirect()->route('payroll.adjustments.index')
                    ->with('success', "Adjustment batch “{$batch->title}” approved & applied to {$batch->affected_count} employee(s).");
            }

            return redirect()->route('payroll.adjustments.index')
                ->with('success', "Adjustment batch “{$batch->title}” submitted for Admin approval ({$batch->affected_count} employee(s)).");
        } catch (RuntimeException $e) {
            return back()->withInput()->withErrors(['scope' => $e->getMessage()]);
        }
    }

    public function approve(Request $request, PayAdjustmentBatch $batch): RedirectResponse
    {
        try {
            $this->service->approveAndApply($batch, Auth::user(), $request->input('decision_note'));

            return back()->with('success', "Batch “{$batch->title}” approved and applied.");
        } catch (RuntimeException $e) {
            return back()->withErrors(['batch' => $e->getMessage()]);
        }
    }

    public function reject(Request $request, PayAdjustmentBatch $batch): RedirectResponse
    {
        try {
            $this->service->reject($batch, Auth::user(), $request->input('decision_note'));

            return back()->with('success', "Batch “{$batch->title}” rejected.");
        } catch (RuntimeException $e) {
            return back()->withErrors(['batch' => $e->getMessage()]);
        }
    }

    public function revert(PayAdjustmentBatch $batch): RedirectResponse
    {
        try {
            $this->service->revert($batch, Auth::user());

            return back()->with('success', "Batch “{$batch->title}” reverted cleanly.");
        } catch (RuntimeException $e) {
            return back()->withErrors(['batch' => $e->getMessage()]);
        }
    }

    /** @return array<string, mixed> */
    private function validatePayload(Request $request): array
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'reason' => ['nullable', 'string', 'max:1000'],
            'scope' => ['required', 'in:one_off,seasonal,contract'],
            'target_type' => ['required', 'in:one,selected,all'],
            'target_employee_ids' => ['required_if:target_type,one,selected', 'array'],
            'target_employee_ids.*' => ['integer'],
            'payroll_run_id' => ['nullable', 'required_if:scope,one_off', 'integer'],
            'start_period' => ['nullable', 'required_if:scope,seasonal', 'regex:/^\d{4}-\d{2}$/'],
            'end_period' => ['nullable', 'required_if:scope,seasonal', 'regex:/^\d{4}-\d{2}$/', 'after_or_equal:start_period'],
            'basic_enabled' => ['nullable', 'boolean'],
            'basic_mode' => ['nullable', 'in:increase_percent,decrease_percent,increase_fixed,decrease_fixed,set_exact'],
            'basic_value' => ['nullable', 'numeric', 'min:0'],
            'basic_round_to' => ['nullable', 'numeric', 'min:0'],
            'lines' => ['nullable', 'array'],
            'lines.*.action' => ['nullable', 'in:add,remove'],
            'lines.*.category' => ['required_with:lines', 'in:earning,deduction'],
            'lines.*.code' => ['nullable', 'string', 'max:50'],
            'lines.*.name' => ['required_with:lines', 'string', 'max:120'],
            'lines.*.calculation_type' => ['nullable', 'in:fixed,percentage_basic,percentage_gross,rate_x_qty'],
            'lines.*.rate' => ['nullable', 'numeric', 'min:0'],
            'lines.*.quantity' => ['nullable', 'numeric', 'min:0'],
            'lines.*.is_taxable' => ['nullable', 'boolean'],
            'lines.*.is_pro_rata' => ['nullable', 'boolean'],
            'lines.*.consent_signed' => ['nullable', 'boolean'],
        ]);

        if ($validated['target_type'] === 'all') {
            $employeeIds = Employee::query()->where('status', 'active')->pluck('id')->all();
        } else {
            $employeeIds = array_values(array_unique(array_map('intval', $validated['target_employee_ids'] ?? [])));
        }

        $basicEnabled = (bool) ($validated['basic_enabled'] ?? false);
        if ($validated['scope'] !== 'contract' && $basicEnabled) {
            abort(redirect()->back()->withInput()->withErrors([
                'basic_enabled' => 'Basic Pay edits are restricted to Contract (permanent) scope.',
            ]));
        }

        $rules = [
            'basic_pay' => [
                'enabled' => $basicEnabled,
                'mode' => $validated['basic_mode'] ?? 'increase_percent',
                'value' => (float) ($validated['basic_value'] ?? 0),
                'round_to' => (float) ($validated['basic_round_to'] ?? 0),
            ],
            'lines' => collect($validated['lines'] ?? [])
                ->filter(fn ($l) => trim((string) ($l['name'] ?? '')) !== '')
                ->values()
                ->all(),
        ];

        return [
            'title' => $validated['title'],
            'reason' => $validated['reason'] ?? null,
            'scope' => $validated['scope'],
            'target_type' => $validated['target_type'],
            'target_employee_ids' => $employeeIds,
            'payroll_run_id' => $validated['payroll_run_id'] ?? null,
            'start_period' => $validated['start_period'] ?? null,
            'end_period' => $validated['end_period'] ?? null,
            'rules' => $rules,
        ];
    }
}
