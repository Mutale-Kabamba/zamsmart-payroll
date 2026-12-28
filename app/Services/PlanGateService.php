<?php

namespace App\Services;

use App\Models\CompanyProfile;
use App\Models\CompanySubscription;
use App\Models\Employee;
use App\Models\SubscriptionInvoice;
use Carbon\Carbon;
use Illuminate\Support\Str;

/**
 * Single source of truth for subscription access, the free-until-1-April launch period,
 * 14-day trials, and mid-month extra-staff overage billing (no forced upgrades).
 */
class PlanGateService
{
    public function freeUntil(): Carbon
    {
        $date = (string) config('plans.free_until', '2027-04-01');

        return Carbon::parse($date.' 00:00:00', config('attendance.timezone', 'Africa/Lusaka'));
    }

    public function isFreePromoActive(?Carbon $at = null): bool
    {
        $now = ($at ? $at->copy() : now())->setTimezone(config('attendance.timezone', 'Africa/Lusaka'));

        return $now->lt($this->freeUntil());
    }

    public function freeDaysRemaining(?Carbon $at = null): int
    {
        if (! $this->isFreePromoActive($at)) {
            return 0;
        }
        $now = ($at ? $at->copy() : now())->setTimezone(config('attendance.timezone', 'Africa/Lusaka'));

        return max(0, (int) ceil($now->diffInHours($this->freeUntil()) / 24));
    }

    public function subscriptionFor(CompanyProfile $company): ?CompanySubscription
    {
        return CompanySubscription::where('company_profile_id', $company->id)->first();
    }

    public function ensureTrialOrPromo(CompanyProfile $company): CompanySubscription
    {
        $existing = $this->subscriptionFor($company);
        if ($existing) {
            return $existing;
        }

        $trialEnds = $this->isFreePromoActive()
            ? $this->freeUntil()->copy()->setTimezone(config('app.timezone'))
            : now()->addDays((int) config('plans.trial_days', 14));

        return CompanySubscription::create([
            'company_profile_id' => $company->id,
            'plan_slug' => 'growth',
            'billing_cycle' => 'monthly',
            'status' => 'trialing',
            'trial_ends_at' => $trialEnds,
        ]);
    }

    /** Effective tier key: 'all' during promo or active trial, else active paid plan, else 'starter' grace. */
    public function effectiveAccess(CompanyProfile $company, ?Carbon $at = null): array
    {
        if ($this->isFreePromoActive($at)) {
            return ['mode' => 'free_promo', 'plan_slug' => 'custom', 'label' => 'Free Launch Access', 'until' => $this->freeUntil()];
        }

        $sub = $this->subscriptionFor($company);
        if ($sub && $sub->status === 'trialing' && $sub->trial_ends_at && ($at ? $at->copy() : now())->lt($sub->trial_ends_at)) {
            return ['mode' => 'trial', 'plan_slug' => 'custom', 'label' => '14-Day Free Trial', 'until' => $sub->trial_ends_at];
        }

        if ($sub && $sub->status === 'active' && (! $sub->current_period_end || ($at ? $at->copy() : now())->lte($sub->current_period_end->endOfDay()))) {
            return ['mode' => 'paid', 'plan_slug' => $sub->plan_slug, 'label' => $sub->planName(), 'until' => $sub->current_period_end];
        }

        return ['mode' => 'locked_starter', 'plan_slug' => 'starter', 'label' => 'Starter (Unpaid)', 'until' => null];
    }

    public function hasFeature(?CompanyProfile $company, string $feature, ?Carbon $at = null): bool
    {
        if (! $company) {
            return false;
        }

        if ($this->isFreePromoActive($at)) {
            return true;
        }

        $access = $this->effectiveAccess($company, $at);
        if ($access['mode'] === 'trial') {
            return true;
        }

        $features = config("plans.plans.{$access['plan_slug']}.features", []);

        return in_array($feature, $features, true);
    }

    public function activeStaffCount(CompanyProfile $company): int
    {
        return Employee::withoutGlobalScopes()
            ->where('company_profile_id', $company->id)
            ->where('status', 'active')
            ->count();
    }

