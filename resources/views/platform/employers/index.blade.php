@extends('layouts.platform')
@section('title', 'Employers')

@section('content')
    <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4">
        <div>
            <p class="flex items-center gap-3 text-sm font-semibold uppercase tracking-widest text-accent"><span class="h-3 w-3 bg-accent"></span> Employers</p>
            <h1 class="mt-2 text-3xl font-bold text-navy-900">Registration &amp; <span class="font-light text-accent">verification.</span></h1>
        </div>
        <a href="{{ route('platform.employers.create') }}" class="bg-accent px-5 py-2.5 font-semibold text-white hover:bg-accent-light transition">+ Register employer</a>
    </div>

    <div class="mt-8 flex flex-col md:flex-row md:items-center md:justify-between gap-4 border-b border-slate-200">
        <nav class="flex gap-6 text-sm font-semibold overflow-x-auto">
            @foreach(\App\Models\CompanyProfile::STATUSES as $tab)
                <a href="{{ route('platform.employers.index', ['status' => $tab, 'q' => $search ?: null]) }}"
                   class="pb-3 border-b-2 whitespace-nowrap {{ $status === $tab ? 'border-accent text-navy-900' : 'border-transparent text-slate-500 hover:text-navy-900' }}">
                    {{ ucfirst($tab) }}
                    <span class="ml-1 px-1.5 py-0.5 text-[11px] {{ $tab === 'pending' && ($counts[$tab] ?? 0) > 0 ? 'bg-amber-100 text-amber-800' : 'bg-slate-100 text-slate-500' }}">{{ $counts[$tab] ?? 0 }}</span>
                </a>
            @endforeach
        </nav>
        <form method="GET" class="pb-3 flex gap-2">
            <input type="hidden" name="status" value="{{ $status }}">
            <input type="search" name="q" value="{{ $search }}" placeholder="Search name, TPIN or PACRA no."
                   class="w-64 border border-slate-300 bg-white px-3 py-1.5 text-sm focus:border-accent focus:outline-none">
            <button class="border border-slate-300 px-3 py-1.5 text-sm font-semibold text-slate-600 hover:border-accent hover:text-accent">Search</button>
        </form>
    </div>

    <div class="mt-6 bg-white border border-slate-200 overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-slate-50 text-left text-xs uppercase tracking-wider text-slate-500">
                <tr>
                    <th class="px-4 py-3 font-semibold">Employer</th>
                    <th class="px-4 py-3 font-semibold">TPIN</th>
                    <th class="px-4 py-3 font-semibold">PACRA no.</th>
                    <th class="px-4 py-3 font-semibold">Contact</th>
                    <th class="px-4 py-3 font-semibold">Submitted</th>
                    <th class="px-4 py-3 font-semibold">Status</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($employers as $employer)
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-3 font-semibold text-navy-900">{{ $employer->name }}</td>
                        <td class="px-4 py-3 tabular-nums">{{ $employer->tpin ?: '—' }}</td>
                        <td class="px-4 py-3 tabular-nums">{{ $employer->pacra_number ?: '—' }}</td>
                        <td class="px-4 py-3 text-slate-600">{{ $employer->email }}<br><span class="text-xs text-slate-400">{{ $employer->phone }}</span></td>
                        <td class="px-4 py-3 text-slate-600">{{ $employer->submitted_at?->format('d M Y') ?? '—' }}</td>
                        <td class="px-4 py-3">@include('platform.partials.status-badge', ['status' => $employer->status])</td>
                        <td class="px-4 py-3 text-right"><a href="{{ route('platform.employers.show', $employer) }}" class="font-semibold text-accent hover:text-navy-900">{{ $employer->isPending() ? 'Review' : 'View' }} →</a></td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-4 py-12 text-center text-slate-500">No {{ $status }} employers{{ $search ? ' matching “'.$search.'”' : '' }}.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $employers->links() }}</div>
@endsection
