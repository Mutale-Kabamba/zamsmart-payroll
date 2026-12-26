@extends('layouts.app')
@section('title', 'Approvals — ZamSmart Payroll')

@section('content')
@php
    $canEdit = auth()->user()->can('manage-settings');
    $planNote = match ($limits['max_steps']) {
        1 => 'Your plan allows one approver per request. Growth adds a second step and line managers; Enterprise adds a third step, amount limits and named approvers.',
        2 => 'Your plan allows two steps and line managers. Enterprise adds a third step, amount limits and named approvers.',
        default => 'Your plan allows up to three steps, amount limits and named approvers.',
    };
    $presetFits = function (array $preset) use ($limits) {
        foreach ($preset['chains'] as $steps) {
            if (count($steps) > $limits['max_steps']) return false;
            foreach ($steps as $s) {
                if (($s['approver'] ?? '') === 'line_manager' && ! $limits['line_manager']) return false;
                if (isset($s['min_amount']) && ! $limits['thresholds']) return false;
            }
        }
        return true;
    };
@endphp
<div class="mb-6 text-center sm:text-left">
    <a href="{{ route('settings.index') }}" class="text-xs font-semibold text-teal-700 hover:underline">← Settings</a>
    <h1 class="text-2xl font-bold text-slate-900 mt-1">Approvals</h1>
    <p class="text-sm text-slate-500">Decide who approves what at your company. Each request goes through its steps in order; everyone involved is emailed when it's their turn.</p>
    <p class="text-xs text-slate-400 mt-1">{{ $planNote }}</p>
</div>

@if($errors->any())
    <div class="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ $errors->first() }}</div>
@endif

{{-- Starting points --}}
@if($canEdit)
<section class="mb-8">
    <h2 class="text-base font-bold text-slate-900 mb-1">How does your company approve?</h2>
    <p class="text-xs text-slate-500 mb-3">Pick the closest starting point. It fills in every chain below, and you can change any step afterwards.</p>
    <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
        @foreach($presets as $key => $preset)
            @php $fits = $presetFits($preset); @endphp
            <form method="POST" action="{{ route('settings.approvals.presets.store') }}"
                  class="bg-white rounded-xl border p-4 flex flex-col gap-2 {{ collect($chains)->every(fn ($c) => ($c['preset'] ?? null) === $key) ? 'border-teal-500 ring-1 ring-teal-500' : 'border-slate-200' }}"
                  onsubmit="return confirm('Replace all your approval chains with “{{ $preset['label'] }}”?')">
                @csrf
                <input type="hidden" name="preset" value="{{ $key }}">
                <div>
                    <div class="font-semibold text-slate-900">{{ $preset['label'] }}</div>
                    <div class="text-[11px] font-semibold text-teal-700">{{ $preset['size'] }}</div>
                </div>
                <p class="text-xs text-slate-500">{{ $preset['hint'] }}</p>
                <ul class="text-[11px] text-slate-600 space-y-0.5 flex-1">
                    @foreach($preset['chains'] as $type => $steps)
                        <li><span class="text-slate-400">{{ $types[$type]['label'] }}:</span>
                            {{ collect($steps)->map(fn ($s) => $s['label'].(isset($s['min_amount']) ? ' (over K'.number_format($s['min_amount']).')' : ''))->join(' → ') }}</li>
                    @endforeach
                </ul>
                @unless($fits)
                    <p class="text-[11px] text-amber-700 bg-amber-50 rounded px-2 py-1">Uses more than your plan allows: extra steps are skipped (the final sign-off is kept).</p>
                @endunless
                <button class="self-start mt-1 px-3 py-1.5 rounded-lg bg-teal-600 hover:bg-teal-700 text-white text-xs font-semibold">Use this</button>
            </form>
        @endforeach
    </div>
</section>
@endif

@if($limits['line_manager'] && $managersSet === 0)
    <div class="mb-4 rounded-xl border border-sky-200 bg-sky-50 px-4 py-3 text-sm text-sky-900">
        <strong>Tip:</strong> to use "Line manager" steps, set who each person reports to on their employee profile (Reports to). Steps with no line manager are skipped.
    </div>
@endif

