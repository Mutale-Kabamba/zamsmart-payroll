<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\CompanyAddon;
use App\Models\CompanyProfile;
use App\Models\CompanySubscription;
use App\Models\SubscriptionInvoice;
use App\Services\PlanGateService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * ZamSmart Super Admin billing console.
 * Strict privacy: shows plan, aggregate active_staff_count integer, invoices & proofs only (never employee names/salaries).
 */
class BillingController extends Controller
{
    public function __construct(private readonly PlanGateService $plans) {}

    public function index(): View
    {
        $invoices = SubscriptionInvoice::with('company:id,name,status')
            ->latest()
            ->paginate(25);

        $companies = CompanyProfile::where('status', CompanyProfile::STATUS_APPROVED)
            ->with('subscription')
            ->orderBy('name')
            ->get()
            ->map(function (CompanyProfile $c) {
                return [
                    'company' => $c,
                    'subscription' => $c->subscription,
                    'access' => $this->plans->effectiveAccess($c),
                    'active_staff' => $this->plans->activeStaffCount($c),
                ];
            });

        return view('platform.billing.index', [
            'invoices' => $invoices,
            'companies' => $companies,
            'addons' => CompanyAddon::with('company:id,name')->latest()->limit(30)->get(),
            'pendingCount' => SubscriptionInvoice::where('status', 'pending_verification')->count(),
            'freePromoActive' => $this->plans->isFreePromoActive(),
            'freeUntil' => $this->plans->freeUntil(),
        ]);
    }

    public function approveInvoice(Request $request, SubscriptionInvoice $invoice): RedirectResponse
    {
        $data = $request->validate(['admin_note' => ['nullable', 'string', 'max:255']]);

        $invoice->update([
            'status' => 'paid',
            'verified_by' => $request->user()->id,
            'paid_at' => now(),
            'admin_note' => $data['admin_note'] ?? null,
        ]);

        CompanySubscription::updateOrCreate(
            ['company_profile_id' => $invoice->company_profile_id],
            [
                'plan_slug' => $invoice->plan_slug,
                'billing_cycle' => $invoice->billing_cycle,
                'status' => 'active',
                'current_period_start' => $invoice->period_start,
                'current_period_end' => $invoice->period_end,
            ],
        );

        return back()->with('success', "Invoice {$invoice->invoice_no} approved and subscription activated.");
    }

    public function rejectInvoice(Request $request, SubscriptionInvoice $invoice): RedirectResponse
    {
        $data = $request->validate(['admin_note' => ['required', 'string', 'min:3', 'max:255']]);

        $invoice->update([
            'status' => 'rejected',
            'verified_by' => $request->user()->id,
            'admin_note' => $data['admin_note'],
        ]);

        return back()->with('success', "Invoice {$invoice->invoice_no} marked rejected.");
    }

    public function downloadProof(SubscriptionInvoice $invoice): StreamedResponse
    {
        abort_unless($invoice->proof_path && Storage::disk('local')->exists($invoice->proof_path), 404);

        return Storage::disk('local')->download($invoice->proof_path);
    }

    public function updateSubscription(Request $request, CompanyProfile $company): RedirectResponse
    {
        $data = $request->validate([
            'plan_slug' => ['required', Rule::in(['starter', 'growth', 'enterprise', 'custom'])],
            'billing_cycle' => ['required', Rule::in(['monthly', 'annual'])],
            'status' => ['required', Rule::in(['trialing', 'active', 'past_due', 'cancelled'])],
            'current_period_end' => ['nullable', 'date'],
            'custom_monthly_price' => ['nullable', 'numeric', 'min:0'],
            'custom_included_staff' => ['nullable', 'integer', 'min:1'],
            'custom_extra_staff_rate' => ['nullable', 'numeric', 'min:0'],
            'bureau_discount_pct' => ['nullable', 'integer', 'min:0', 'max:100'],
        ]);

        CompanySubscription::updateOrCreate(
            ['company_profile_id' => $company->id],
            [
                ...$data,
                'bureau_discount_pct' => (int) ($data['bureau_discount_pct'] ?? 0),
            ],
        );

        return back()->with('success', "Subscription updated for {$company->name}.");
    }
}
