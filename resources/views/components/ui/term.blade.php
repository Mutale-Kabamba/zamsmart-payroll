{{--
    Payroll jargon with a tap-to-open explanation (works on phones; no hover needed).

    <x-ui.term term="napsa" />                 → "NAPSA ?"
    <x-ui.term term="paye">YTD PAYE paid</x-ui.term>
--}}
@props(['term', 'align' => 'left'])
@php
    [$label, $explanation] = \App\Support\Glossary::get($term) ?? [$term, null];
@endphp
@if($explanation)
    <span x-data="{
            open: false,
            toggle() {
                this.open = ! this.open;
                if (! this.open) return;
                // Keep the tip on screen whichever column it sits in. Measured from the
                // wrapper, which is always laid out (the tip may not be painted yet).
                const tip = this.$refs.tip, w = this.$root.getBoundingClientRect(), pad = 8;
                const width = Math.min(256, window.innerWidth * 0.8);
                const left = tip.classList.contains('right-0') ? w.right - width : w.left;
                const right = left + width;
                const shift = right > window.innerWidth - pad ? window.innerWidth - pad - right : (left < pad ? pad - left : 0);
                tip.style.transform = shift ? 'translateX(' + Math.round(shift) + 'px)' : '';
            }
        }" @keydown.escape="open = false" @click.outside="open = false" {{ $attributes->class('relative inline-flex items-center gap-1 align-baseline') }}>
        <span>{{ $slot->isEmpty() ? $label : $slot }}</span>
        <button type="button" @click.prevent.stop="toggle()" :aria-expanded="open.toString()" aria-label="What is {{ $label }}?"
                class="zs-term-btn inline-flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-slate-200 text-[10px] font-bold normal-case leading-none text-slate-600 hover:bg-accent hover:text-white focus-visible:outline focus-visible:outline-2 focus-visible:outline-accent">?</button>
        <span x-ref="tip" x-show="open" x-cloak role="tooltip"
              class="absolute top-full z-50 mt-1.5 w-64 max-w-[80vw] rounded-lg bg-navy-900 px-3 py-2 text-left text-xs font-normal normal-case leading-relaxed tracking-normal text-white shadow-lg {{ $align === 'right' ? 'right-0' : 'left-0' }}">
            <strong class="font-semibold">{{ $label }}.</strong> {{ $explanation }}
        </span>
    </span>
@else
    <span {{ $attributes }}>{{ $slot->isEmpty() ? $label : $slot }}</span>
@endif
