<?php

namespace App\Billing;

use App\Models\Company;
use App\Models\Billing\Plan;
use App\Models\Billing\Subscription;
use App\Models\Billing\WalletTransaction;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Prepaid subscriptions, shared by every company type (restaurant, shop).
 *
 * - First plan (onboarding): free trial (plan.trial_days). No charges while it runs.
 * - Changing plan later never gives a trial, and ends a trial that is still running.
 * - After the trial: the plan's hourly rate (monthly price / 720 h) is taken from the company balance.
 *   Charges are booked per whole hour, so the history stays short and readable.
 * - The balance may go below zero down to -billing.credit_limit (a small credit).
 *   Past that the subscription becomes "expired" (admin asks for a top-up,
 *   website shows "coming soon"). A top-up starts it again from that moment.
 */
class Billing
{
    /** Bring the company's subscription up to date: end a finished trial, take what's owed. */
    public static function settle(Company $company): ?Subscription
    {
        return DB::transaction(function () use ($company) {
            $company = Company::lockForUpdate()->find($company->id);
            $sub = Subscription::withoutGlobalScope('company')->with('plan')
                ->where('company_id', $company->id)->latest('id')->lockForUpdate()->first();

            if (! $sub || in_array($sub->status, ['cancelled', 'expired'], true) || $sub->isTrialing()) {
                return $sub;
            }

            // Trial just ended: billing starts at the end of the trial.
            if ($sub->status === 'trialing') {
                $sub->status = 'active';
                $sub->last_charged_at = $sub->trial_ends_at;
            }

            $from  = $sub->last_charged_at ?? $sub->starts_at ?? now();
            $hours = (int) floor($from->diffInMinutes(now()) / 60);
            $rate  = $sub->plan->hourlyRate();

            if ($hours > 0 && $rate > 0) {
                $affordable = max(0, (int) floor(self::spendable($company) / $rate));
                $paidHours  = min($hours, $affordable);

                if ($paidHours > 0) {
                    $amount = round($paidHours * $rate, 2);
                    $company->balance = round((float) $company->balance - $amount, 2);
                    $company->save();
                    $sub->last_charged_at = $from->copy()->addHours($paidHours);
                    self::log($company, 'charge', $amount, "{$sub->plan->name} plan · {$paidHours} h");
                }
                if ($paidHours < $hours) {
                    $sub->status = 'expired';
                    $sub->ends_at = $sub->last_charged_at ?? $from;
                }
            }

            $sub->save();
            $company->unsetRelation('current_subscription');

            return $sub;
        });
    }

    /** settle(), at most once a minute per company (it runs on admin and website requests). */
    public static function settleSoon(Company $company): ?Subscription
    {
        if (\Illuminate\Support\Facades\Cache::add("billing-settled:{$company->id}", 1, 60)) {
            self::settle($company);
            $company->unsetRelation('current_subscription');
        }

        // A module's company model may cache its own subscription (e.g. Restaurant Company::currentSubscription()).
        return method_exists($company, 'currentSubscription') ? $company->currentSubscription() : self::current($company);
    }

    /** The company's latest subscription, with its plan. */
    public static function current(Company $company): ?Subscription
    {
        return Subscription::with('plan')->where('company_id', $company->id)->latest('id')->first();
    }

    /** Add money to the balance; an expired subscription starts running again right away. */
    public static function topUp(Company $company, float $amount, string $note = 'Top-up', string $type = 'topup', ?int $sourceCompanyId = null): void
    {
        DB::transaction(function () use ($company, $amount, $note, $type, $sourceCompanyId) {
            $company = Company::lockForUpdate()->find($company->id);
            $company->balance = round((float) $company->balance + $amount, 2);
            $company->save();
            self::log($company, $type, $amount, $note, $sourceCompanyId);

            $sub = Subscription::withoutGlobalScope('company')->with('plan')
                ->where('company_id', $company->id)->latest('id')->first();
            if ($sub?->isExpired() && self::spendable($company) >= $sub->plan->hourlyRate()) {
                $sub->update(['status' => 'active', 'last_charged_at' => now(), 'ends_at' => null]);
            }
        });
    }

    /** Bonus percentage a company earns on its clients' top-ups (0 = Refer & Earn is off). */
    public static function referralPercent(): float
    {
        return max(0, (float) config('billing.referral_bonus_percent', 0));
    }

    /**
     * Refer & Earn: a client paid $paid, so the company that added it gets its percentage as a bonus
     * in its earnings wallet (it then chooses: move to plan balance, or withdraw — see ReferralEarnings).
     * Returns the bonus amount (0 when there is no referrer or the bonus is off).
     */
    public static function referralBonus(Company $client, float $paid): float
    {
        $bonus = round($paid * self::referralPercent() / 100, 2);
        $referrer = $client->referred_by_company_id ? Company::find($client->referred_by_company_id) : null;

        if (! $referrer || $bonus <= 0) {
            return 0;
        }

        ReferralEarnings::credit($referrer, $bonus, $client,
            "{$client->name} paid Nrs " . number_format($paid, 2) . ' · ' . rtrim(rtrim(number_format(self::referralPercent(), 2), '0'), '.') . '%');

        return $bonus;
    }

    /**
     * Choose or change plan. Only a company's very first plan gets the free trial.
     * Changing plan ends any running trial, settles the old plan up to now
     * and bills the new one from the balance (plus credit) from now.
     */
    public static function choosePlan(Company $company, Plan $plan): Subscription
    {
        $current = self::settle($company);

        return DB::transaction(function () use ($company, $plan, $current) {
            $trial = ! self::hasHadPlan($company) && $plan->trial_days > 0;

            if ($current && ! in_array($current->status, ['cancelled', 'expired'], true)) {
                $current->update([
                    'status'        => 'cancelled',
                    'ends_at'       => now(),
                    // A trial cut short by the change ends now.
                    'trial_ends_at' => $current->isTrialing() ? now() : $current->trial_ends_at,
                ]);
            }

            $company = Company::find($company->id);

            return Subscription::create([
                'company_id'      => $company->id,
                'plan_id'         => $plan->id,
                'status'          => $trial ? 'trialing' : (self::spendable($company) >= $plan->hourlyRate() ? 'active' : 'expired'),
                'trial_ends_at'   => $trial ? now()->addDays($plan->trial_days) : null,
                'starts_at'       => now(),
                'last_charged_at' => $trial ? null : now(),
            ]);
        });
    }

    /** Has the company picked a plan before? (Then no more free trials.) */
    public static function hasHadPlan(Company $company): bool
    {
        return Subscription::withoutGlobalScope('company')->where('company_id', $company->id)->exists();
    }

    /** Credit allowed below a zero balance (Nrs). */
    public static function creditLimit(): float
    {
        return (float) config('billing.credit_limit', 0);
    }

    /** What can still be spent: balance plus the credit allowance. */
    public static function spendable(Company $company): float
    {
        return (float) $company->balance + self::creditLimit();
    }

    /** About how long the balance lasts on this plan (null = no hourly cost). */
    public static function runwayDays(Company $company, ?Plan $plan): ?float
    {
        $rate = $plan?->hourlyRate();

        return $rate > 0 ? max(0, self::spendable($company)) / $rate / 24 : null;
    }

    private static function log(Company $company, string $type, float $amount, string $note, ?int $sourceCompanyId = null): void
    {
        WalletTransaction::withoutGlobalScopes()->create([
            'company_id'        => $company->id,
            'type'              => $type,
            'source_company_id' => $sourceCompanyId,
            'amount'            => $amount,
            'balance_after'     => $company->balance,
            'note'              => $note,
        ]);
    }
}
