@php
    $openBlockers = $insights['blockers'];
    $locked = $run->isLocked();
    $steps = [
        ['label' => 'Verify inputs', 'hint' => 'Overtime, unpaid days and one-off lines', 'href' => '#employees', 'done' => $locked || $run->last_edited_at !== null],
        ['label' => 'Resolve alerts', 'hint' => $openBlockers ? "{$openBlockers} blocking" : ($insights['warnings'] ? "{$insights['warnings']} to review" : 'All clear'), 'href' => '#alerts', 'done' => $locked || $openBlockers === 0],
        ['label' => 'Approve & lock', 'hint' => $locked ? 'Locked '.$run->approved_at?->format('d M') : 'An admin signs off', 'href' => null, 'done' => $locked],
        ['label' => 'Export & pay', 'hint' => $run->status === 'paid' ? 'Marked paid' : 'Returns, bank file, payslips', 'href' => '#exports', 'done' => $run->status === 'paid'],
    ];
    $current = collect($steps)->search(fn ($s) => ! $s['done']);
    $current = $current === false ? count($steps) : $current;
@endphp
<nav aria-label="Payroll steps" class="mb-6">
    <ol class="grid grid-cols-2 md:grid-cols-4 gap-2">
        @foreach($steps as $i => $step)
            @php $state = $step['done'] ? 'done' : ($i === $current ? 'current' : 'todo'); @endphp
            <li>
                <a @if($step['href']) href="{{ $step['href'] }}" @endif @if($state === 'current') aria-current="step" @endif
                   class="flex items-center gap-3 rounded-xl border px-3 py-2.5 h-full {{ $state === 'current' ? 'border-accent bg-white shadow-sm ring-1 ring-accent/30' : ($state === 'done' ? 'border-slate-200 bg-white' : 'border-slate-200 bg-slate-50') }} {{ $step['href'] ? 'hover:border-accent' : '' }}">
                    <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full text-xs font-bold {{ $state === 'done' ? 'bg-emerald-500 text-white' : ($state === 'current' ? 'bg-navy text-white' : 'bg-slate-200 text-slate-500') }}">
                        @if($state === 'done')
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg><span class="sr-only">Done:</span>
                        @else
                            {{ $i + 1 }}
                        @endif
                    </span>
                    <span class="min-w-0 text-left">
                        <span class="block text-sm font-semibold {{ $state === 'todo' ? 'text-slate-500' : 'text-slate-900' }}">{{ $step['label'] }}</span>
                        <span class="block text-[11px] text-slate-500 truncate">{{ $step['hint'] }}</span>
                    </span>
                </a>
            </li>
        @endforeach
    </ol>
</nav>
