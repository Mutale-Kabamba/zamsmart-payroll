{{-- One CMS field. Expects: $field (from config/cms.php), $form (form id). --}}
@php
    $name = 'cms['.\App\Support\CmsForm::name($field['key']).']';
    $errorKey = 'cms.'.\App\Support\CmsForm::name($field['key']);
    $value = old($errorKey, cms($field['key']));
    $default = (string) ($field['default'] ?? '');
    $isCustom = \App\Support\Cms::saved($field['key']) !== null;
    $inputId = 'f-'.\Illuminate\Support\Str::slug($field['key']);
@endphp
<div>
    @if($field['type'] === 'toggle')
        <label class="flex items-start gap-3 cursor-pointer">
            <input type="hidden" name="{{ $name }}" value="0">
            <input type="checkbox" name="{{ $name }}" value="1" @checked($value === '1') class="mt-1 h-4 w-4 rounded border-slate-300 text-accent focus:ring-accent">
            <span class="text-sm font-semibold text-navy-900">{{ $field['label'] }}</span>
        </label>
    @else
        <div class="mb-1.5 flex items-center justify-between gap-3">
            <label for="{{ $inputId }}" class="text-sm font-semibold text-navy-900">{{ $field['label'] }}</label>
            @if($isCustom && $default !== '')
                <span class="text-[11px] font-semibold uppercase tracking-wider text-accent" title="Original: {{ $default }}">Edited</span>
            @endif
        </div>
        @switch($field['type'])
            @case('textarea')
                <textarea id="{{ $inputId }}" name="{{ $name }}" rows="3" class="field text-sm leading-relaxed" placeholder="{{ $default }}">{{ $value }}</textarea>
                @break
            @case('richtext')
                @include('platform.partials.rich-editor', ['name' => $name, 'value' => $value, 'form' => $form, 'id' => $inputId, 'minHeight' => '12rem'])
                @break
            @default
                <input id="{{ $inputId }}" name="{{ $name }}" value="{{ $value }}" placeholder="{{ $default }}"
                       type="{{ in_array($field['type'], ['email', 'url'], true) ? $field['type'] : 'text' }}" class="field text-sm">
        @endswitch
    @endif
    @if(! empty($field['help']))<p class="mt-1 text-xs text-slate-500">{{ $field['help'] }}</p>@endif
    @error($errorKey)<p class="mt-1 text-sm text-rose-600">{{ $message }}</p>@enderror
</div>
