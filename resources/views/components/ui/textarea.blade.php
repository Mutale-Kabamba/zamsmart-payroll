{{-- <x-ui.textarea name="note" label="Reason" rows="3" required /> --}}
@props(['name', 'label' => null, 'value' => null, 'hint' => null, 'required' => false, 'optional' => false, 'id' => null, 'rows' => 3])
@php
    $errorKey = trim(str_replace(['[]', '[', ']'], ['', '.', ''], $name), '.');
    $id = $id ?? 'f-'.\Illuminate\Support\Str::slug(str_replace(['[', ']'], '-', $name));
    $invalid = $errors->has($errorKey);
@endphp
<x-ui.field :label="$label" :name="$name" :for="$id" :hint="$hint" :required="$required" :optional="$optional">
    <textarea id="{{ $id }}" name="{{ $name }}" rows="{{ $rows }}" @required($required)
              @if($invalid) aria-invalid="true" aria-describedby="{{ $id }}-error" @elseif($hint) aria-describedby="{{ $id }}-hint" @endif
              {{ $attributes->class('zs-control w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:border-accent focus:outline-none focus:ring-2 focus:ring-accent/30') }}>{{ old($errorKey, $value) }}</textarea>
</x-ui.field>