    /**
     * Calculates exact ZMW billing (monthly or annual = 10x monthly) with no forced upgrades.
     *
     * @return array{plan_slug: string, billing_cycle: string, base_amount: float, active_staff: int, included_staff: int|null, extra_staff: int, extra_rate: float, extra_staff_amount: float, discount_pct: int, discount_amount: float, total_amount: float}
     */
    public function calculateBill(CompanyProfile $company, string $planSlug, string $cycle = 'monthly'): array
    {
        $sub = $this->subscriptionFor($company);
        $plan = config("plans.plans.{$planSlug}", config('plans.plans.starter'));
        $isAnnual = $cycle === 'annual';
        $multiplier = $isAnnual ? 10 : 1; // Annual = pay 10 months, get 12 months.

        $monthlyBase = ($planSlug === 'custom' && $sub?->custom_monthly_price !== null)
            ? (float) $sub->custom_monthly_price
            : (float) ($plan['monthly_price'] ?? 0);

        $baseAmount = round($monthlyBase * $multiplier, 2);

        $includedStaff = ($planSlug === 'custom' && $sub?->custom_included_staff !== null)
            ? (int) $sub->custom_included_staff
            : ($plan['included_staff'] !== null ? (int) $plan['included_staff'] : null);

        $extraRate = ($planSlug === 'custom' && $sub?->custom_extra_staff_rate !== null)
            ? (float) $sub->custom_extra_staff_rate
            : (float) ($plan['extra_staff_rate'] ?? 0);

        $activeStaff = $this->activeStaffCount($company);
        $extraStaff = $includedStaff !== null ? max(0, $activeStaff - $includedStaff) : 0;
        $extraAmount = round($extraStaff * $extraRate * ($isAnnual ? 12 : 1), 2);

        $discountPct = max(0, min(100, (int) ($sub?->bureau_discount_pct ?? 0)));
        if (filled($company->referral_code)) {
            $promo = \App\Models\PromoCode::query()
                ->where('code', strtoupper((string) $company->referral_code))
                ->where('is_active', true)
                ->first();
            if ($promo && ! $promo->isExpired()) {
                $discountPct = max($discountPct, min(100, (int) $promo->discount_pct));
            }
        }
        $subtotal = $baseAmount + $extraAmount;
        $discountAmount = round($subtotal * ($discountPct / 100), 2);
        $total = max(0, round($subtotal - $discountAmount, 2));

        return [
            'plan_slug' => $planSlug,
            'billing_cycle' => $cycle,
            'base_amount' => $baseAmount,
            'active_staff' => $activeStaff,
            'included_staff' => $includedStaff,
            'extra_staff' => $extraStaff,
            'extra_rate' => $extraRate,
            'extra_staff_amount' => $extraAmount,
            'discount_pct' => $discountPct,
            'discount_amount' => $discountAmount,
            'total_amount' => $total,
        ];
    }

    /** Marks an invoice paid and activates its plan (Super Admin verification or a confirmed Lenco payment). */
    public function markInvoicePaid(SubscriptionInvoice $invoice, array $attributes = []): void
    {
        $invoice->forceFill(array_merge(['status' => 'paid', 'paid_at' => now()], $attributes))->save();

        \App\Models\CompanySubscription::updateOrCreate(
            ['company_profile_id' => $invoice->company_profile_id],
            [
                'plan_slug' => $invoice->plan_slug,
                'billing_cycle' => $invoice->billing_cycle,
                'status' => 'active',
                'current_period_start' => $invoice->period_start,
                'current_period_end' => $invoice->period_end,
            ],
        );
    }

    public function createInvoice(CompanyProfile $company, string $planSlug, string $cycle = 'monthly', string $paymentMethod = 'mtn_momo'): SubscriptionInvoice
    {
        $sub = $this->ensureTrialOrPromo($company);
        $bill = $this->calculateBill($company, $planSlug, $cycle);
        $start = now()->startOfDay();
        $end = $cycle === 'annual' ? $start->copy()->addYear()->subDay() : $start->copy()->addMonth()->subDay();

        return SubscriptionInvoice::create([
            'invoice_no' => 'ZS-'.now()->format('Ym').'-'.strtoupper(Str::random(5)),
            'company_profile_id' => $company->id,
            'company_subscription_id' => $sub->id,
            'plan_slug' => $planSlug,
            'billing_cycle' => $cycle,
            'period_start' => $start->toDateString(),
            'period_end' => $end->toDateString(),
            'base_amount' => $bill['base_amount'],
            'active_staff_count' => $bill['active_staff'],
            'extra_staff_count' => $bill['extra_staff'],
            'extra_staff_amount' => $bill['extra_staff_amount'],
            'addon_amount' => 0,
            'discount_amount' => $bill['discount_amount'],
            'total_amount' => $bill['total_amount'],
            'payment_method' => $paymentMethod,
            'status' => 'unpaid',
        ]);
    }
}
