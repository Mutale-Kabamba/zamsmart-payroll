@extends('layouts.app')
@section('title', 'My Self-Service Portal — ZamSmart Payroll')

@section('content')
<div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
    <div>
        <h1 class="text-2xl font-bold text-slate-900">Welcome, {{ $employee->first_name }}</h1>
        <p class="text-sm text-slate-500">{{ $employee->job_title }} ({{ $employee->staff_no }}) • Annual Leave Balance: <strong class="text-teal-700">{{ number_format($employee->annual_leave_balance, 1) }} days</strong></p>
    </div>
    <a href="{{ route('portal.p9', $ytd['year']) }}" class="px-4 py-2 rounded-lg bg-teal-600 hover:bg-teal-700 text-white text-sm font-semibold">
        ↓ Download {{ $ytd['year'] }} P9 Tax Summary
    </a>
</div>

<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
    <div class="bg-white rounded-xl border border-slate-200 p-4">
        <div class="text-xs font-semibold uppercase text-slate-500">{{ $ytd['year'] }} YTD Gross</div>
        <div class="text-xl font-bold text-slate-900 tabular-nums mt-1">K {{ number_format($ytd['gross_pay'], 2) }}</div>
    </div>
    <div class="bg-white rounded-xl border border-slate-200 p-4">
        <div class="text-xs font-semibold uppercase text-slate-500">{{ $ytd['year'] }} YTD PAYE Paid</div>
        <div class="text-xl font-bold text-rose-700 tabular-nums mt-1">K {{ number_format($ytd['paye'], 2) }}</div>
    </div>
    <div class="bg-white rounded-xl border border-slate-200 p-4">
        <div class="text-xs font-semibold uppercase text-slate-500">{{ $ytd['year'] }} YTD NAPSA</div>
        <div class="text-xl font-bold text-slate-900 tabular-nums mt-1">K {{ number_format($ytd['napsa_employee'], 2) }}</div>
    </div>
    <div class="bg-teal-50 rounded-xl border border-teal-200 p-4">
        <div class="text-xs font-semibold uppercase text-teal-700">{{ $ytd['year'] }} YTD Net Pay</div>
        <div class="text-xl font-bold text-teal-800 tabular-nums mt-1">K {{ number_format($ytd['net_pay'], 2) }}</div>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="lg:col-span-2 bg-white rounded-xl border border-slate-200 p-6">
        <h2 class="text-base font-bold text-slate-900 mb-4">My Payslip Vault</h2>
        @if($payslips->isEmpty())
            <p class="text-sm text-slate-500 py-6 text-center">No approved payslips available yet.</p>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="text-xs uppercase text-slate-500 border-b border-slate-200">
                        <tr>
                            <th class="py-2">Period</th>
                            <th class="py-2 text-right">Gross</th>
                            <th class="py-2 text-right">Deductions</th>
                            <th class="py-2 text-right">Net Pay</th>
                            <th class="py-2 text-right">Download</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($payslips as $slip)
                            <tr>
                                <td class="py-3 font-semibold">{{ $slip->payrollRun->period }}</td>
                                <td class="py-3 text-right tabular-nums">K {{ number_format($slip->gross_pay, 2) }}</td>
                                <td class="py-3 text-right tabular-nums">K {{ number_format($slip->total_deductions, 2) }}</td>
                                <td class="py-3 text-right font-bold text-teal-700 tabular-nums">K {{ number_format($slip->net_pay, 2) }}</td>
                                <td class="py-3 text-right">
                                    <a href="{{ route('payslips.download', $slip) }}" class="px-3 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-xs font-semibold text-slate-800">Download PDF</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    <div class="bg-white rounded-xl border border-slate-200 p-6">
        <h2 class="text-base font-bold text-slate-900 mb-3">Request Leave</h2>
        <form method="POST" action="{{ route('portal.leave.store') }}" class="space-y-3 mb-6">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Leave Type</label>
                <select name="leave_type" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <option value="annual">Annual Leave</option>
                    <option value="sick">Sick Leave</option>
                    <option value="compassionate">Compassionate Leave</option>
                    <option value="maternity">Maternity Leave</option>
                    <option value="paternity">Paternity Leave</option>
                    <option value="unpaid">Unpaid Leave</option>
                </select>
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Start Date</label>
                    <input type="date" name="start_date" required class="w-full rounded-lg border border-slate-300 px-2 py-1.5 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">End Date</label>
                    <input type="date" name="end_date" required class="w-full rounded-lg border border-slate-300 px-2 py-1.5 text-sm">
                </div>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Total Working Days</label>
                <input type="number" step="0.5" min="0.5" name="days" value="1" required class="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Reason</label>
                <input name="reason" class="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
            </div>
            <button type="submit" class="w-full rounded-lg bg-teal-600 hover:bg-teal-700 text-white font-semibold py-2 text-sm">Submit Request</button>
        </form>

        <h3 class="text-xs font-bold uppercase text-slate-500 mb-2">Recent Leave Requests</h3>
        <div class="space-y-2 text-xs">
            @forelse($leaveRequests->take(5) as $req)
                <div class="flex items-center justify-between p-2 rounded-lg bg-slate-50 border border-slate-100">
                    <div>
                        <span class="font-semibold uppercase">{{ $req->leave_type }}</span> • {{ $req->days }}d
                        <div class="text-slate-500">{{ $req->start_date->format('d M') }} – {{ $req->end_date->format('d M Y') }}</div>
                    </div>
                    <span class="px-2 py-0.5 rounded-full font-semibold {{ $req->status === 'approved' ? 'bg-emerald-100 text-emerald-700' : ($req->status === 'rejected' ? 'bg-rose-100 text-rose-700' : 'bg-amber-100 text-amber-700') }}">
                        {{ strtoupper($req->status) }}
                    </span>
                </div>
            @empty
                <p class="text-slate-500">No requests yet.</p>
            @endforelse
        </div>
    </div>
</div>
@endsection
