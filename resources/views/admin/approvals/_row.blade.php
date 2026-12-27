{{-- One approval request: what it is, its steps, and approve / reject when $canAct. --}}
<div class="bg-white rounded-xl border border-slate-200 p-4 flex flex-col gap-2">
    <div class="flex flex-wrap items-start gap-2">
        <div class="flex-1 min-w-0">
            <div class="text-[11px] font-semibold uppercase tracking-wide text-teal-700">{{ config("approvals.types.{$r->type}.label") }}</div>
            @if(auth()->user()->isEmployerStaff())
                <a href="{{ $approvals->url($r) }}" class="font-semibold text-slate-900 hover:underline">{{ $approvals->summary($r) }}</a>
            @else
                <div class="font-semibold text-slate-900">{{ $approvals->summary($r) }}</div>
            @endif
            <div class="text-xs text-slate-500">Asked by {{ $r->requester?->name ?? 'someone' }} · {{ $r->created_at->format('j M Y H:i') }}</div>
        </div>
        @if($canAct)
            <div class="flex flex-wrap items-center gap-2" x-data="{ mode: null }">
                <form method="POST" action="{{ route('approvals.decide', $r) }}" x-show="! mode">
                    @csrf <input type="hidden" name="decision" value="approve">
                    <button class="px-3 py-1.5 rounded-lg bg-teal-600 hover:bg-teal-700 text-white text-xs font-semibold">
                        {{ $r->current_step >= $r->stepCount() ? 'Approve' : 'Approve & send on' }}
                    </button>
                </form>
                <button type="button" x-show="! mode && {{ $r->current_step > 1 ? 'true' : 'false' }}" @click="mode = 'send_back'" class="px-3 py-1.5 rounded-lg border border-amber-200 text-amber-800 hover:bg-amber-50 text-xs font-semibold">Send back</button>
                <button type="button" x-show="! mode" @click="mode = 'reject'" class="px-3 py-1.5 rounded-lg border border-rose-200 text-rose-700 hover:bg-rose-50 text-xs font-semibold">Reject</button>

                <form method="POST" action="{{ route('approvals.decide', $r) }}" x-show="mode === 'send_back'" x-cloak class="flex flex-wrap items-center gap-2">
                    @csrf <input type="hidden" name="decision" value="send_back">
                    <input type="text" name="note" maxlength="500" placeholder="What needs fixing?" required
                           class="rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs w-48">
                    <button class="px-3 py-1.5 rounded-lg bg-amber-600 hover:bg-amber-700 text-white text-xs font-semibold">Send back</button>
                    <button type="button" @click="mode = null" class="text-xs text-slate-500 hover:underline">Cancel</button>
                </form>

                <form method="POST" action="{{ route('approvals.decide', $r) }}" x-show="mode === 'reject'" x-cloak class="flex flex-wrap items-center gap-2">
                    @csrf <input type="hidden" name="decision" value="reject">
                    <input type="text" name="note" maxlength="500" placeholder="Why? (they'll see this)" {{ in_array($r->type, ['loan', 'bank_change', 'payroll_run'], true) ? 'required' : '' }}
                           class="rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs w-48">
                    <button class="px-3 py-1.5 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold">Reject</button>
                    <button type="button" @click="mode = null" class="text-xs text-slate-500 hover:underline">Cancel</button>
                </form>
            </div>
        @endif
    </div>
    @include('partials.approval-tracker', ['approval' => $r])
</div>
