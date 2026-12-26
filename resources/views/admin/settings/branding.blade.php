@extends('layouts.app')

@section('title', 'Custom Branding — ZamSmart Payroll')

@section('content')
<div class="mb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
    <div>
        <p class="text-[11px] font-bold uppercase tracking-widest text-accent">Settings</p>
        <h1 class="text-2xl font-bold text-slate-900">Custom Branding</h1>
        <p class="text-sm text-slate-500">Brand your workspace colors, PDF documents (payslips, P9s, contracts, wage bills), and choose from 8 email templates.</p>
    </div>
    <a href="{{ route('settings.billing.index') }}" class="px-3 py-1.5 rounded-lg border border-slate-300 text-xs font-semibold text-slate-700 hover:bg-slate-50">Plan &amp; Billing →</a>
</div>

@if(! $brand['allowed'])
    <div class="mb-6 rounded-xl border border-amber-200 bg-amber-50 p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h2 class="text-sm font-bold text-amber-900">Enterprise &amp; Custom / Bureau Feature</h2>
            <p class="text-xs text-amber-800 mt-1">
                Your current plan includes the standard ZamSmart dark-blue document footer strip below. Upgrade to <strong>Enterprise</strong> or <strong>Custom / Bureau</strong> to unlock custom colors, logo, 8 email templates, and custom document footers.
            </p>
        </div>
        <a href="{{ route('settings.billing.index') }}" class="shrink-0 px-4 py-2 rounded-lg bg-navy-900 text-white text-xs font-semibold hover:bg-navy-700">Upgrade Plan</a>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 p-6 space-y-4 max-w-3xl">
        <h3 class="text-sm font-bold text-slate-900">Current Document Footer Strip (All PDFs)</h3>
        <div class="rounded-lg overflow-hidden border border-slate-200">
            <div class="bg-white px-6 py-8 text-center text-xs text-slate-400">Payslip / P9 / Contract / Wage Bill content</div>
            <div class="px-5 py-2.5 flex items-center justify-between" style="background:#05214f;color:#ffffff;">
                @if($zamLogo)
                    <img src="{{ $zamLogo }}" alt="ZamSmart Payroll" class="h-5">
                @else
                    <span class="font-bold text-xs">ZamSmart Payroll</span>
                @endif
                <span class="text-xs text-sky-100">{{ $brand['slogan'] }}</span>
            </div>
        </div>
    </div>
