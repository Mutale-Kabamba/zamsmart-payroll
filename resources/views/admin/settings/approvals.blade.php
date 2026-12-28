@extends('layouts.app')
@section('title', 'Approval Chains — ZamSmart Payroll')

@section('content')
@php
    $canEdit = auth()->user()->can('manage-settings');
    $firstType = array_key_first($types);
    $chainsJson = collect($types)->mapWithKeys(function ($meta, $type) use ($chains, $approvers, $limits) {
        $chain = $chains[$type];
        $allowedApprovers = collect($approvers)->filter(fn ($label, $key) =>
            ($key !== 'line_manager' || ($meta['line_manager'] && $limits['line_manager'])) &&
            ($key !== 'users' || $limits['named'])
        )->all();

        return [$type => [
            'type' => $type,
            'label' => $meta['label'],
            'hint' => $meta['hint'],
            'action' => route('settings.approvals.update', $type),
            'supportsAmount' => (bool) ($meta['amount'] && $limits['thresholds']),
            'configured' => (bool) $chain['configured'],
            'preset' => $chain['preset'] ?? null,
            'blockSelf' => (bool) $chain['block_self'],
            'steps' => array_values($chain['steps']),
            'approverOptions' => $allowedApprovers,
        ]];
    })->all();
    $planNote = 'Up to 4 workflow stages (Initiate, Prepare, Check, Approve), custom org roles, amount limits, and named approvers enabled on all plans.';
@endphp

<div class="mb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
    <div>
        <p class="text-[11px] font-bold uppercase tracking-widest text-accent">Settings</p>
        <h1 class="text-2xl font-bold text-slate-900">Approval Chains &amp; Workflow Matrix</h1>
        <p class="text-sm text-slate-500">Choose who initiates, prepares, checks, and approves each action. <span class="text-slate-400">{{ $planNote }}</span></p>
    </div>
    <div class="flex flex-wrap items-center gap-3">
        @can('manage-team')
            <a href="{{ route('settings.roles.index') }}" class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white text-xs font-semibold text-navy-900 hover:bg-slate-50">Roles &amp; Permissions →</a>
        @endcan
        <a href="{{ route('settings.company') }}" class="text-xs font-semibold text-slate-600 hover:text-navy-900">← Company Profile</a>
    </div>
</div>

@if($errors->any())
    <div class="mb-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">{{ $errors->first() }}</div>
@endif

@if($limits['line_manager'] && $managersSet === 0)
    <div class="mb-5 rounded-xl border border-sky-200 bg-sky-50 px-4 py-3 text-xs text-sky-900">
        <strong>Tip:</strong> To route requests to a <strong>Line manager</strong>, set each employee's <em>Reports to</em> field on their profile. Steps with no line manager are automatically skipped.
    </div>
@endif

