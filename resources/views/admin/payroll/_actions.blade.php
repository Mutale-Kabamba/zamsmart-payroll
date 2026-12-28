<div class="flex flex-wrap items-center justify-center lg:justify-end gap-2">
    <a href="{{ route('payroll.wage-bill', $run) }}"
       class="px-3.5 py-2 rounded-lg border border-navy-900/20 bg-sky-50 hover:bg-sky-100 text-navy-900 text-sm font-semibold">
        Preview Wage Bill
    </a>
    <a href="{{ route('payroll.wage-bill.pdf', $run) }}"
       class="px-3 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold">
        ↓ PDF
    </a>
    <a href="{{ route('payroll.wage-bill.export', [$run, 'format' => 'xlsx']) }}"
       class="px-3 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold">
        ↓ Excel
    </a>

    @if(! $run->isLocked())
        @if($approval)
            {{-- In the approval chain --}}
            @if($approvalCanAct)
                <form method="POST" action="{{ route('payroll.approve', $run) }}">
                    @csrf
                    <button type="submit" class="px-4 py-2 rounded-lg bg-teal-600 hover:bg-teal-700 text-white text-sm font-semibold">
                        {{ $approval->current_step >= $approval->stepCount() ? 'Approve & Lock Payroll' : 'Approve (step '.$approval->current_step.' of '.$approval->stepCount().')' }}
                    </button>
                </form>
                <form method="POST" action="{{ route('approvals.decide', $approval) }}" x-data
                      @submit="const n = prompt('Why are you sending this payroll back? The preparer will see this note.'); if (n === null || ! n.trim()) { $event.preventDefault(); return; } $el.querySelector('[name=note]').value = n">
                    @csrf
                    <input type="hidden" name="decision" value="reject"><input type="hidden" name="note">
                    <button type="submit" class="px-3 py-2 rounded-lg border border-rose-200 bg-white hover:bg-rose-50 text-rose-700 text-sm font-semibold">Send back</button>
                </form>
            @else
                <span class="px-3 py-2 rounded-lg bg-amber-50 border border-amber-200 text-amber-800 text-xs font-semibold">
                    Waiting for {{ app(\App\Services\ApprovalService::class)->approverLabel($approval, $approval->current_step) }} · step {{ $approval->current_step }} of {{ $approval->stepCount() }}
                </span>
            @endif
            @can('prepare-payroll')
                <form method="POST" action="{{ route('payroll.withdraw', $run) }}" onsubmit="return confirm('Take this payroll back to make changes? Its approvals will start again when you resubmit it.')">
                    @csrf
                    <button type="submit" class="px-3 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold">Withdraw</button>
                </form>
            @endcan
        @elseif($approvalPreview && $approvalPreview['candidate'])
            {{-- Not submitted yet; this person can approve the first step --}}
            <form method="POST" action="{{ route('payroll.approve', $run) }}">
                @csrf
                <button type="submit" @disabled($approvalBlock) title="{{ $approvalBlock }}"
                        class="px-4 py-2 rounded-lg bg-teal-600 hover:bg-teal-700 text-white text-sm font-semibold disabled:opacity-50 disabled:cursor-not-allowed">
                    {{ count($approvalPreview['steps']) > 1 ? 'Approve & send on' : 'Approve & Lock Payroll' }}
                </button>
            </form>
            @if($approvalBlock)
                <form method="POST" action="{{ route('payroll.submit', $run) }}">
                    @csrf
                    <button type="submit" class="px-3 py-2 rounded-lg border border-teal-600 text-teal-700 bg-white hover:bg-teal-50 text-sm font-semibold">Submit for approval</button>
                </form>
            @endif
        @else
            {{-- Not submitted yet; someone else approves --}}
            @php $previewSteps = $approvalPreview['steps'] ?? []; @endphp
            <span class="px-3 py-2 rounded-lg bg-amber-50 border border-amber-200 text-amber-800 text-xs font-semibold">
                @if(count($previewSteps) === 1 && ($previewSteps[0]['approver'] ?? '') === 'admin')
                    An admin approves &amp; locks this payroll
                @else
                    Approval: {{ collect($previewSteps)->pluck('label')->join(' → ') }}
                @endif
            </span>
            @can('prepare-payroll')
                <form method="POST" action="{{ route('payroll.submit', $run) }}">
                    @csrf
                    <button type="submit" class="px-4 py-2 rounded-lg bg-teal-600 hover:bg-teal-700 text-white text-sm font-semibold">Submit for approval</button>
                </form>
            @endcan
        @endif
    @elseif($run->status === 'approved')
        @can('approve-payroll')
            <form method="POST" action="{{ route('payroll.mark-paid', $run) }}">
                @csrf
                <button type="submit" class="px-4 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold">
                    Mark as Paid
                </button>
            </form>
            <button type="button" x-data @click="$dispatch('open-reopen')" class="px-4 py-2 rounded-lg border border-amber-300 bg-amber-50 hover:bg-amber-100 text-amber-800 text-sm font-semibold">
                Reopen for correction
            </button>
        @endcan
    @endif
    @if(! $run->isLocked())
        @can('prepare-payroll')
            <form method="POST" action="{{ route('payroll.destroy', $run) }}" onsubmit="return confirm('Delete this draft run and all its payslips?')">
                @csrf @method('DELETE')
                <button type="submit" class="px-3 py-2 rounded-lg text-red-600 hover:bg-red-50 text-sm font-semibold">Delete draft</button>
            </form>
        @endcan
    @endif

    <div class="relative inline-block" x-data="{ open: false }" @keydown.escape.window="open = false">
        <button type="button" @click="open = !open"
                class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-sm font-medium">
            <span>Send All</span>
            <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
            </svg>
        </button>
        <div x-show="open" x-cloak @click.outside="open = false" role="menu"
             class="absolute right-0 mt-1.5 w-52 rounded-xl border border-slate-200 bg-white py-1.5 z-40 text-left text-xs">
            <form method="POST" action="{{ route('payroll.send-all', $run) }}">
                @csrf
                <input type="hidden" name="channel" value="email">
                <button type="submit" role="menuitem" class="w-full text-left px-3.5 py-2 font-medium text-slate-700 hover:bg-slate-50 rounded-none bg-transparent border-0">
                    Email all
                </button>
            </form>
            <form method="POST" action="{{ route('payroll.send-all', $run) }}">
                @csrf
                <input type="hidden" name="channel" value="whatsapp">
                <button type="submit" role="menuitem" class="w-full text-left px-3.5 py-2 font-medium text-slate-700 hover:bg-slate-50 rounded-none bg-transparent border-0">
                    WhatsApp all
                </button>
            </form>
            <div class="my-1 border-t border-slate-100"></div>
            <form method="POST" action="{{ route('payroll.send-all', $run) }}">
                @csrf
                <input type="hidden" name="channel" value="both">
                <button type="submit" role="menuitem" class="w-full text-left px-3.5 py-2 font-semibold text-slate-900 hover:bg-slate-50 rounded-none bg-transparent border-0">
                    Both (Email &amp; WhatsApp)
                </button>
            </form>
        </div>
    </div>
</div>
