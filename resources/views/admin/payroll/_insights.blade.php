@php
    $fmtChange = function (?float $change, ?float $pct) {
        if ($change === null) return null;
        $sign = $change > 0 ? '+' : ($change < 0 ? '−' : '');
        return $sign.'K'.number_format(abs($change), 2).($pct !== null ? ' ('.$sign.rtrim(rtrim(number_format(abs($pct), 1), '0'), '.').'%)' : '');
    };
    $prev = $insights['previous'];
@endphp
<section aria-label="Run insights" class="mb-6 rounded-xl border border-slate-200 bg-white p-4">
    <div class="grid gap-4 grid-cols-2 lg:grid-cols-5">
        <div>
            <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Net pay</div>
            <div class="text-lg font-bold text-navy tabular-nums">K {{ number_format($insights['net']['now'], 2) }}</div>
            @if($c = $fmtChange($insights['net']['change'], $insights['net']['pct']))
                <div class="text-xs text-slate-500">{{ $c }} vs {{ $prev->period }}</div>
            @endif
        </div>
        <div>
            <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Gross pay</div>
            <div class="text-lg font-bold text-slate-900 tabular-nums">K {{ number_format($insights['gross']['now'], 2) }}</div>
            @if($c = $fmtChange($insights['gross']['change'], $insights['gross']['pct']))<div class="text-xs text-slate-500">{{ $c }}</div>@endif
        </div>
        <div>
            <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">People</div>
            <div class="text-lg font-bold text-slate-900">{{ $insights['headcount'] }}</div>
            @if($prev)<div class="text-xs text-slate-500">+{{ count($insights['joiners']) }} joined · −{{ count($insights['leavers']) }} left</div>@endif
        </div>
        <div>
            <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Overtime</div>
            <div class="text-lg font-bold text-slate-900 tabular-nums">K {{ number_format($insights['overtime']['now'], 2) }}</div>
            @if($c = $fmtChange($insights['overtime']['change'], $insights['overtime']['pct']))<div class="text-xs text-slate-500">{{ $c }}</div>@endif
        </div>
        <div>
            <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Alerts</div>
            <div class="text-lg font-bold {{ $insights['blockers'] ? 'text-rose-600' : ($insights['warnings'] ? 'text-amber-600' : 'text-emerald-600') }}">
                {{ $insights['blockers'] ? $insights['blockers'].' blocking' : ($insights['warnings'] ? $insights['warnings'].' to review' : 'None open') }}
            </div>
            @if($insights['first_blocker_item'])
                <a href="#item-{{ $insights['first_blocker_item'] }}" class="text-xs font-semibold text-rose-700 hover:underline">Jump to first blocker →</a>
            @elseif($insights['blockers'] || $insights['warnings'])
                <a href="#alerts" class="text-xs font-semibold text-slate-600 hover:underline">See alerts →</a>
            @endif
        </div>
    </div>
    @if($insights['notes'])
        <ul class="mt-3 pt-3 border-t border-slate-100 flex flex-wrap gap-x-5 gap-y-1 text-xs text-slate-600">
            @foreach($insights['notes'] as $note)
                <li class="flex items-start gap-1.5"><span class="mt-1 h-1.5 w-1.5 rounded-full bg-accent shrink-0" aria-hidden="true"></span>{{ $note }}</li>
            @endforeach
        </ul>
    @elseif(! $prev && ! $run->isOffCycle())
        <p class="mt-3 pt-3 border-t border-slate-100 text-xs text-slate-500">This is the first locked month to compare against. Changes month to month will show here from next payroll.</p>
    @endif
</section>
