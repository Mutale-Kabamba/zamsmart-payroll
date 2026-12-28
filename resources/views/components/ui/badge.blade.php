{{--
    Status pill. Pass a tone, or a status and the tone + label are worked out.

    <x-ui.badge tone="amber">2 open</x-ui.badge>
    <x-ui.badge :status="$run->status" />
--}}
@props(['tone' => null, 'status' => null, 'dot' => false, 'size' => 'sm'])
@php
    $statusTones = [
        'paid' => 'emerald', 'active' => 'emerald', 'completed' => 'emerald', 'complete' => 'emerald', 'verified' => 'emerald',
        'signed' => 'emerald', 'sent' => 'emerald', 'delivered' => 'emerald', 'success' => 'emerald',
        'approved' => 'teal', 'locked' => 'navy', 'submitted' => 'sky', 'processing' => 'sky', 'queued' => 'sky',
        'draft' => 'amber', 'pending' => 'amber', 'pending_approval' => 'amber', 'awaiting' => 'amber', 'in_review' => 'amber', 'trial' => 'amber',
        'rejected' => 'rose', 'failed' => 'rose', 'overdue' => 'rose', 'declined' => 'rose', 'suspended' => 'rose',
        'cancelled' => 'slate', 'canceled' => 'slate', 'void' => 'slate', 'voided' => 'slate', 'withdrawn' => 'slate', 'inactive' => 'slate', 'expired' => 'slate',
    ];
    $tone = $tone ?? ($status ? ($statusTones[strtolower((string) $status)] ?? 'slate') : 'slate');
    $tones = [
        'slate' => ['bg-slate-100 text-slate-700 ring-slate-200', 'bg-slate-400'],
        'emerald' => ['bg-emerald-50 text-emerald-700 ring-emerald-200', 'bg-emerald-500'],
        'teal' => ['bg-teal-50 text-teal-700 ring-teal-200', 'bg-teal-500'],
        'sky' => ['bg-sky-50 text-sky-800 ring-sky-200', 'bg-sky-500'],
        'navy' => ['bg-navy text-white ring-navy', 'bg-accent'],
        'amber' => ['bg-amber-50 text-amber-800 ring-amber-200', 'bg-amber-500'],
        'rose' => ['bg-rose-50 text-rose-700 ring-rose-200', 'bg-rose-500'],
    ];
    [$toneClass, $dotClass] = $tones[$tone] ?? $tones['slate'];
    $sizeClass = $size === 'md' ? 'px-2.5 py-1 text-xs' : 'px-2 py-0.5 text-[11px]';
@endphp
<span {{ $attributes->class("inline-flex items-center gap-1.5 whitespace-nowrap rounded-full font-semibold ring-1 ring-inset {$toneClass} {$sizeClass}") }}>
    @if($dot)<span class="h-1.5 w-1.5 rounded-full {{ $dotClass }}" aria-hidden="true"></span>@endif
    {{ $slot->isEmpty() && $status ? \Illuminate\Support\Str::headline((string) $status) : $slot }}
</span>
