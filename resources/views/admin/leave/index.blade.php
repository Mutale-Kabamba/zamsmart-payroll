@extends('layouts.app')
@section('title', 'Leave Requests — ZamSmart Payroll')

@section('content')
<div class="mb-6 text-center sm:text-left">
    <h1 class="text-2xl font-bold text-slate-900">Leave Requests</h1>
    <p class="text-sm text-slate-500">Approved unpaid leave automatically feeds into the next payroll draft's pro-rata calculation.</p>
</div>

<div class="bg-white rounded-xl border border-slate-200 overflow-x-auto">
    <table class="w-full text-sm text-left">
        <thead class="bg-slate-50 text-xs uppercase text-slate-500 border-b border-slate-200">
            <tr>
                <th class="px-4 py-3">Employee</th>
                <th class="px-4 py-3">Type</th>
                <th class="px-4 py-3">Dates & Days</th>
                <th class="px-4 py-3">Reason</th>
                <th class="px-4 py-3">Status</th>
                <th class="px-4 py-3 text-right">Action</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @forelse($requests as $req)
                <tr>
                    <td class="px-4 py-3">
                        <div class="font-semibold text-slate-900">{{ $req->employee->full_name }}</div>
                        <div class="text-xs text-slate-500">Bal: {{ number_format($req->employee->annual_leave_balance, 1) }}d</div>
                    </td>
                    <td class="px-4 py-3 uppercase text-xs font-semibold">{{ $req->leave_type }} {{ $req->is_paid ? '(Paid)' : '(Unpaid)' }}</td>
                    <td class="px-4 py-3 text-xs">{{ $req->start_date->format('d M Y') }} → {{ $req->end_date->format('d M Y') }} <strong>({{ $req->days }}d)</strong></td>
                    <td class="px-4 py-3 text-xs text-slate-600">{{ $req->reason ?: '—' }}</td>
                    <td class="px-4 py-3">
                        <span class="px-2 py-0.5 rounded-full text-xs font-semibold
                            {{ $req->status === 'approved' ? 'bg-emerald-100 text-emerald-700' : ($req->status === 'rejected' ? 'bg-rose-100 text-rose-700' : 'bg-amber-100 text-amber-700') }}">
                            {{ strtoupper($req->status) }}
                        </span>
                    </td>
                    <td class="px-4 py-3 text-right">
                        @if($req->status === 'pending')
                            <form method="POST" action="{{ route('leave.decide', $req) }}" class="inline">
                                @csrf
                                <input type="hidden" name="status" value="approved">
                                <button type="submit" class="px-2.5 py-1 rounded bg-emerald-600 text-white text-xs font-semibold hover:bg-emerald-700">Approve</button>
                            </form>
                            <form method="POST" action="{{ route('leave.decide', $req) }}" class="inline">
                                @csrf
                                <input type="hidden" name="status" value="rejected">
                                <button type="submit" class="px-2.5 py-1 rounded bg-rose-600 text-white text-xs font-semibold hover:bg-rose-700">Reject</button>
                            </form>
                        @else
                            <span class="text-xs text-slate-400">Reviewed</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="px-4 py-8 text-center text-slate-500">No leave requests submitted yet.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
