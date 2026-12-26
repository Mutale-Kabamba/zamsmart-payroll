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

    @cannot('approve-payroll')
        @if(!$run->isLocked())
            <span class="px-3 py-2 rounded-lg bg-amber-50 border border-amber-200 text-amber-800 text-xs font-semibold">An admin approves &amp; locks this payroll</span>
        @endif
    @endcannot
    @can('approve-payroll')
        @if(!$run->isLocked())
            <form method="POST" action="{{ route('payroll.approve', $run) }}">
                @csrf
                <button type="submit" @disabled($approvalBlock) title="{{ $approvalBlock }}"
                        class="px-4 py-2 rounded-lg bg-teal-600 hover:bg-teal-700 text-white text-sm font-semibold disabled:opacity-50 disabled:cursor-not-allowed">
                    Approve &amp; Lock Payroll
                </button>
            </form>
        @elseif($run->status === 'approved')
            <form method="POST" action="{{ route('payroll.mark-paid', $run) }}">
                @csrf
                <button type="submit" class="px-4 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold">
                    Mark as Paid
                </button>
            </form>
            <button type="button" x-data @click="$dispatch('open-reopen')" class="px-4 py-2 rounded-lg border border-amber-300 bg-amber-50 hover:bg-amber-100 text-amber-800 text-sm font-semibold">
                Reopen for correction
            </button>
        @endif
    @endcan
    @if(! $run->isLocked())
        @can('prepare-payroll')
            <form method="POST" action="{{ route('payroll.destroy', $run) }}" onsubmit="return confirm('Delete this draft run and all its payslips?')">
                @csrf @method('DELETE')
                <button type="submit" class="px-3 py-2 rounded-lg text-red-600 hover:bg-red-50 text-sm font-semibold">Delete draft</button>
            </form>
        @endcan
    @endif

    <form method="POST" action="{{ route('payroll.email-all', $run) }}">
        @csrf
        <button type="submit" class="px-4 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-sm font-medium">
            Email All Payslips
        </button>
    </form>
</div>
