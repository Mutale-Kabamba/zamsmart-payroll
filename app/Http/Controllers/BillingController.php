<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\CompanyAddon;
use App\Models\SubscriptionInvoice;
use App\Services\PlanGateService;
use App\Support\Tenant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class BillingController extends Controller
{
    public function __construct(private readonly PlanGateService $plans) {}

    public function index(): View
    {
        $company = Tenant::company();
        abort_unless($company, 403);

        $subscription = $this->plans->ensureTrialOrPromo($company);
        $access = $this->plans->effectiveAccess($company);
        $activeStaff = $this->plans->activeStaffCount($company);

        $previews = [];
        foreach (['starter', 'growth', 'enterprise', 'custom'] as $slug) {
            $previews[$slug] = [
                'monthly' => $this->plans->calculateBill($company, $slug, 'monthly'),
                'annual' => $this->plans->calculateBill($company, $slug, 'annual'),
            ];
        }

        return view('admin.settings.billing', [
            'company' => $company,
            'subscription' => $subscription,
            'access' => $access,
            'activeStaff' => $activeStaff,
            'freePromoActive' => $this->plans->isFreePromoActive(),
            'freeUntil' => $this->plans->freeUntil(),
            'freeDaysLeft' => $this->plans->freeDaysRemaining(),
            'previews' => $previews,
            'invoices' => SubscriptionInvoice::where('company_profile_id', $company->id)->latest()->get(),
            'addons' => CompanyAddon::where('company_profile_id', $company->id)->latest()->get(),
            'lencoEnabled' => app(\App\Services\Lenco\LencoClient::class)->enabled(),
            'pendingPayment' => session('lenco_payment') ? \App\Models\LencoPayment::where('company_profile_id', $company->id)->find(session('lenco_payment')) : null,
        ]);
    }

    public function createInvoice(Request $request): RedirectResponse
    {
        $company = Tenant::company();
        abort_unless($company, 403);

        $data = $request->validate([
            'plan_slug' => ['required', Rule::in(['starter', 'growth', 'enterprise', 'custom'])],
            'billing_cycle' => ['required', Rule::in(['monthly', 'annual'])],
            'payment_method' => ['required', Rule::in(array_keys(SubscriptionInvoice::PAYMENT_METHODS))],
        ]);

        $invoice = $this->plans->createInvoice($company, $data['plan_slug'], $data['billing_cycle'], $data['payment_method']);

        ActivityLog::record('billing', "Generated invoice {$invoice->invoice_no} for {$invoice->plan_slug} ({$invoice->billing_cycle})", route('settings.billing.index'));

        return back()->with('success', "Invoice {$invoice->invoice_no} created for K".number_format($invoice->total_amount, 2).'. Pay via the details below and upload your proof of payment.');
    }

    public function uploadProof(Request $request, SubscriptionInvoice $invoice): RedirectResponse
    {
        $company = Tenant::company();
        abort_unless($company && $invoice->company_profile_id === $company->id, 403);

        $data = $request->validate([
            'payment_method' => ['required', Rule::in(array_keys(SubscriptionInvoice::PAYMENT_METHODS))],
            'payment_reference' => ['required', 'string', 'min:3', 'max:120'],
            'proof' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ]);

        $path = $invoice->proof_path;
        if ($request->hasFile('proof')) {
            $path = $request->file('proof')->store("billing-proofs/{$company->id}", config('filesystems.default'));
        }

        $invoice->update([
            'payment_method' => $data['payment_method'],
            'payment_reference' => $data['payment_reference'],
            'proof_path' => $path,
            'status' => 'pending_verification',
        ]);

        return back()->with('success', "Payment proof submitted for {$invoice->invoice_no}. ZamSmart will verify and activate your plan shortly.");
    }

    public function requestAddon(Request $request): RedirectResponse
    {
        $company = Tenant::company();
        abort_unless($company, 403);

        $data = $request->validate([
            'addon_key' => ['required', Rule::in(['dfy_small', 'dfy_medium'])],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $price = $data['addon_key'] === 'dfy_medium' ? 3000 : 1500;
        CompanyAddon::create([
            'company_profile_id' => $company->id,
            'addon_key' => $data['addon_key'],
            'price' => $price,
            'status' => 'requested',
            'notes' => $data['notes'] ?? null,
        ]);

        return back()->with('success', 'Setup pack request sent. Our team will reach out to schedule onboarding.');
    }
}
