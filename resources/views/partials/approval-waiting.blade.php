{{-- Who an item is waiting for, for someone who can't act on it now. Needs $chain (ApprovalRequest|null). --}}
@php
    $svc = app(\App\Services\ApprovalService::class);
    $me = auth()->user();
@endphp
@if($chain)
    <span class="text-amber-700" title="{{ collect($chain->steps)->pluck('label')->join(' → ') }}">
        @if($svc->isCandidate($me, $chain))
            {{ $svc->whyCannotAct($me, $chain) }}
        @elseif($chain->stepCount() === 1 && ($chain->currentStep()['approver'] ?? '') === 'admin')
            An admin approves this
        @else
            Waiting for {{ $svc->approverLabel($chain, $chain->current_step) }}@if($chain->stepCount() > 1) · step {{ $chain->current_step }} of {{ $chain->stepCount() }}@endif
        @endif
    </span>
@endif
