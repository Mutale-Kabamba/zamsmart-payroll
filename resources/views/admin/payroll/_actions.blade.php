@php
    $periodLabel = rescue(fn () => \Carbon\Carbon::createFromFormat('Y-m', $run->period)->format('F Y'), $run->period, false);
    if ($run->isOffCycle()) {
        $periodLabel .= ' '.($run->label ?: $run->typeLabel());
    }
    $staffCount = $run->items->count();
    $netLabel = 'K '.number_format((float) $run->total_net, 2);
    $withEmail = $run->items->filter(fn ($i) => filled($i->employee?->email))->count();
    $withPhone = $run->items->filter(fn ($i) => filled($i->employee?->whatsapp_phone))->count();
    $skipNote = fn (int $have, string $what) => $have < $staffCount ? "\n\n".($staffCount - $have).' of '.$staffCount.' have no '.$what.' on file and will be skipped.' : '';
    // Pre-flight summary shown in the Approve & lock dialog: totals, change vs last locked month, alerts left.
    $preflight = ["{$staffCount} ".Str::plural('payslip', $staffCount)." · net pay {$netLabel}."];
    if (isset($insights) && ($insights['previous'] ?? null)) {
        $pct = $insights['net']['pct'] ?? null;
        $bits = [];
        if ($pct !== null) { $bits[] = 'net pay '.($pct >= 0 ? '+' : '−').number_format(abs($pct), 1).'%'; }
        if ($n = count($insights['joiners'] ?? [])) { $bits[] = "{$n} new"; }
        if ($n = count($insights['leavers'] ?? [])) { $bits[] = "{$n} no longer paid"; }
        if ($bits) { $preflight[] = 'Compared with '.$insights['previous']->period.': '.implode(' · ', $bits).'.'; }
    }
    if (isset($insights) && ($insights['warnings'] ?? 0) > 0) {
        $preflight[] = "⚠ {$insights['warnings']} ".Str::plural('alert', $insights['warnings']).' not yet reviewed.';
    }
    $lockMessage = implode("\n", $preflight)."\n\nOnce locked, the figures can't be edited. To change anything later you'll need to reopen the run for correction.";
