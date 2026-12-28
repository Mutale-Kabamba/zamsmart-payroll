{{--
    Accessible modal built on the native <dialog> (focus trap, Esc to close, page behind is inert).

    <x-ui.button type="button" x-data @click="$dispatch('open-modal', 'send-back')">Send back</x-ui.button>
    <x-ui.modal name="send-back" title="Send payroll back">...</x-ui.modal>

    Close from inside with $dispatch('close-modal', 'send-back') or any [data-modal-close] button.
    Pass :open="true" to show it straight away (e.g. after a validation error).
--}}
@props(['name', 'title', 'subtitle' => null, 'maxWidth' => 'md', 'open' => false])
@php
    $width = ['sm' => 'sm:max-w-sm', 'md' => 'sm:max-w-md', 'lg' => 'sm:max-w-lg', 'xl' => 'sm:max-w-xl', '2xl' => 'sm:max-w-2xl'][$maxWidth] ?? 'sm:max-w-md';
    $titleId = 'modal-'.\Illuminate\Support\Str::slug($name).'-title';
@endphp
<dialog x-data
        x-init="@if($open) $nextTick(() => $el.showModal()) @endif"
        @open-modal.window="if ($event.detail === @js($name)) $el.showModal()"
        @close-modal.window="if ($event.detail === @js($name)) $el.close()"
        @click="if ($event.target === $el) $el.close()"
        @click.capture="if ($event.target.closest('[data-modal-close]')) $el.close()"
        aria-labelledby="{{ $titleId }}"
        {{ $attributes->class("zs-dialog w-[calc(100%-2rem)] {$width} rounded-2xl border border-slate-200 bg-white p-0 text-left text-slate-900 shadow-2xl") }}>
    <div class="p-5 sm:p-6">
        <div class="flex items-start justify-between gap-4">
            <div>
                <h2 id="{{ $titleId }}" class="text-lg font-bold text-slate-900">{{ $title }}</h2>
                @if($subtitle)<p class="mt-1 text-sm text-slate-500">{{ $subtitle }}</p>@endif
            </div>
            <button type="button" data-modal-close class="-mr-1 -mt-1 rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-700" aria-label="Close">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg>
            </button>
        </div>
        <div class="mt-4">{{ $slot }}</div>
    </div>
</dialog>
