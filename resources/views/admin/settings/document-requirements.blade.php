@extends('layouts.app')

@section('title', 'Document Requirements — ZamSmart Payroll')

@section('content')
<div class="mb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
    <div>
        <p class="text-[11px] font-bold uppercase tracking-widest text-accent">Settings</p>
        <h1 class="text-2xl font-bold text-slate-900">Employee Document Requirements</h1>
        <p class="text-sm text-slate-500">Documents marked <strong>Required</strong> are automatically prompted in-app when employees log in.</p>
    </div>
    <a href="{{ route('settings.onboarding.index') }}" class="px-3 py-1.5 rounded-lg border border-slate-300 text-xs font-semibold text-slate-700 hover:bg-slate-50">Data &amp; Templates →</a>
</div>

<div class="bg-white rounded-xl border border-slate-200 p-6">
    <form method="POST" action="{{ route('settings.document-requirements.store') }}" class="grid grid-cols-1 md:grid-cols-12 gap-3 p-4 rounded-xl bg-slate-50 border border-slate-200 mb-5 text-xs">
        @csrf
        <div class="md:col-span-4">
            <label class="block font-semibold text-slate-700 mb-1">Document Name *</label>
            <input name="name" required placeholder="e.g. Police Clearance Certificate" class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5">
        </div>
        <div class="md:col-span-6">
            <label class="block font-semibold text-slate-700 mb-1">Instructions for Employee</label>
            <input name="description" placeholder="e.g. Upload a clear scanned PDF issued within the last 6 months." class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5">
        </div>
        <div class="md:col-span-2 flex items-end">
            <button type="submit" class="w-full px-3 py-1.5 rounded-lg bg-navy-900 hover:bg-navy-700 text-white font-semibold">+ Add Template</button>
        </div>
        <div class="md:col-span-12 flex flex-wrap items-center gap-5 pt-1 text-slate-600">
            <label class="inline-flex items-center gap-1.5">
                <input type="checkbox" name="is_required" value="1" checked class="rounded border-slate-300 text-teal-600">
                <span>Required for onboarding (auto-assigned to new employees)</span>
            </label>
            <label class="inline-flex items-center gap-1.5">
                <input type="checkbox" name="has_expiry" value="1" class="rounded border-slate-300 text-teal-600">
                <span>Tracks expiry date (e.g. Work Permit, Licence)</span>
            </label>
        </div>
    </form>

    <div class="overflow-x-auto">
        <table class="w-full text-xs text-left">
            <thead class="bg-slate-50 uppercase text-slate-500 border-b border-slate-200">
                <tr>
                    <th class="px-3 py-2">Document</th>
                    <th class="px-3 py-2">Instructions</th>
                    <th class="px-3 py-2">Requirement (Click to Toggle)</th>
                    <th class="px-3 py-2 text-right">Status</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach($documentRequirements as $req)
                    <tr x-data="docRequirement(@js(['is_required' => (bool) $req->is_required, 'has_expiry' => (bool) $req->has_expiry, 'is_active' => (bool) $req->is_active]))"
                        class="{{ $req->is_active ? '' : 'opacity-50' }}" :class="{ 'opacity-50': ! s.is_active }">
                        <td class="px-3 py-2 font-semibold text-slate-900">{{ $req->name }}</td>
                        <td class="px-3 py-2 text-slate-600">{{ $req->description ?: '—' }}</td>
                        <td class="px-3 py-2 whitespace-nowrap space-x-1">
                            <form method="POST" action="{{ route('settings.document-requirements.update', $req) }}" class="inline" @submit.prevent="send($el, 'toggle_required')">
                                @csrf @method('PATCH')
                                <button type="submit" name="toggle_required" value="1" :disabled="busy"
                                        class="px-2 py-0.5 rounded text-[10px] font-semibold transition border disabled:opacity-60 {{ $req->is_required ? 'bg-teal-50 text-teal-700 hover:bg-teal-100 border-teal-200' : 'bg-slate-100 text-slate-600 hover:bg-slate-200 border-slate-200' }}"
                                        :class="{ 'bg-teal-50 text-teal-700 hover:bg-teal-100 border-teal-200': s.is_required, 'bg-slate-100 text-slate-600 hover:bg-slate-200 border-slate-200': ! s.is_required }"
                                        x-text="s.is_required ? 'Required' : 'Optional'">{{ $req->is_required ? 'Required' : 'Optional' }}</button>
                            </form>
                            <form method="POST" action="{{ route('settings.document-requirements.update', $req) }}" class="inline" @submit.prevent="send($el, 'toggle_expiry')">
                                @csrf @method('PATCH')
                                <button type="submit" name="toggle_expiry" value="1" :disabled="busy"
                                        class="px-2 py-0.5 rounded text-[10px] font-semibold transition border disabled:opacity-60 {{ $req->has_expiry ? 'bg-indigo-50 text-indigo-700 hover:bg-indigo-100 border-indigo-200' : 'bg-white text-slate-400 hover:text-slate-600 border-slate-200' }}"
                                        :class="{ 'bg-indigo-50 text-indigo-700 hover:bg-indigo-100 border-indigo-200': s.has_expiry, 'bg-white text-slate-400 hover:text-slate-600 border-slate-200': ! s.has_expiry }"
                                        x-text="s.has_expiry ? 'Tracks Expiry' : 'No Expiry'">{{ $req->has_expiry ? 'Tracks Expiry' : 'No Expiry' }}</button>
                            </form>
                        </td>
                        <td class="px-3 py-2 text-right">
                            <form method="POST" action="{{ route('settings.document-requirements.toggle', $req) }}" class="inline" @submit.prevent="send($el)">
                                @csrf @method('PATCH')
                                <button type="submit" :disabled="busy"
                                        class="px-2 py-0.5 rounded text-[11px] font-semibold disabled:opacity-60 {{ $req->is_active ? 'bg-emerald-50 text-emerald-700 hover:bg-emerald-100' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}"
                                        :class="{ 'bg-emerald-50 text-emerald-700 hover:bg-emerald-100': s.is_active, 'bg-slate-100 text-slate-600 hover:bg-slate-200': ! s.is_active }"
                                        x-text="s.is_active ? 'Active' : 'Archived'">{{ $req->is_active ? 'Active' : 'Archived' }}</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <script>
            function docRequirement(state) {
                return {
                    s: state,
                    busy: false,
                    async send(form, field = null) {
                        if (this.busy) return;
                        this.busy = true;
                        const body = new FormData(form);
                        if (field) body.append(field, '1');
                        try {
                            const res = await fetch(form.action, {
                                method: 'POST',
                                body,
                                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                                credentials: 'same-origin',
                            });
                            if (! res.ok) throw new Error(res.status);
                            const data = await res.json();
                            this.s = { is_required: data.is_required, has_expiry: data.has_expiry, is_active: data.is_active };
                        } catch (e) {
                            alert('That change could not be saved. Please refresh the page and try again.');
                        } finally {
                            this.busy = false;
                        }
                    },
                };
            }
        </script>
    </div>
</div>
@endsection