@endphp
<div class="flex flex-wrap items-center gap-2 lg:justify-end">
    {{-- Reports --}}
    <div class="inline-flex rounded-lg shadow-sm" role="group" aria-label="Wage bill">
        <a href="{{ route('payroll.wage-bill', $run) }}"
           class="inline-flex items-center rounded-l-lg border border-slate-300 bg-white px-3 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent">
            Preview Wage Bill
        </a>
        <a href="{{ route('payroll.wage-bill.pdf', $run) }}" title="Download wage bill as PDF"
           class="-ml-px inline-flex items-center border border-slate-300 bg-white px-2.5 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent">
            ↓ PDF
        </a>
        <a href="{{ route('payroll.wage-bill.export', [$run, 'format' => 'xlsx']) }}" title="Download wage bill as Excel"
           class="-ml-px inline-flex items-center rounded-r-lg border border-slate-300 bg-white px-2.5 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-accent">
            ↓ Excel
        </a>
    </div>

    {{-- Send payslips --}}
    <div class="relative inline-block" x-data="{ open: false }" @keydown.escape="open = false" @click.outside="open = false">
        <x-ui.button type="button" variant="secondary" @click="open = !open" ::aria-expanded="open" aria-haspopup="true">
            Send All
            <svg class="h-4 w-4 text-slate-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
        </x-ui.button>
        <div x-show="open" x-cloak x-transition.opacity.duration.100ms role="menu"
             class="absolute right-0 z-40 mt-1.5 w-64 rounded-xl border border-slate-200 bg-white py-1.5 text-left text-xs shadow-lg shadow-slate-900/10">
            <p class="px-3.5 pb-1.5 pt-1 text-[11px] font-semibold uppercase tracking-wide text-slate-400">Send payslips to staff</p>
            @foreach([
                ['email', 'Email all', "{$withEmail} with an email address", "Email {$withEmail} ".Str::plural('payslip', $withEmail)." for {$periodLabel}?".$skipNote($withEmail, 'email address'), 'Send emails'],
                ['whatsapp', 'WhatsApp all', "{$withPhone} with a WhatsApp number", "Send {$withPhone} ".Str::plural('payslip', $withPhone)." for {$periodLabel} by WhatsApp?".$skipNote($withPhone, 'WhatsApp number'), 'Send on WhatsApp'],
                ['both', 'Both (Email & WhatsApp)', 'Every channel each person has', "Send {$periodLabel} payslips by email ({$withEmail}) and WhatsApp ({$withPhone})?\n\nStaff with both will get two messages.", 'Send both'],
            ] as [$channel, $label, $hint, $confirm, $button])
                <form method="POST" action="{{ route('payroll.send-all', $run) }}" data-confirm="{{ $confirm }}" data-confirm-title="Send payslips" data-confirm-button="{{ $button }}">
                    @csrf
                    <input type="hidden" name="channel" value="{{ $channel }}">
                    <button type="submit" role="menuitem" @click="open = false" class="w-full rounded-none border-0 bg-transparent px-3.5 py-2 text-left hover:bg-slate-50 focus-visible:bg-slate-50 focus-visible:outline-none {{ $channel === 'both' ? 'border-t border-slate-100 mt-1 pt-2.5' : '' }}">
                        <span class="block font-semibold {{ $channel === 'both' ? 'text-navy-900' : 'text-slate-700' }}">{{ $label }}</span>
                        <span class="block text-[11px] text-slate-400">{{ $hint }}</span>
                    </button>
                </form>
            @endforeach
        </div>
    </div>

    @if(! $run->isLocked())
        @can('prepare-payroll')
            <x-ui.button type="submit" form="delete-draft-{{ $run->id }}" variant="danger-ghost"
                         confirm="Delete the {{ $periodLabel }} draft and all {{ $staffCount }} of its payslips? This can't be undone."
                         confirm-title="Delete draft payroll" confirm-button="Delete draft">
                Delete draft
            </x-ui.button>
            <form id="delete-draft-{{ $run->id }}" method="POST" action="{{ route('payroll.destroy', $run) }}" class="hidden">@csrf @method('DELETE')</form>
        @endcan

        @if($approval)
            {{-- In the approval chain --}}
            @can('prepare-payroll')
                <form method="POST" action="{{ route('payroll.withdraw', $run) }}"
                      data-confirm="Take this payroll back to make changes? Its approvals will start again when you resubmit it."
                      data-confirm-title="Withdraw from approval" data-confirm-button="Withdraw">
                    @csrf
                    <x-ui.button variant="secondary" size="sm">Withdraw</x-ui.button>
                </form>
            @endcan
            @if($approvalCanAct)
                <x-ui.button type="button" variant="secondary" class="!border-rose-200 !text-rose-700 hover:!bg-rose-50" x-data @click="$dispatch('open-modal', 'send-back-{{ $run->id }}')">
                    Send back
                </x-ui.button>
                @php $isFinalStep = $approval->current_step >= $approval->stepCount(); @endphp
                <form method="POST" action="{{ route('payroll.approve', $run) }}"
                      @if($isFinalStep) data-confirm="{{ $lockMessage }}" data-confirm-title="Approve & lock {{ $periodLabel }} payroll?" data-confirm-button="Approve & lock" @endif>
                    @csrf
                    <x-ui.button loading-text="Approving…">
                        {{ $isFinalStep ? 'Approve & Lock Payroll' : 'Approve (step '.$approval->current_step.' of '.$approval->stepCount().')' }}
                    </x-ui.button>
                </form>
            @else
                <x-ui.badge tone="amber" size="md" dot>
                    Waiting for {{ app(\App\Services\ApprovalService::class)->approverLabel($approval, $approval->current_step) }} · step {{ $approval->current_step }} of {{ $approval->stepCount() }}
                </x-ui.badge>
            @endif
        @elseif($approvalPreview && $approvalPreview['candidate'])
            {{-- Not submitted yet; this person can approve the first step --}}
            @if($approvalBlock)
                <form method="POST" action="{{ route('payroll.submit', $run) }}">
                    @csrf
                    <x-ui.button variant="outline" loading-text="Submitting…">Submit for approval</x-ui.button>
                </form>
            @endif
            @php $locksNow = count($approvalPreview['steps']) <= 1; @endphp
            <form method="POST" action="{{ route('payroll.approve', $run) }}"
                  @if($locksNow && ! $approvalBlock) data-confirm="{{ $lockMessage }}" data-confirm-title="Approve & lock {{ $periodLabel }} payroll?" data-confirm-button="Approve & lock" @endif>
                @csrf
                <x-ui.button :disabled="(bool) $approvalBlock" title="{{ $approvalBlock }}" loading-text="Approving…">
                    {{ $locksNow ? 'Approve & Lock Payroll' : 'Approve & send on' }}
                </x-ui.button>
            </form>
        @else
            {{-- Not submitted yet; someone else approves --}}
            @php $previewSteps = $approvalPreview['steps'] ?? []; @endphp
            <x-ui.badge tone="amber" size="md">
                @if(count($previewSteps) === 1 && ($previewSteps[0]['approver'] ?? '') === 'admin')
                    An admin approves &amp; locks this payroll
                @else
                    Approval: {{ collect($previewSteps)->pluck('label')->join(' → ') }}
                @endif
            </x-ui.badge>
            @can('prepare-payroll')
                <form method="POST" action="{{ route('payroll.submit', $run) }}">
                    @csrf
                    <x-ui.button loading-text="Submitting…">Submit for approval</x-ui.button>
                </form>
            @endcan
        @endif
    @elseif($run->status === 'approved')
        @can('approve-payroll')
            <x-ui.button type="button" variant="warning" x-data @click="$dispatch('open-reopen')">
                Reopen for correction
            </x-ui.button>
            <form method="POST" action="{{ route('payroll.mark-paid', $run) }}"
                  data-confirm="Confirm that the {{ $netLabel }} net pay for {{ $periodLabel }} has been paid out to staff.&#10;&#10;A paid run is final: it can't be reopened. Any later correction goes in an off-cycle run."
                  data-confirm-title="Mark {{ $periodLabel }} as paid?" data-confirm-button="Yes, mark as paid">
                @csrf
                <x-ui.button variant="success" loading-text="Saving…">Mark as Paid</x-ui.button>
            </form>
        @endcan
    @endif
</div>

@if(! $run->isLocked() && $approval && $approvalCanAct)
    <x-ui.modal name="send-back-{{ $run->id }}" :open="$errors->has('note')" title="Send payroll back" subtitle="The preparer sees your note and can fix the run before resubmitting.">
        <form method="POST" action="{{ route('approvals.decide', $approval) }}" class="space-y-4">
            @csrf
            <input type="hidden" name="decision" value="reject">
            <x-ui.textarea name="note" label="What needs to change?" rows="4" required maxlength="500"
                           placeholder="e.g. Overtime for the Ndola branch is missing. Please pull attendance again." />
            <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                <x-ui.button type="button" variant="secondary" data-modal-close>Cancel</x-ui.button>
                <x-ui.button variant="danger" loading-text="Sending back…">Send back</x-ui.button>
            </div>
        </form>
    </x-ui.modal>
@endif