{{-- Chains --}}
<section class="space-y-4">
    @foreach($types as $type => $meta)
        @php
            $chain = $chains[$type];
            $approverOptions = collect($approvers)->filter(fn ($label, $key) =>
                ($key !== 'line_manager' || ($meta['line_manager'] && $limits['line_manager'])) && ($key !== 'users' || $limits['named']))->all();
        @endphp
        <form method="POST" action="{{ route('settings.approvals.update', $type) }}"
              x-data="chainEditor(@js($chain['steps']), {{ $limits['max_steps'] }})"
              class="bg-white rounded-xl border border-slate-200 p-4">
            @csrf @method('PUT')
            <div class="flex flex-wrap items-start gap-2 mb-3">
                <div class="flex-1 min-w-0">
                    <h3 class="font-semibold text-slate-900">{{ $meta['label'] }}
                        @unless($chain['configured'])<span class="ml-1 px-1.5 py-0.5 rounded bg-slate-100 text-slate-500 text-[10px] font-semibold align-middle">Default</span>@endunless
                    </h3>
                    <p class="text-xs text-slate-500">{{ $meta['hint'] }}</p>
                </div>
            </div>

            <fieldset @disabled(! $canEdit) class="space-y-2">
                <template x-for="(step, i) in steps" :key="i">
                    <div class="grid gap-2 sm:grid-cols-12 items-start rounded-lg border border-slate-200 bg-slate-50/60 p-2.5">
                        <div class="sm:col-span-1 text-xs font-bold text-slate-400 pt-2" x-text="'Step ' + (i + 1)"></div>
                        <label class="sm:col-span-3 text-xs">
                            <span class="sr-only">Step name</span>
                            <input type="text" :name="`steps[${i}][label]`" x-model="step.label" maxlength="60" required placeholder="e.g. HR review"
                                   class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-sm">
                        </label>
                        <label class="sm:col-span-3 text-xs">
                            <span class="sr-only">Who approves</span>
                            <select :name="`steps[${i}][approver]`" x-model="step.approver" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-sm">
                                @foreach($approverOptions as $key => $label)
                                    <option value="{{ $key }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </label>
                        @if($meta['amount'] && $limits['thresholds'])
                            <label class="sm:col-span-3 text-xs" x-show="i > 0">
                                <span class="flex items-center gap-1.5">
                                    <span class="text-slate-500 whitespace-nowrap">Only over K</span>
                                    <input type="number" step="0.01" min="0" :name="`steps[${i}][min_amount]`" x-model="step.min_amount" placeholder="any amount"
                                           class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-sm">
                                </span>
                            </label>
                        @endif
                        <div class="sm:col-span-2 sm:text-right" :class="{ 'sm:col-start-11': ! {{ $meta['amount'] && $limits['thresholds'] ? 'true' : 'false' }} || i === 0 }">
                            <button type="button" x-show="steps.length > 1" @click="steps.splice(i, 1)" class="text-xs font-semibold text-rose-600 hover:underline pt-2">Remove</button>
                        </div>
                        @if($limits['named'])
                            <div class="sm:col-span-11 sm:col-start-2" x-show="step.approver === 'users'">
                                <div class="text-[11px] text-slate-500 mb-1">Any one of these people can approve:</div>
                                <div class="flex flex-wrap gap-x-4 gap-y-1">
                                    @foreach($staff as $person)
                                        <label class="inline-flex items-center gap-1.5 text-xs text-slate-700">
                                            <input type="checkbox" :name="`steps[${i}][user_ids][]`" value="{{ $person->id }}"
                                                   :checked="(step.user_ids || []).map(Number).includes({{ $person->id }})">
                                            {{ $person->name }} <span class="text-slate-400">{{ $person->job_title ?: ($person->role === 'admin' ? 'Admin' : 'HR / Accountant') }}</span>
                                        </label>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </div>
                </template>

                <div class="flex flex-wrap items-center gap-3 pt-1">
                    <button type="button" x-show="steps.length < max" @click="steps.push({ label: '', approver: 'admin', user_ids: [], min_amount: null })"
                            class="text-xs font-semibold text-teal-700 hover:underline">+ Add a step</button>
                    <label class="inline-flex items-center gap-1.5 text-xs text-slate-700">
                        <input type="hidden" name="block_self_approval" value="0">
                        <input type="checkbox" name="block_self_approval" value="1" @checked($chain['block_self'])>
                        The person who prepared or asked for it can't approve it (unless they're the only approver)
                    </label>
                </div>

                @if($canEdit)
                    <div class="flex flex-wrap items-center gap-2 pt-2 border-t border-slate-100">
                        <button class="px-3.5 py-1.5 rounded-lg bg-teal-600 hover:bg-teal-700 text-white text-xs font-semibold">Save chain</button>
                        @if($chain['configured'])
                            <button name="reset" value="1" formnovalidate class="text-xs font-semibold text-slate-500 hover:underline"
                                    onclick="return confirm('Go back to the default for {{ $meta['label'] }}?')">Reset to default</button>
                        @endif
                    </div>
                @endif
            </fieldset>
        </form>
    @endforeach
</section>

<script>
    function chainEditor(steps, max) {
        return {
            steps: steps.map(s => ({ label: s.label, approver: s.approver, user_ids: s.user_ids || [], min_amount: s.min_amount })),
            max,
        };
    }
</script>
@endsection
