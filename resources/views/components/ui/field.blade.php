{{--
    Label + control + hint + inline error. Wraps any control placed in the slot.

    <x-ui.field label="Pay date" name="pay_date" hint="Leave blank to use the last working day.">
        <input type="date" name="pay_date" ...>
    </x-ui.field>
--}}
@props(['label' => null, 'name' => null, 'for' => null, 'hint' => null, 'required' => false, 'optional' => false])
@php
    $errorKey = $name ? trim(str_replace(['[]', '[', ']'], ['', '.', ''], $name), '.') : null;
    $for = $for ?? ($name ? 'f-'.\Illuminate\Support\Str::slug(str_replace(['[', ']'], '-', $name)) : null);
@endphp
<div {{ $attributes }}>
    @if($label)
        <label @if($for) for="{{ $for }}" @endif class="mb-1 block text-xs font-semibold text-slate-700">
            {{ $label }}
            @if($required)<span class="text-rose-600" aria-hidden="true">*</span>@endif
            @if($optional)<span class="font-normal text-slate-400">(optional)</span>@endif
        </label>
    @endif
    {{ $slot }}
    @if($errorKey && $errors->has($errorKey))
        <p id="{{ $for }}-error" data-field-error="{{ $errorKey }}" class="mt-1 text-xs font-medium text-rose-600">{{ $errors->first($errorKey) }}</p>
    @elseif($hint)
        <p @if($for) id="{{ $for }}-hint" @endif class="mt-1 text-xs text-slate-500">{{ $hint }}</p>
    @endif
</div>