@else
    <form method="POST" action="{{ route('settings.branding.update') }}" enctype="multipart/form-data"
          x-data="{
              primary: @js($brand['primary']),
              accent: @js($brand['accent']),
              template: @js($brand['email_template']),
              hideFooter: @js(! $brand['show_zamsmart_footer']),
              footerText: @js($brand['footer_text'] ?? ''),
              get previewUrl() {
                  return '{{ url('/settings/branding/email-preview') }}/' + this.template + '?primary=' + encodeURIComponent(this.primary) + '&accent=' + encodeURIComponent(this.accent);
              }
          }"
          class="space-y-6">
        @csrf

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            {{-- Colors & Logo --}}
            <div class="bg-white rounded-xl border border-slate-200 p-6 space-y-4">
                <h2 class="text-base font-bold text-slate-900">Colors &amp; Logo</h2>
                <div class="grid grid-cols-2 gap-4 text-xs">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Primary Color (Sidebar, PDFs)</label>
                        <div class="flex items-center gap-2">
                            <input type="color" name="brand_primary_color" x-model="primary" class="h-10 w-14 rounded border border-slate-300 cursor-pointer">
                            <input type="text" x-model="primary" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 font-mono text-xs uppercase">
                        </div>
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Accent Color (Highlights)</label>
                        <div class="flex items-center gap-2">
                            <input type="color" name="brand_accent_color" x-model="accent" class="h-10 w-14 rounded border border-slate-300 cursor-pointer">
                            <input type="text" x-model="accent" class="w-full rounded-lg border border-slate-300 px-2.5 py-2 font-mono text-xs uppercase">
                        </div>
                    </div>
                </div>

                <div class="text-xs">
                    <label class="block font-semibold text-slate-700 mb-1">Company Logo (PNG/JPG, max 2 MB)</label>
                    @if($company->brand_logo_path)
                        <div class="mb-2 flex items-center gap-3 p-2.5 rounded-lg bg-slate-50 border border-slate-200">
                            <img src="{{ route('settings.branding.logo') }}" alt="Company Logo" class="h-10 object-contain">
                            <label class="inline-flex items-center gap-1.5 text-rose-600 font-semibold">
                                <input type="checkbox" name="remove_logo" value="1"> Remove logo
                            </label>
                        </div>
                    @endif
                    <input type="file" name="brand_logo" accept="image/*" class="w-full text-xs">
                </div>
            </div>

            {{-- Custom Footer --}}
            <div class="bg-white rounded-xl border border-slate-200 p-6 space-y-4">
                <h2 class="text-base font-bold text-slate-900">Document Footer Branding</h2>
                <label class="inline-flex items-center gap-2 text-xs font-semibold text-slate-700">
                    <input type="checkbox" name="brand_hide_zamsmart_footer" value="1" x-model="hideFooter" class="rounded border-slate-300">
                    Replace the ZamSmart footer strip with my custom footer
                </label>
                <div class="text-xs">
                    <label class="block font-semibold text-slate-700 mb-1">Custom Footer Text</label>
                    <input type="text" name="brand_footer_text" x-model="footerText" maxlength="255" placeholder="e.g. Confidential · Acme Zambia Ltd · www.acme.co.zm"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div class="rounded-lg overflow-hidden border border-slate-200">
                    <div class="px-4 py-2.5 flex items-center justify-between text-xs text-white" :style="'background:' + (hideFooter ? primary : '#05214f')">
                        <template x-if="!hideFooter">
                            <div class="w-full flex items-center justify-between">
                                @if($zamLogo)
                                    <img src="{{ $zamLogo }}" alt="ZamSmart Payroll" class="h-4">
                                @else
                                    <span class="font-bold">ZamSmart Payroll</span>
                                @endif
                                <span class="text-[11px] text-sky-100">{{ $brand['slogan'] }}</span>
                            </div>
                        </template>
                        <template x-if="hideFooter">
                            <div class="w-full text-center text-[11px]" x-text="footerText || 'Your custom footer text appears here'"></div>
                        </template>
                    </div>
                </div>
            </div>
        </div>

        {{-- 8 Email Templates Gallery + Live Preview --}}
        <div class="bg-white rounded-xl border border-slate-200 p-6 space-y-5">
            <div>
                <h2 class="text-base font-bold text-slate-900">Email Template Style (Choose 1 of 8)</h2>
                <p class="text-xs text-slate-500">Click any style below to preview it live with your brand colors.</p>
            </div>
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
                <div class="lg:col-span-5 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-1 gap-2">
                    @foreach($templates as $key => $meta)
                        <label @click="template = '{{ $key }}'"
                               :class="template === '{{ $key }}' ? 'border-navy-900 bg-sky-50/70 ring-1 ring-navy-900' : 'border-slate-200 hover:border-accent'"
                               class="flex items-start gap-3 rounded-lg border p-3 cursor-pointer transition text-xs">
                            <input type="radio" name="brand_email_template" value="{{ $key }}" x-model="template" class="mt-0.5">
                            <div>
                                <span class="font-bold text-slate-900 block">{{ $meta['name'] }}</span>
                                <span class="text-slate-500 text-[11px]">{{ $meta['desc'] }}</span>
                            </div>
                        </label>
                    @endforeach
                </div>
                <div class="lg:col-span-7">
                    <div class="rounded-xl border border-slate-200 overflow-hidden bg-slate-100">
                        <div class="px-3 py-2 bg-slate-200/70 text-[11px] font-semibold text-slate-600 flex items-center justify-between">
                            <span>Live Email Preview</span>
                            <a :href="previewUrl" target="_blank" class="text-navy-900 hover:underline">Open full tab ↗</a>
                        </div>
                        <iframe :src="previewUrl" title="Email Template Preview" class="w-full h-[440px] bg-white border-0"></iframe>
                    </div>
                </div>
            </div>
        </div>

        <div class="flex justify-end">
            <button type="submit" class="px-6 py-2.5 rounded-lg bg-navy-900 hover:bg-navy-700 text-white text-sm font-semibold">
                Save Branding Settings
            </button>
        </div>
    </form>
@endif
@endsection
