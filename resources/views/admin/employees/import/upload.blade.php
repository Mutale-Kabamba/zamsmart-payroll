@extends('layouts.app')
@section('title', 'Import employees — ZamSmart Payroll')

@section('content')
<div class="mb-6 text-center sm:text-left">
    <a href="{{ route('employees.index') }}" class="text-xs font-semibold text-slate-500 hover:text-navy">← Employees</a>
    <h1 class="text-2xl font-bold text-slate-900">Import employees</h1>
    <p class="text-sm text-slate-500">Add many staff at once from Excel or CSV. Nothing is saved until you review the rows and confirm.</p>
</div>

{{-- Steps --}}
<ol class="mb-6 grid gap-3 sm:grid-cols-3 text-sm">
    @foreach(['Upload your file', 'Check columns & rows', 'Import'] as $i => $step)
        <li class="flex items-center gap-3 rounded-xl border px-4 py-3 {{ $i === 0 ? 'border-accent bg-accent/5' : 'border-slate-200 bg-white text-slate-500' }}">
            <span class="w-7 h-7 shrink-0 rounded-full flex items-center justify-center text-xs font-bold {{ $i === 0 ? 'bg-navy text-white' : 'bg-slate-100 text-slate-500' }}">{{ $i + 1 }}</span>
            <span class="font-semibold">{{ $step }}</span>
        </li>
    @endforeach
</ol>

<div class="grid gap-6 lg:grid-cols-3">
    <div class="lg:col-span-2 bg-white rounded-xl border border-slate-200 p-6">
        <form method="POST" action="{{ route('employees.import.store') }}" enctype="multipart/form-data"
              x-data="{ name: '', over: false }" class="space-y-4">
            @csrf
            <label @dragover.prevent="over = true" @dragleave.prevent="over = false" @drop.prevent="over = false; $refs.file.files = $event.dataTransfer.files; name = $event.dataTransfer.files[0]?.name || ''"
                   :class="over ? 'border-accent bg-accent/5' : 'border-slate-300 bg-slate-50'"
                   class="flex flex-col items-center justify-center gap-2 rounded-xl border-2 border-dashed px-6 py-12 text-center cursor-pointer transition">
                <svg class="w-10 h-10 text-accent" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5m-13.5-9L12 3m0 0l4.5 4.5M12 3v13.5"/></svg>
                <span class="font-semibold text-slate-800" x-text="name || 'Drop your Excel or CSV file here'"></span>
                <span class="text-xs text-slate-500" x-show="!name">or click to choose • .xlsx or .csv • up to {{ \App\Services\EmployeeImportService::MAX_ROWS }} employees</span>
                <input x-ref="file" type="file" name="file" accept=".xlsx,.csv" required class="sr-only" @change="name = $event.target.files[0]?.name || ''">
            </label>
            @error('file')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
            <div class="flex justify-center sm:justify-end">
                <button class="px-5 py-2.5 rounded-lg bg-navy hover:bg-navy-800 text-white text-sm font-semibold">Upload &amp; check →</button>
            </div>
        </form>
    </div>

    <div class="space-y-4">
        <div class="bg-white rounded-xl border border-slate-200 p-5">
            <h2 class="font-bold text-slate-900">Start from our template</h2>
            <p class="text-xs text-slate-500 mt-1 mb-3">Already have a spreadsheet? Upload it as it is — we match common column names like "Surname", "NRC No" or "Basic Pay" automatically.</p>
            <div class="flex flex-wrap items-center gap-3">
                <a href="{{ route('employees.import.template') }}" class="inline-flex px-4 py-2 rounded-lg bg-teal-50 border border-teal-200 text-teal-800 text-sm font-semibold hover:bg-teal-100">↓ Download Excel template</a>
                <a href="{{ route('settings.onboarding.index') }}" class="text-xs font-semibold text-accent hover:underline">Customize template fields →</a>
            </div>
        </div>
        <div class="rounded-xl border border-slate-200 bg-slate-50 p-5 text-xs text-slate-600">
            <div class="font-bold text-navy text-sm mb-2">Columns we understand</div>
            <div class="flex flex-wrap gap-1.5">
                @foreach($fields as $field)
                    <span class="px-2 py-0.5 rounded-full {{ ! empty($field['required']) ? 'bg-navy text-white' : 'bg-white border border-slate-200' }}">{{ $field['label'] }}</span>
                @endforeach
            </div>
            <p class="mt-3">Dark = required. Staff numbers are generated if you leave them out. NRC, TPIN and account numbers are kept exactly as typed.</p>
        </div>
    </div>
</div>
@endsection
