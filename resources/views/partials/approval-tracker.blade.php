{{-- Steps of an approval chain: ✓ approved (who, when), ⤼ skipped, ✕ rejected, ⏳ waiting. Needs $approval (ApprovalRequest). --}}
@php
    $approvalSvc = app(\App\Services\ApprovalService::class);
    $actionsByStep = $approval->actions->groupBy('step');
@endphp
<ol class="flex flex-wrap items-center gap-x-1.5 gap-y-1 text-[11px] {{ $class ?? '' }}">
    @foreach($approval->steps as $i => $step)
        @php
            $n = $i + 1;
            $act = $actionsByStep->get($n)?->last();
            $state = match (true) {
                $act?->decision === 'approved' => 'done',
                $act?->decision === 'rejected' => 'rejected',
                $act?->decision === 'skipped' => 'skipped',
                $approval->isPending() && $n === $approval->current_step => 'current',
                default => 'todo',
            };
        @endphp
        @if($i > 0)<li class="text-slate-300" aria-hidden="true">→</li>@endif
        <li class="inline-flex items-center gap-1 rounded-full border px-2 py-0.5
            {{ ['done' => 'border-emerald-200 bg-emerald-50 text-emerald-800', 'rejected' => 'border-rose-200 bg-rose-50 text-rose-700', 'skipped' => 'border-slate-200 bg-slate-50 text-slate-400 line-through', 'current' => 'border-amber-300 bg-amber-50 text-amber-800 font-semibold', 'todo' => 'border-slate-200 bg-white text-slate-500'][$state] }}"
            title="{{ $act?->note }}">
            <span aria-hidden="true">{{ ['done' => '✓', 'rejected' => '✕', 'skipped' => '⤼', 'current' => '⏳', 'todo' => '○'][$state] }}</span>
            <span>{{ $step['label'] }}</span>
            @if($state === 'done' || $state === 'rejected')
                <span class="font-normal opacity-80">· {{ $act->user?->name ?? 'Someone' }}, {{ $act->created_at?->format('j M H:i') }}</span>
            @elseif($state === 'current')
                <span class="font-normal">· {{ $approvalSvc->approverLabel($approval, $n) }}</span>
            @endif
            @if(! empty($step['min_amount']))
                <span class="font-normal opacity-70">(over K{{ number_format($step['min_amount']) }})</span>
            @endif
        </li>
    @endforeach
</ol>
