<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\ApprovalPolicy;
use App\Models\User;
use App\Services\ApprovalService;
use App\Support\Tenant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** Settings → Approvals: each employer sets who approves what, from a preset or step by step. */
class ApprovalSettingsController extends Controller
{
    public function __construct(private readonly ApprovalService $approvals) {}

    public function index(): View
    {
        $company = Tenant::company();
        $types = config('approvals.types');

        return view('admin.settings.approvals', [
            'types' => $types,
            'chains' => collect(array_keys($types))->mapWithKeys(fn ($t) => [$t => $this->approvals->chain($t, $company)])->all(),
            'presets' => config('approvals.presets'),
            'approvers' => config('approvals.approvers'),
            'limits' => $this->approvals->limits($company),
            'staff' => User::query()->staffOf($company->id)->orderBy('name')->get(['users.id', 'users.name', 'users.role', 'users.job_title']),
            'managersSet' => \App\Models\Employee::whereNotNull('reports_to_employee_id')->count(),
        ]);
    }

    public function applyPreset(Request $request): RedirectResponse
    {
        $key = $request->validate(['preset' => ['required', Rule::in(array_keys(config('approvals.presets')))]])['preset'];
        $preset = config("approvals.presets.{$key}");

        DB::transaction(function () use ($preset, $key) {
            foreach ($preset['chains'] as $type => $steps) {
                $this->save($type, $this->approvals->normalise($steps), true, $key);
            }
        });

        ActivityLog::record('settings', "Applied the \"{$preset['label']}\" approval preset", route('settings.approvals.index'));

        return back()->with('success', "Applied \"{$preset['label']}\". Check each chain below and adjust anything that differs at your company.");
    }

    public function update(Request $request, string $type): RedirectResponse
    {
        abort_unless(array_key_exists($type, config('approvals.types')), 404);
        $label = config("approvals.types.{$type}.label");

        if ($request->boolean('reset')) {
            ApprovalPolicy::where('type', $type)->delete();
            ActivityLog::record('settings', "Reset the {$label} approval chain to the default", route('settings.approvals.index'));

            return back()->with('success', "{$label}: back to the default chain.");
        }

        $company = Tenant::company();
        $limits = $this->approvals->limits($company);
        $config = config("approvals.types.{$type}");
        $allowed = array_keys(config('approvals.approvers'));
        if (! $config['line_manager'] || ! $limits['line_manager']) {
            $allowed = array_diff($allowed, ['line_manager']);
        }
        if (! $limits['named']) {
            $allowed = array_diff($allowed, ['users']);
        }
        $staffIds = User::query()->staffOf($company->id)->pluck('users.id')->all();

        $data = $request->validate([
            'steps' => ['required', 'array', 'min:1', 'max:'.$limits['max_steps']],
            'steps.*.label' => ['required', 'string', 'max:60'],
            'steps.*.approver' => ['required', Rule::in(array_values($allowed))],
            'steps.*.user_ids' => ['nullable', 'array'],
            'steps.*.user_ids.*' => ['integer', Rule::in($staffIds)],
            'steps.*.min_amount' => ['nullable', 'numeric', 'min:0', 'max:999999999'],
            'block_self_approval' => ['nullable', 'boolean'],
        ], [
            'steps.max' => 'Your plan allows up to '.$limits['max_steps'].' '.str('step')->plural($limits['max_steps']).'.',
            'steps.*.approver.in' => 'That approver isn\'t available for this chain on your plan.',
        ]);

        $steps = $this->approvals->normalise(array_values($data['steps']));
        foreach ($steps as $i => &$step) {
            if ($step['approver'] === 'users' && $step['user_ids'] === []) {
                throw ValidationException::withMessages(["steps.{$i}.user_ids" => 'Choose at least one person for step '.($i + 1).'.']);
            }
            if ($step['approver'] !== 'users') {
                $step['user_ids'] = [];
            }
            if (! $config['amount'] || ! $limits['thresholds'] || $i === 0) {
                $step['min_amount'] = null; // the first step always applies
            }
        }
        unset($step);

        $this->save($type, $steps, $request->boolean('block_self_approval'), null);
        ActivityLog::record('settings', "Changed the {$label} approval chain", route('settings.approvals.index'));

        return back()->with('success', "{$label}: approval chain saved. It applies to new requests; ones already waiting keep their steps.");
    }

    private function save(string $type, array $steps, bool $blockSelf, ?string $preset): void
    {
        $policy = ApprovalPolicy::updateOrCreate(['type' => $type], ['block_self_approval' => $blockSelf, 'preset' => $preset]);
        $policy->steps()->delete();

        foreach (array_values($steps) as $i => $step) {
            $policy->steps()->create([
                'position' => $i + 1,
                'label' => $step['label'],
                'approver_type' => $step['approver'],
                'approver_user_ids' => $step['user_ids'] ?: null,
                'min_amount' => $step['min_amount'],
            ]);
        }
    }
}
