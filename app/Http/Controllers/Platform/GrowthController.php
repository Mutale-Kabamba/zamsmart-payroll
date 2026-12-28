<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\CompanyProfile;
use App\Models\CompanySubscription;
use App\Models\Employee;
use App\Models\PromoCode;
use App\Models\SubscriptionInvoice;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Platform-owner Growth & Revenue Hub:
 * Live MRR/ARR, trial conversion, expiring trials, upsell signals,
 * and accountant referral partner / promo code links.
 */
class GrowthController extends Controller
{
    public function index(): View
    {
        $subs = CompanySubscription::query()->with('company')->get();
        $paidSubs = $subs->filter(fn (CompanySubscription $s) => $s->isActivePaid());
        $trialSubs = $subs->filter(fn (CompanySubscription $s) => $s->isTrialing());

        // MRR & Plan breakdown
        $planRows = [];
        $mrr = 0.0;

        foreach ($paidSubs as $sub) {
            $plan = $sub->planConfig();
            $base = $sub->custom_monthly_price !== null
                ? (float) $sub->custom_monthly_price
                : (float) ($plan['monthly_price'] ?? 0);

            if ($sub->bureau_discount_pct > 0) {
                $base = round($base * (1 - ($sub->bureau_discount_pct / 100)), 2);
            }

            $mrr += $base;
            $slug = $sub->plan_slug ?: 'starter';
            if (! isset($planRows[$slug])) {
                $planRows[$slug] = [
                    'name' => $plan['name'] ?? Str::headline($slug),
                    'count' => 0,
                    'mrr' => 0.0,
                ];
            }
            $planRows[$slug]['count']++;
            $planRows[$slug]['mrr'] += $base;
        }

        $mrr = round($mrr, 2);
        $arr = round($mrr * 12, 2);

        $paidInvoices = SubscriptionInvoice::query()->where('status', 'paid');
        $collectedTotal = round((float) (clone $paidInvoices)->sum('total_amount'), 2);
        $collectedThisMonth = round((float) (clone $paidInvoices)
            ->whereBetween('paid_at', [Carbon::now()->startOfMonth(), Carbon::now()->endOfMonth()])
            ->sum('total_amount'), 2);

        $pendingInvoices = SubscriptionInvoice::query()->whereIn('status', ['pending', 'awaiting_verification', 'unpaid']);
        $pendingCount = (clone $pendingInvoices)->count();
        $pendingValue = round((float) (clone $pendingInvoices)->sum('total_amount'), 2);

        $totalSubs = max(1, $subs->count());
        $conversionRate = round(($paidSubs->count() / $totalSubs) * 100, 1);

        // Expiring trials in the next 14 days (actionable follow-up list)
        $expiringTrials = $trialSubs
            ->filter(fn (CompanySubscription $s) => $s->trial_ends_at && $s->trial_ends_at->lte(Carbon::now()->addDays(14)))
            ->sortBy('trial_ends_at')
            ->values();

        // Upsell signals: active companies nearing >= 80% of included staff limit
        $staffCounts = Employee::withoutGlobalScopes()
            ->where('status', 'active')
            ->selectRaw('company_profile_id, COUNT(*) as cnt')
            ->groupBy('company_profile_id')
            ->pluck('cnt', 'company_profile_id');

        $upsellLeads = $subs->filter(function (CompanySubscription $s) use ($staffCounts) {
            $plan = $s->planConfig();
            $limit = $s->custom_included_staff ?? ($plan['included_staff'] ?? null);
            if (! $limit || $limit <= 0) {
                return false;
            }
            $count = (int) ($staffCounts[$s->company_profile_id] ?? 0);

            return $count >= (int) ceil($limit * 0.8);
        })->map(function (CompanySubscription $s) use ($staffCounts) {
            $plan = $s->planConfig();
            $limit = (int) ($s->custom_included_staff ?? ($plan['included_staff'] ?? 0));
            $count = (int) ($staffCounts[$s->company_profile_id] ?? 0);

            return [
                'company' => $s->company?->name ?? 'Unknown',
                'plan' => $s->planName(),
                'staff_count' => $count,
                'included_limit' => $limit,
                'utilization_pct' => $limit > 0 ? min(100, (int) round(($count / $limit) * 100)) : 0,
            ];
        })->sortByDesc('utilization_pct')->take(10)->values();

        $approvedCompanies = CompanyProfile::query()->where('status', CompanyProfile::STATUS_APPROVED)->count();
        $promoCodes = PromoCode::query()->latest()->get();

        // Compute partner commission owed per promo code from paid invoices of referred companies
        $referredCompanyIds = CompanyProfile::query()
            ->whereNotNull('referral_code')
            ->get(['id', 'referral_code'])
            ->groupBy(fn ($c) => strtoupper((string) $c->referral_code));

        $promoCommissions = [];
        foreach ($promoCodes as $promo) {
            $ids = ($referredCompanyIds[$promo->code] ?? collect())->pluck('id');
            $revenue = $ids->isNotEmpty()
                ? (float) SubscriptionInvoice::query()->whereIn('company_profile_id', $ids)->where('status', 'paid')->sum('total_amount')
                : 0.0;
            $promoCommissions[$promo->id] = [
                'revenue' => round($revenue, 2),
                'commission' => round($revenue * ($promo->commission_pct / 100), 2),
            ];
        }

        return view('platform.growth.index', compact(
            'mrr',
            'arr',
            'collectedTotal',
            'collectedThisMonth',
            'pendingCount',
            'pendingValue',
            'conversionRate',
            'paidSubs',
            'trialSubs',
            'approvedCompanies',
            'planRows',
            'expiringTrials',
            'upsellLeads',
            'promoCodes',
            'promoCommissions'
        ));
    }

    public function storePromo(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'min:3', 'max:40', 'regex:/^[A-Za-z0-9_-]+$/', 'unique:promo_codes,code'],
            'label' => ['required', 'string', 'max:120'],
            'partner_name' => ['nullable', 'string', 'max:120'],
            'discount_pct' => ['required', 'integer', 'min:0', 'max:100'],
            'commission_pct' => ['nullable', 'integer', 'min:0', 'max:50'],
            'max_redemptions' => ['nullable', 'integer', 'min:1'],
            'expires_at' => ['nullable', 'date'],
        ]);

        PromoCode::create([
            'code' => strtoupper($data['code']),
            'label' => $data['label'],
            'partner_name' => $data['partner_name'] ?: null,
            'discount_pct' => (int) $data['discount_pct'],
            'commission_pct' => (int) ($data['commission_pct'] ?? 0),
            'max_redemptions' => $data['max_redemptions'] ?? null,
            'expires_at' => $data['expires_at'] ?? null,
            'is_active' => true,
        ]);

        return back()->with('success', 'Promo / referral code created.');
    }

    public function togglePromo(PromoCode $promoCode): RedirectResponse
    {
        $promoCode->update(['is_active' => ! $promoCode->is_active]);

        return back()->with('success', 'Promo code status updated.');
    }

    public function destroyPromo(PromoCode $promoCode): RedirectResponse
    {
        $promoCode->delete();

        return back()->with('success', 'Promo code deleted.');
    }
}
