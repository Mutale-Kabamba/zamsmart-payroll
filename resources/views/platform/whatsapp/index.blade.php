@extends('layouts.platform')

@section('title', 'WhatsApp & WaAPI')

@section('content')
<div class="max-w-4xl mx-auto space-y-6">
    <div>
        <h1 class="text-2xl font-semibold text-slate-900">WhatsApp &amp; WaAPI Delivery</h1>
        <p class="text-sm text-slate-600 mt-1">Send WhatsApp OTPs, phone verification codes, notifications, and payslip PDFs directly from your WaAPI instance.</p>
    </div>

    {{-- Connection Health --}}
    <div class="bg-white rounded-xl border border-slate-200 p-5 space-y-4">
        <div class="flex items-center justify-between">
            <h2 class="text-base font-semibold text-slate-900">Connection Status</h2>
            <span class="px-2.5 py-1 rounded-full text-xs font-semibold {{ $configured ? 'bg-teal-50 text-teal-800 border border-teal-200' : 'bg-amber-50 text-amber-800 border border-amber-200' }}">
                {{ $configured ? 'Configured' : 'Not Configured' }}
            </span>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-sm">
            <div class="rounded-lg bg-slate-50 border border-slate-200 px-3.5 py-2.5">
                <p class="text-xs text-slate-500">WAAPI_ENABLED</p>
                <p class="font-semibold text-slate-900 mt-0.5">{{ $enabled ? 'true' : 'false' }}</p>
            </div>
            <div class="rounded-lg bg-slate-50 border border-slate-200 px-3.5 py-2.5">
                <p class="text-xs text-slate-500">WAAPI_INSTANCE_ID</p>
                <p class="font-semibold text-slate-900 mt-0.5">{{ $hasInstance ? 'Set' : 'Missing' }}</p>
            </div>
            <div class="rounded-lg bg-slate-50 border border-slate-200 px-3.5 py-2.5">
                <p class="text-xs text-slate-500">WAAPI_API_TOKEN</p>
                <p class="font-semibold text-slate-900 mt-0.5">{{ $hasToken ? 'Set (hidden)' : 'Missing' }}</p>
            </div>
        </div>

        @if ($status)
            <div class="rounded-lg border px-4 py-3 text-sm {{ $status['ok'] ? 'bg-teal-50 border-teal-200 text-teal-900' : 'bg-rose-50 border-rose-200 text-rose-800' }}">
                @if ($status['ok'])
                    <strong>Instance status:</strong> {{ $status['status'] }}
                @else
                    <strong>Status check failed:</strong> {{ $status['error'] }}
                @endif
            </div>
        @else
            <div class="rounded-lg bg-slate-50 border border-slate-200 px-4 py-3 text-xs text-slate-600 space-y-1">
                <p>Add these environment variables in Laravel Cloud (never in git):</p>
                <p class="font-mono text-slate-800">WAAPI_ENABLED=true<br>WAAPI_INSTANCE_ID=your_instance_id<br>WAAPI_API_TOKEN=your_api_token</p>
            </div>
        @endif
    </div>

    {{-- Send Test Message --}}
    <div class="bg-white rounded-xl border border-slate-200 p-5 space-y-4">
        <h2 class="text-base font-semibold text-slate-900">Send Test WhatsApp Message</h2>
        @error('whatsapp')<p class="text-sm text-rose-700">{{ $message }}</p>@enderror
        <form method="POST" action="{{ route('platform.whatsapp.test') }}" class="space-y-3">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Recipient Phone (e.g. 0971234567 or +260971234567)</label>
                <input type="text" name="phone" required placeholder="+260971234567" class="w-full sm:w-80 rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Message <span class="text-slate-400">(optional)</span></label>
                <input type="text" name="message" placeholder="Test message from ZamSmart Payroll via WaAPI" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <button type="submit" :disabled="false" class="px-5 py-2.5 rounded-lg bg-navy-900 hover:bg-navy-800 text-white text-sm font-semibold">
                Send Test Message
            </button>
        </form>
    </div>
</div>
@endsection
