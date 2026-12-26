{{-- Verification document uploads. $required (bool, default true). Field names: documents[...] --}}
@php $required = $required ?? true; @endphp
<div class="grid sm:grid-cols-2 gap-5">
    @foreach([
        'pacra_certificate' => 'PACRA certificate',
        'tpin_certificate' => 'ZRA TPIN certificate',
        'napsa_certificate' => 'NAPSA employer certificate',
        'nhima_certificate' => 'NHIMA employer certificate',
    ] as $key => $name)
        <div>
            <label for="doc_{{ $key }}" class="block text-sm font-semibold text-navy-900 mb-1.5">{{ $name }}{{ $required ? ' *' : '' }}</label>
            <input id="doc_{{ $key }}" type="file" name="documents[{{ $key }}]" accept=".pdf,.jpg,.jpeg,.png" @if($required) required @endif
                class="w-full border border-dashed border-slate-300 bg-slate-50 px-3 py-3 text-sm text-slate-600 file:mr-3 file:border-0 file:bg-accent file:px-3 file:py-1.5 file:text-sm file:font-semibold file:text-white hover:border-accent">
            @if($errors->first("documents.$key"))<p class="mt-1 text-sm text-rose-600">{{ $errors->first("documents.$key") }}</p>@endif
        </div>
    @endforeach
</div>
<p class="mt-2 text-xs text-slate-500">PDF, JPG or PNG, up to 5 MB each. Documents are stored privately and only used to verify your company.</p>