<div x-data="approvalWizard({
        chains: @js($chainsJson),
        firstType: @js($firstType),
        maxSteps: {{ (int) $limits['max_steps'] }},
        canEdit: @js($canEdit),
        namedAllowed: @js((bool) $limits['named']),
        staff: @js($staff->map(fn ($p) => ['id' => $p->id, 'name' => $p->name, 'role' => $p->job_title ?: ($p->role === 'admin' ? 'Admin' : 'HR / Accountant')])->values()),
        approverLabels: @js($approvers),
     })" class="space-y-6">

    {{-- Clean Overview Cards (click any card to launch in wizard) --}}
    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
        @foreach($types as $type => $meta)
            @php $chain = $chains[$type]; @endphp
            <button type="button" @click="openChain('{{ $type }}')"
                    :class="selectedType === '{{ $type }}' ? 'border-navy-900 ring-1 ring-navy-900 bg-sky-50/40' : 'border-slate-200 bg-white hover:border-accent'"
                    class="rounded-xl border p-4 text-left transition flex flex-col gap-2">
                <div class="flex items-center justify-between gap-2">
                    <span class="font-bold text-slate-900 text-sm">{{ $meta['label'] }}</span>
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold {{ $chain['configured'] ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500' }}">
                        {{ $chain['configured'] ? 'Custom' : 'Default' }}
                    </span>
                </div>
                <div class="flex flex-wrap items-center gap-1.5 text-[11px] text-slate-600">
                    @foreach($chain['steps'] as $idx => $s)
                        @if($idx > 0)<span class="text-slate-300 font-bold">→</span>@endif
                        <span class="px-2 py-0.5 rounded bg-slate-100 font-semibold text-slate-700">
                            {{ $s['label'] }}@if(!empty($s['min_amount'])) <span class="text-slate-400 font-normal">&gt;K{{ number_format((float)$s['min_amount']) }}</span>@endif
                        </span>
                    @endforeach
                </div>
                <span class="mt-auto pt-1 text-[11px] font-semibold text-accent">Customize chain →</span>
            </button>
        @endforeach
    </div>

    {{-- Minimal 3-Step Custom Wizard --}}
    <div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
        {{-- Wizard Header & Stepper --}}
        <div class="px-6 py-4 bg-slate-50 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h2 class="text-base font-bold text-navy-900" x-text="'Configure: ' + active.label"></h2>
                <p class="text-xs text-slate-500" x-text="active.hint"></p>
            </div>
            <div class="flex items-center gap-1.5 text-[11px] font-semibold">
                <button type="button" @click="step = 1" :class="step === 1 ? 'bg-navy-900 text-white' : 'bg-white border border-slate-200 text-slate-600'" class="px-2.5 py-1 rounded-lg transition">1. Start</button>
                <span class="text-slate-300">→</span>
                <button type="button" @click="step = 2" :class="step === 2 ? 'bg-navy-900 text-white' : 'bg-white border border-slate-200 text-slate-600'" class="px-2.5 py-1 rounded-lg transition">2. Steps</button>
                <span class="text-slate-300">→</span>
                <button type="button" @click="step = 3" :class="step === 3 ? 'bg-navy-900 text-white' : 'bg-white border border-slate-200 text-slate-600'" class="px-2.5 py-1 rounded-lg transition">3. Preview &amp; Save</button>
            </div>
        </div>

        <form method="POST" :action="active.action" class="p-6">
            @csrf
            @method('PUT')

            {{-- STEP 1: Pick a quick starting style or build custom --}}
            <div x-show="step === 1" class="space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <p class="text-sm font-semibold text-slate-800">Choose how you want to set up <span class="text-navy-900" x-text="active.label"></span>:</p>
                    <button type="button" @click="step = 2" class="text-xs font-semibold text-accent hover:text-navy-900">Skip to step builder →</button>
                </div>

                @if($canEdit)
                    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                        @foreach($presets as $key => $preset)
                            <div class="rounded-xl border border-slate-200 p-4 flex flex-col gap-2 hover:border-accent transition">
                                <div class="font-bold text-sm text-slate-900">{{ $preset['label'] }}</div>
                                <div class="text-[11px] font-semibold text-accent">{{ $preset['size'] }}</div>
                                <p class="text-xs text-slate-500 flex-1">{{ $preset['hint'] }}</p>
                                <button type="button" @click="submitPreset('{{ $key }}', '{{ addslashes($preset['label']) }}')"
                                        class="mt-1 px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-navy-900 hover:text-white text-slate-700 text-xs font-semibold transition">
                                    Apply to all chains
                                </button>
                            </div>
                        @endforeach
                    </div>
                @endif

                <div class="pt-3 border-t border-slate-100 flex items-center justify-between">
                    <p class="text-xs text-slate-500">Or keep your other chains untouched and customize just this one.</p>
                    <button type="button" @click="step = 2" class="px-4 py-2 rounded-lg bg-navy-900 hover:bg-navy-700 text-white text-xs font-semibold">Customize steps →</button>
                </div>
            </div>

            {{-- STEP 2: Clean Visual Step Builder --}}
            <div x-show="step === 2" x-cloak class="space-y-4">
                <div class="space-y-3">
                    <template x-for="(s, i) in draftSteps" :key="i">
                        <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-4 space-y-3">
                            <div class="flex items-center justify-between gap-2">
                                <div class="flex items-center gap-2">
                                    <span class="inline-flex h-6 w-6 items-center justify-center rounded-full bg-navy-900 text-white text-xs font-bold" x-text="i + 1"></span>
                                    <span class="text-xs font-bold uppercase tracking-wider text-slate-500" x-text="i === draftSteps.length - 1 ? 'Final Sign-off' : 'Review Step'"></span>
                                </div>
                                <div class="flex items-center gap-1" x-show="canEdit">
                                    <button type="button" x-show="i > 0" @click="moveStep(i, -1)" class="px-2 py-1 rounded border border-slate-200 bg-white text-[11px] text-slate-600 hover:border-accent" title="Move up">↑</button>
                                    <button type="button" x-show="i < draftSteps.length - 1" @click="moveStep(i, 1)" class="px-2 py-1 rounded border border-slate-200 bg-white text-[11px] text-slate-600 hover:border-accent" title="Move down">↓</button>
                                    <button type="button" x-show="draftSteps.length > 1" @click="draftSteps.splice(i, 1)" class="px-2 py-1 rounded border border-rose-200 bg-white text-[11px] font-semibold text-rose-600 hover:bg-rose-50">Remove</button>
                                </div>
                            </div>

                            <div class="grid gap-3 sm:grid-cols-12">
                                <div class="sm:col-span-5">
                                    <label class="block text-[11px] font-semibold text-slate-600 mb-1">Step Label *</label>
                                    <input type="text" :name="`steps[${i}][label]`" x-model="s.label" :disabled="!canEdit" required maxlength="60" placeholder="e.g. HR Check"
                                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                                    <div class="mt-1 flex flex-wrap gap-1" x-show="canEdit">
                                        <template x-for="chip in ['Line manager', 'HR check', 'Finance review', 'Final sign-off']" :key="chip">
                                            <button type="button" @click="s.label = chip" class="px-1.5 py-0.5 rounded bg-white border border-slate-200 text-[10px] text-slate-500 hover:border-accent hover:text-navy-900" x-text="chip"></button>
                                        </template>
                                    </div>
                                </div>

                                <div class="sm:col-span-3">
                                    <label class="block text-[11px] font-semibold text-slate-600 mb-1">Workflow Stage</label>
                                    <select :name="`steps[${i}][stage]`" x-model="s.stage" :disabled="!canEdit"
                                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                                        @foreach($stages as $stKey => $stLabel)
                                            <option value="{{ $stKey }}">{{ $stLabel }}</option>
                                        @endforeach
                                    </select>
                                </div>

                                <div class="sm:col-span-3">
                                    <label class="block text-[11px] font-semibold text-slate-600 mb-1">Who Acts *</label>
                                    <select :name="`steps[${i}][approver]`" x-model="s.approver" :disabled="!canEdit"
                                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                                        <template x-for="(label, key) in active.approverOptions" :key="key">
                                            <option :value="key" x-text="label"></option>
                                        </template>
                                    </select>
                                </div>

                                <div class="sm:col-span-3" x-show="s.approver === 'org_role'">
                                    <label class="block text-[11px] font-semibold text-slate-600 mb-1">Custom Org Role *</label>
                                    <select :name="`steps[${i}][org_role_id]`" x-model="s.org_role_id" :disabled="!canEdit"
                                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                                        <option value="">Select role…</option>
                                        @foreach($orgRoles as $r)
                                            <option value="{{ $r->id }}">{{ $r->name }}</option>
                                        @endforeach
                                    </select>
                                </div>

                                <div class="sm:col-span-3" x-show="active.supportsAmount && i > 0">
                                    <label class="block text-[11px] font-semibold text-slate-600 mb-1">Only Over (K)</label>
                                    <input type="number" step="0.01" min="0" :name="`steps[${i}][min_amount]`" x-model="s.min_amount" :disabled="!canEdit" placeholder="Any amount"
                                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                                </div>
                            </div>

                            <div x-show="namedAllowed && s.approver === 'users'" class="pt-2 border-t border-slate-200/70">
                                <p class="text-[11px] font-semibold text-slate-600 mb-1.5">Pick specific people (any one can approve):</p>
                                <div class="flex flex-wrap gap-2">
                                    <template x-for="person in staff" :key="person.id">
                                        <label class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-xs cursor-pointer">
                                            <input type="checkbox" :name="`steps[${i}][user_ids][]`" :value="person.id" :disabled="!canEdit"
                                                   :checked="(s.user_ids || []).map(Number).includes(person.id)"
                                                   @change="toggleUser(i, person.id)">
                                            <span class="font-semibold text-slate-800" x-text="person.name"></span>
                                            <span class="text-slate-400 text-[10px]" x-text="person.role"></span>
                                        </label>
                                    </template>
                                </div>
                            </div>
                        </div>
                    </template>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-3 pt-1">
                    <button type="button" x-show="canEdit && draftSteps.length < maxSteps"
                            @click="draftSteps.push({ label: 'Final sign-off', approver: 'admin', user_ids: [], min_amount: null })"
                            class="px-3 py-1.5 rounded-lg border border-dashed border-accent text-xs font-semibold text-navy-900 hover:bg-sky-50">
                        + Add Step (<span x-text="draftSteps.length"></span>/<span x-text="maxSteps"></span>)
                    </button>
                    <label class="inline-flex items-center gap-2 text-xs text-slate-700">
                        <input type="hidden" name="block_self_approval" value="0">
                        <input type="checkbox" name="block_self_approval" value="1" x-model="draftBlockSelf" :disabled="!canEdit" class="rounded border-slate-300">
                        Prevent self-approval (preparer can't approve their own request)
                    </label>
                </div>

                <div class="pt-4 border-t border-slate-100 flex items-center justify-between">
                    <button type="button" @click="step = 1" class="px-4 py-2 rounded-lg border border-slate-300 text-xs font-semibold text-slate-700 hover:bg-slate-50">← Back</button>
                    <button type="button" @click="step = 3" class="px-4 py-2 rounded-lg bg-navy-900 hover:bg-navy-700 text-white text-xs font-semibold">Preview &amp; Save →</button>
                </div>
            </div>

            {{-- STEP 3: Plain-English Live Preview & Save --}}
            <div x-show="step === 3" x-cloak class="space-y-5">
                <div class="rounded-xl border border-sky-200 bg-sky-50/70 p-5 space-y-3">
                    <div class="text-xs font-bold uppercase tracking-wider text-navy-900">Live Approval Flow Preview</div>
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="px-3 py-1.5 rounded-lg bg-white border border-slate-200 text-xs font-semibold text-slate-700">Submitted</span>
                        <template x-for="(s, i) in draftSteps" :key="i">
                            <span class="inline-flex items-center gap-2">
                                <span class="text-accent font-bold">→</span>
                                <span class="px-3 py-1.5 rounded-lg bg-navy-900 text-white text-xs font-semibold">
                                    <span x-text="(i + 1) + '. ' + (s.label || 'Step ' + (i + 1))"></span>
                                    <span class="opacity-75 font-normal" x-text="'(' + (approverLabels[s.approver] || s.approver) + ')'"></span>
                                    <span x-show="active.supportsAmount && i > 0 && s.min_amount" class="ml-1 text-accent-light font-normal" x-text="'> K' + Number(s.min_amount).toLocaleString()"></span>
                                </span>
                            </span>
                        </template>
                        <span class="text-emerald-600 font-bold">→</span>
                        <span class="px-3 py-1.5 rounded-lg bg-emerald-50 border border-emerald-200 text-xs font-semibold text-emerald-700">Approved</span>
                    </div>
                    <p class="text-xs text-slate-600">
                        <span x-show="draftBlockSelf">Self-approval is <strong>blocked</strong> (unless the requester is the only eligible approver).</span>
                        <span x-show="!draftBlockSelf">Self-approval is <strong>allowed</strong>.</span>
                        Changes apply to new requests only; pending requests keep their current steps.
                    </p>
                </div>

                {{-- Hidden inputs are already inside Step 2 (still in DOM with x-show) so form submits cleanly! --}}
                <div class="pt-2 border-t border-slate-100 flex flex-wrap items-center justify-between gap-3">
                    <button type="button" @click="step = 2" class="px-4 py-2 rounded-lg border border-slate-300 text-xs font-semibold text-slate-700 hover:bg-slate-50">← Edit Steps</button>
                    @if($canEdit)
                        <div class="flex items-center gap-3">
                            <button type="submit" name="reset" value="1" formnovalidate x-show="active.configured"
                                    data-confirm="Reset this approval chain back to the default?"
                                    class="text-xs font-semibold text-slate-500 hover:text-rose-600 hover:underline">
                                Reset to default
                            </button>
                            <button type="submit" class="px-5 py-2.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold">
                                Save Approval Chain
                            </button>
                        </div>
                    @endif
                </div>
            </div>
        </form>
    </div>

    {{-- Hidden form for 1-click preset apply --}}
    @if($canEdit)
        <form x-ref="presetForm" method="POST" action="{{ route('settings.approvals.presets.store') }}" class="hidden">
            @csrf
            <input type="hidden" name="preset" x-ref="presetInput">
        </form>
    @endif
</div>

<script>
function approvalWizard(cfg) {
    const initial = cfg.chains[cfg.firstType];
    return {
        chains: cfg.chains,
        selectedType: cfg.firstType,
        maxSteps: cfg.maxSteps,
        canEdit: cfg.canEdit,
        namedAllowed: cfg.namedAllowed,
        staff: cfg.staff,
        approverLabels: cfg.approverLabels,
        step: 1,
        draftSteps: JSON.parse(JSON.stringify(initial.steps)),
        draftBlockSelf: Boolean(initial.blockSelf),

        get active() {
            return this.chains[this.selectedType];
        },
        openChain(type) {
            this.selectedType = type;
            const c = this.chains[type];
            this.draftSteps = JSON.parse(JSON.stringify(c.steps));
            this.draftBlockSelf = Boolean(c.blockSelf);
            this.step = 2;
        },
        moveStep(idx, delta) {
            const target = idx + delta;
            if (target < 0 || target >= this.draftSteps.length) return;
            const copy = [...this.draftSteps];
            [copy[idx], copy[target]] = [copy[target], copy[idx]];
            this.draftSteps = copy;
        },
        toggleUser(stepIdx, userId) {
            const arr = (this.draftSteps[stepIdx].user_ids || []).map(Number);
            const pos = arr.indexOf(Number(userId));
            if (pos >= 0) arr.splice(pos, 1);
            else arr.push(Number(userId));
            this.draftSteps[stepIdx].user_ids = arr;
        },
        async submitPreset(key, label) {
            const ok = await window.zsConfirm({
                title: 'Use the "' + label + '" preset?',
                message: 'This replaces the approval chain for every workflow with the preset. You can adjust each chain afterwards.',
                confirmText: 'Replace all chains',
                tone: 'danger',
            });
            if (!ok) return;
            this.$refs.presetInput.value = key;
            this.$refs.presetForm.submit();
        },
    };
}
</script>
@endsection
