@extends('layouts.auth')
@section('title', 'Verify a payslip')
@section('panel-title', 'Verify a')
@section('panel-subtitle', 'payslip.')
@section('panel-body')
    Every payslip issued through ZamSmart Payroll carries a verification code and QR code. Enter the code to confirm the payslip is genuine and that its figures match what the employer issued.
@endsection

@section('content')
<div class="w-full max-w-md mx-auto">
    @if($item)
        <div class="rounded-2xl border border-emerald-200 bg-emerald-50 p-6">
            <div class="flex items-center gap-3">
                <span class="inline-flex h-10 w-10 items-center justify-center rounded-full bg-emerald-600 text-white text-xl">✓</span>
                <div>
                    <div class="text-lg font-bold text-emerald-900">Genuine payslip</div>
                    <div class="text-xs text-emerald-800">Code {{ $code }}</div>
                </div>
            </div>
            <dl class="mt-5 divide-y divide-emerald-200/70 text-sm">
                <div class="flex justify-between py-2"><dt class="text-emerald-800">Employer</dt><dd class="font-semibold text-slate-900 text-right">{{ $company?->name }}</dd></div>
                <div class="flex justify-between py-2"><dt class="text-emerald-800">Employee</dt><dd class="font-semibold text-slate-900">{{ $maskedName }}</dd></div>
                <div class="flex justify-between py-2"><dt class="text-emerald-800">Pay period</dt><dd class="font-semibold text-slate-900">{{ \Carbon\Carbon::createFromFormat('Y-m', $item->payrollRun->period)->format('F Y') }}</dd></div>
                <div class="flex justify-between py-2"><dt class="text-emerald-800">Pay date</dt><dd class="font-semibold text-slate-900">{{ $item->payrollRun->pay_date?->format('d M Y') }}</dd></div>
                <div class="flex justify-between py-2"><dt class="text-emerald-800">Net pay</dt><dd class="font-bold text-navy-900 tabular-nums">ZMW {{ number_format($item->net_pay, 2) }}</dd></div>
                <div class="flex justify-between py-2"><dt class="text-emerald-800">Status</dt><dd class="font-semibold text-slate-900">{{ $item->payrollRun->status === 'paid' ? 'Paid' : 'Approved by employer' }}</dd></div>
            </dl>
            <p class="mt-4 text-xs text-emerald-800">If any figure on the paper copy differs from the above, the payslip has been altered.</p>
        </div>
    @elseif($code)
        <div class="rounded-2xl border border-red-200 bg-red-50 p-6">
            <div class="text-lg font-bold text-red-800">No valid payslip found</div>
            <p class="mt-1 text-sm text-red-700">Code {{ $code }} does not match an approved payslip. Check the code, or ask the employer to confirm.</p>
        </div>
    @endif

    <form method="GET" action="{{ route('payslips.verify.form') }}" class="mt-6 space-y-3">
        <label for="code" class="block text-sm font-semibold text-slate-700">Verification code</label>
        <input id="code" name="code" required autocomplete="off" placeholder="ABCD-EFGH-JKMN" class="w-full rounded-lg border border-slate-300 px-4 py-3 text-base uppercase tracking-widest focus:border-accent focus:ring-accent">
        <button class="w-full rounded-lg bg-navy-900 hover:bg-navy-800 text-white font-semibold py-3">Check payslip</button>
    </form>
</div>
@endsection
