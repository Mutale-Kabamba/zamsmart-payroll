{{-- Statutory rule editor (ZamSmart Super Admin). Expects: $activeRule, $currentRule, $ruleVersions --}}
    <div class="bg-white rounded-xl border border-slate-200 p-6">
        @php
            $today = now()->startOfDay();
            $ruleState = fn ($r) => $currentRule && $r->id === $currentRule->id ? 'current' : ($r->effective_from->gt($today) ? 'upcoming' : 'past');
            $stateStyles = ['current' => 'bg-emerald-50 text-emerald-700 border-emerald-200', 'upcoming' => 'bg-sky-50 text-sky-700 border-sky-200', 'past' => 'bg-slate-100 text-slate-500 border-slate-200'];
            $stateLabels = ['current' => 'In force', 'upcoming' => 'Upcoming', 'past' => 'Past'];
        @endphp
        <div class="flex items-start justify-between gap-3 mb-3">
            <h2 class="text-base font-bold text-slate-900">Statutory Rules</h2>
            <span class="shrink-0 rounded-full border px-2.5 py-0.5 text-xs font-semibold {{ $stateStyles[$ruleState($activeRule)] }}">{{ $stateLabels[$ruleState($activeRule)] }}</span>
        </div>
        @if($ruleVersions->count() > 1)
            <div class="flex flex-wrap gap-2 mb-4">
                @foreach($ruleVersions as $version)
                    <a href="{{ route('platform.statutory-rules.index', ['rule' => $version->id]) }}"
                       class="rounded-lg border px-3 py-1.5 text-xs {{ $version->id === $activeRule->id ? 'border-teal-500 bg-teal-50 text-teal-800 font-semibold' : 'border-slate-200 text-slate-600 hover:border-teal-300' }}">
                        {{ $version->effective_from->format('d M Y') }} – {{ $version->effective_to?->format('d M Y') ?? 'open' }}
                        <span class="ml-1 text-[10px] uppercase tracking-wide opacity-70">{{ $stateLabels[$ruleState($version)] }}</span>
                    </a>
                @endforeach
            </div>
        @endif
        <p class="text-xs text-slate-500 mb-4">Payroll runs use the version in force on their pay date. Editing a version changes future calculations that use it; approved runs keep their frozen payslips.</p>
        <form method="POST" action="{{ route('platform.statutory-rules.update', $activeRule) }}" class="space-y-3">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Rule Version Name</label>
                <input name="name" value="{{ $activeRule->name }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">NAPSA Emp / Er Rate</label>
                    <div class="flex gap-2">
                        <input name="napsa_employee_rate" type="number" step="0.001" value="{{ $activeRule->napsa_employee_rate }}" class="w-1/2 rounded-lg border border-slate-300 px-2 py-1.5 text-sm">
                        <input name="napsa_employer_rate" type="number" step="0.001" value="{{ $activeRule->napsa_employer_rate }}" class="w-1/2 rounded-lg border border-slate-300 px-2 py-1.5 text-sm">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">NAPSA Ceiling / Max Contrib</label>
                    <div class="flex gap-2">
                        <input name="napsa_insurable_ceiling" type="number" step="0.01" value="{{ $activeRule->napsa_insurable_ceiling }}" class="w-1/2 rounded-lg border border-slate-300 px-2 py-1.5 text-sm">
                        <input name="napsa_max_employee_contribution" type="number" step="0.01" value="{{ $activeRule->napsa_max_employee_contribution }}" class="w-1/2 rounded-lg border border-slate-300 px-2 py-1.5 text-sm">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">NHIMA Emp / Er Rate</label>
                    <div class="flex gap-2">
                        <input name="nhima_employee_rate" type="number" step="0.001" value="{{ $activeRule->nhima_employee_rate }}" class="w-1/2 rounded-lg border border-slate-300 px-2 py-1.5 text-sm">
                        <input name="nhima_employer_rate" type="number" step="0.001" value="{{ $activeRule->nhima_employer_rate }}" class="w-1/2 rounded-lg border border-slate-300 px-2 py-1.5 text-sm">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">SDL Rate</label>
                    <input name="sdl_rate" type="number" step="0.001" value="{{ $activeRule->sdl_rate }}" class="w-full rounded-lg border border-slate-300 px-2 py-1.5 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">WHT on contractors (resident / non-resident)</label>
                    <div class="flex gap-2">
                        <input name="wht_rate" type="number" step="0.001" min="0" max="0.5" value="{{ $activeRule->wht_rate }}" class="w-1/2 rounded-lg border border-slate-300 px-2 py-1.5 text-sm" aria-label="WHT resident">
                        <input name="wht_rate_non_resident" type="number" step="0.001" min="0" max="0.5" value="{{ $activeRule->wht_rate_non_resident }}" class="w-1/2 rounded-lg border border-slate-300 px-2 py-1.5 text-sm" aria-label="WHT non-resident">
                    </div>
                </div>
                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Returns due (day of the following month)</label>
                    <div class="flex flex-wrap gap-2">
                        @foreach(config('zambia.filing_due_days') as $agency => $default)
                            <label class="flex items-center gap-1 text-xs text-slate-600">{{ $agency }}
                                <input name="filing_due_days[{{ $agency }}]" type="number" min="1" max="28" value="{{ ($activeRule->filing_due_days ?? [])[$agency] ?? $default }}" class="w-14 rounded-lg border border-slate-300 px-2 py-1 text-sm">
                            </label>
                        @endforeach
                    </div>
                </div>
            </div>
            @php
                $payeBandsUi = collect($activeRule->paye_bands ?? [])->map(fn ($b) => [
                    'min' => (float) ($b['min'] ?? 0),
                    'max' => isset($b['max']) && $b['max'] !== null ? (float) $b['max'] : '',
                    'rate_percent' => round(((float) ($b['rate'] ?? 0)) * 100, 2),
                ])->values()->all();

                $minWagesUi = collect($activeRule->minimum_wages ?? [])->map(fn ($amt, $cat) => [
                    'category' => (string) $cat,
                    'amount' => (float) $amt,
                ])->values()->all();
            @endphp

            <div x-data="statutoryEditors({
                    bands: @js($payeBandsUi),
                    wages: @js($minWagesUi)
                })" class="space-y-4 pt-1">

                {{-- ZRA PAYE Monthly Bands Editor --}}
                <div class="rounded-xl border border-slate-200 p-3.5 bg-slate-50/60">
                    <div class="flex items-center justify-between mb-2">
                        <div>
                            <label class="block text-xs font-bold text-slate-800">ZRA PAYE Monthly Tax Bands</label>
                            <p class="text-[11px] text-slate-500">Leave "To (ZMW)" blank for the top open-ended bracket.</p>
                        </div>
                        <button type="button" @click="addBand()" class="px-2.5 py-1 rounded-lg bg-teal-50 hover:bg-teal-100 text-teal-700 border border-teal-200 text-[11px] font-semibold">
                            + Add Band
                        </button>
                    </div>

                    <div class="space-y-2">
                        <div class="grid grid-cols-12 gap-2 text-[10px] font-semibold uppercase text-slate-500 px-1">
                            <div class="col-span-4">From (ZMW)</div>
                            <div class="col-span-4">To (ZMW)</div>
                            <div class="col-span-3">Rate (%)</div>
                            <div class="col-span-1"></div>
                        </div>

                        <template x-for="(band, idx) in bands" :key="idx">
                            <div class="grid grid-cols-12 gap-2 items-center">
                                <div class="col-span-4">
                                    <input type="number" step="0.01" min="0" required
                                        :name="`paye_bands[${idx}][min]`"
                                        x-model="band.min"
                                        class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs tabular-nums">
                                </div>
                                <div class="col-span-4">
                                    <input type="number" step="0.01" min="0"
                                        :name="`paye_bands[${idx}][max]`"
                                        x-model="band.max"
                                        placeholder="No limit"
                                        class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs tabular-nums">
                                </div>
                                <div class="col-span-3 relative">
                                    <input type="number" step="0.01" min="0" max="100" required
                                        :name="`paye_bands[${idx}][rate_percent]`"
                                        x-model="band.rate_percent"
                                        class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 pr-6 text-xs tabular-nums">
                                    <span class="absolute right-2 top-1/2 -translate-y-1/2 text-[11px] text-slate-400">%</span>
                                </div>
                                <div class="col-span-1 text-right">
                                    <button type="button" @click="bands.splice(idx, 1)" :disabled="bands.length <= 1"
                                        class="p-1 text-slate-400 hover:text-rose-600 disabled:opacity-30 text-xs" title="Remove band">✕</button>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>

                {{-- Minimum Wages by Category Editor --}}
                <div class="rounded-xl border border-slate-200 p-3.5 bg-slate-50/60">
                    <div class="flex items-center justify-between mb-2">
                        <div>
                            <label class="block text-xs font-bold text-slate-800">Minimum Wages by Job Category</label>
                            <p class="text-[11px] text-slate-500">Used by Smart Anomaly Checks to flag salaries below statutory floors.</p>
                        </div>
                        <button type="button" @click="addWage()" class="px-2.5 py-1 rounded-lg bg-teal-50 hover:bg-teal-100 text-teal-700 border border-teal-200 text-[11px] font-semibold">
                            + Add Category
                        </button>
                    </div>

                    <div class="space-y-2">
                        <div class="grid grid-cols-12 gap-2 text-[10px] font-semibold uppercase text-slate-500 px-1">
                            <div class="col-span-6">Job Category</div>
                            <div class="col-span-5">Monthly Floor (ZMW)</div>
                            <div class="col-span-1"></div>
                        </div>

                        <template x-if="wages.length === 0">
                            <div class="text-center text-xs text-slate-400 py-2 border border-dashed border-slate-300 rounded-lg">No minimum wage floors configured.</div>
                        </template>

                        <template x-for="(wage, idx) in wages" :key="idx">
                            <div class="grid grid-cols-12 gap-2 items-center">
                                <div class="col-span-6">
                                    <input type="text" required
                                        :name="`minimum_wages[${idx}][category]`"
                                        x-model="wage.category"
                                        placeholder="e.g. general, skilled"
                                        class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs">
                                </div>
                                <div class="col-span-5">
                                    <input type="number" step="0.01" min="0" required
                                        :name="`minimum_wages[${idx}][amount]`"
                                        x-model="wage.amount"
                                        class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs tabular-nums">
                                </div>
                                <div class="col-span-1 text-right">
                                    <button type="button" @click="wages.splice(idx, 1)"
                                        class="p-1 text-slate-400 hover:text-rose-600 text-xs" title="Remove category">✕</button>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>
            </div>

            <button type="submit" class="px-5 py-2 rounded-lg bg-slate-800 hover:bg-slate-900 text-white text-sm font-semibold">Update Statutory Rules</button>
        </form>
    </div>

<script>
function statutoryEditors(cfg) {
    return {
        bands: cfg.bands || [],
        wages: cfg.wages || [],
        addBand() {
            const last = this.bands[this.bands.length - 1];
            const nextMin = last && last.max !== '' && last.max !== null ? Number(last.max) : (last ? Number(last.min || 0) + 1000 : 0);
            this.bands.push({ min: nextMin, max: '', rate_percent: 0 });
        },
        addWage() {
            this.wages.push({ category: '', amount: 0 });
        },
    };
}
</script>
