@extends('layouts.marketing')
@section('title', 'Cookie Policy — ZamSmart Payroll')
@section('description', 'Information about the essential security and session cookies used by ZamSmart Payroll.')

@section('content')
@component('partials.marketing.legal-shell', [
    'legalKey' => 'cookies',
    'pageTitle' => 'Cookie',
    'pageSubtitle' => 'Policy.',
    'pageIntro' => 'We keep cookies minimal, transparent, and strictly focused on security and keeping you signed in.',
])
    <section class="space-y-3">
        <h2 class="text-2xl font-bold text-navy-900">1. What Are Cookies?</h2>
        <p>Cookies are small text files stored in your browser when you visit a website. They help web applications keep your login session active and protect forms from unauthorized submissions.</p>
    </section>

    <section class="space-y-3">
        <h2 class="text-2xl font-bold text-navy-900">2. Cookies We Use (Strictly Necessary Only)</h2>
        <p>ZamSmart Payroll uses <strong>strictly necessary cookies</strong> required for the application to function securely:</p>
        <div class="overflow-x-auto border border-slate-200">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 text-xs uppercase text-slate-500 border-b border-slate-200">
                    <tr>
                        <th class="px-4 py-3">Cookie</th>
                        <th class="px-4 py-3">Purpose</th>
                        <th class="px-4 py-3">Duration</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <tr>
                        <td class="px-4 py-3 font-mono text-xs text-navy-900">zamsmart_session</td>
                        <td class="px-4 py-3 text-slate-600">Maintains your authenticated session while navigating the admin panel or employee portal.</td>
                        <td class="px-4 py-3 text-slate-600">Session (until sign-out or inactivity timeout)</td>
                    </tr>
                    <tr>
                        <td class="px-4 py-3 font-mono text-xs text-navy-900">XSRF-TOKEN</td>
                        <td class="px-4 py-3 text-slate-600">Protects all forms and live calculation requests against Cross-Site Request Forgery (CSRF) attacks.</td>
                        <td class="px-4 py-3 text-slate-600">Session</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>

    <section class="space-y-3">
        <h2 class="text-2xl font-bold text-navy-900">3. No Advertising or Behavioral Tracking</h2>
        <p>ZamSmart Payroll does <strong>not</strong> place third-party advertising cookies, cross-site trackers, or data-broker pixels on your payroll workspace or Employee Self-Service Portal.</p>
    </section>

    <section class="space-y-3">
        <h2 class="text-2xl font-bold text-navy-900">4. Managing Cookies</h2>
        <p>You can clear or block cookies through your browser settings at any time. Please note that disabling strictly necessary session or CSRF cookies will prevent you from signing into ZamSmart Payroll.</p>
    </section>
@endcomponent
@endsection
