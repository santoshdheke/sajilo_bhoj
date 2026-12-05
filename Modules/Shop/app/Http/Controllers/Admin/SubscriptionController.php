<?php

namespace Modules\Shop\Http\Controllers\Admin;

use App\Billing\Billing;
use App\Billing\Payments\Esewa;
use App\Billing\Payments\Khalti;
use App\Billing\Payments\Topups;
use App\Http\Controllers\Controller;
use App\Models\Billing\TopupPayment;
use App\Models\Billing\WalletTransaction;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\Shop\Models\Company;
use Modules\Shop\Models\Plan;
use Modules\Shop\Support\ShopTenancy;

/**
 * Shop plan, prepaid balance and Khalti / eSewa top-ups (same engine as restaurants: App\Billing).
 * Owner only. These pages stay open when the subscription has run out — that's how it starts again.
 */
class SubscriptionController extends Controller
{
    public function choose(): View
    {
        $company = $this->company();
        $current = Billing::current($company);

        return view('shop::admin.theme_one.subscription.choose', [
            'plans'    => Plan::where('is_active', true)->orderBy('sort_order')->get(),
            // Onboarding (first plan) offers the free trial; later visits are a plan change.
            'changing' => Billing::hasHadPlan($company),
            'current'  => $current && $current->status !== 'cancelled' ? $current : null,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data    = $request->validate(['plan_id' => 'required|integer']);
        $plan    = Plan::where('is_active', true)->findOrFail($data['plan_id']);
        $company = $this->company();
        $current = Billing::current($company);

        if ($current && $current->plan_id === $plan->id && in_array($current->status, ['trialing', 'active'], true)) {
            return redirect()->route('shop.admin.dashboard.index')->with('success', "You're already on the {$plan->name} plan.");
        }

        $sub = Billing::choosePlan($company, $plan);

        if ($sub->isExpired()) {
            return redirect()->route('shop.admin.subscription.topup')
                ->with('success', "You're on the {$plan->name} plan. Top up your balance to start it.");
        }

        return redirect()->route('shop.admin.dashboard.index')
            ->with('success', $sub->isTrialing()
                ? "You're on the {$plan->name} plan — {$sub->trialDaysLeft()} days free."
                : "You're on the {$plan->name} plan.");
    }

    /** Balance, rate, top-up form and history. */
    public function topup(Request $request): View
    {
        $company = $this->company();
        $sub     = Billing::settle($company);
        $sub     = $sub ? Billing::current($company) : null; // with this shop's plan
        $company = Company::find($company->id);               // fresh balance
        $history = WalletTransaction::where('company_id', $company->id)->latest('id');

        return view('shop::admin.theme_one.subscription.topup', [
            'company'      => $company,
            'sub'          => $sub,
            'plan'         => $sub?->plan,
            'runway'       => Billing::runwayDays($company, $sub?->plan),
            'transactions' => $request->boolean('all') ? $history->paginate(20)->withQueryString() : $history->limit(5)->get(),
            'showAll'      => $request->boolean('all'),
            'gateways'     => Topups::available(),
            'min'          => config('billing.min_topup'),
            'max'          => config('billing.max_topup'),
        ]);
    }

    /** Start a top-up: create the payment record and send the person to Khalti or eSewa. */
    public function storeTopup(Request $request)
    {
        $data = $request->validate([
            'amount'  => ['required', 'numeric', 'min:' . config('billing.min_topup'), 'max:' . config('billing.max_topup')],
            'gateway' => ['required', 'in:' . implode(',', array_keys(Topups::available()) ?: ['none'])],
        ], ['gateway.required' => 'Choose Khalti or eSewa.', 'gateway.in' => 'Choose Khalti or eSewa.']);

        $user    = $request->user('shop');
        $payment = Topups::start($this->company(), $data['gateway'], (float) $data['amount'], $user->id);

        if ($payment->gateway === 'esewa') {
            return view('shop::admin.theme_one.subscription.esewa-redirect', [
                'action' => config('billing.esewa.form_url'),
                'fields' => Esewa::formFields($payment,
                    route('shop.admin.subscription.topup.esewa.success'),
                    route('shop.admin.subscription.topup.esewa.failure', ['ref' => $payment->reference])),
            ]);
        }

        try {
            $url = Khalti::initiate($payment, route('shop.admin.subscription.topup.khalti.return'), url('/'), [
                'name'  => $user->name,
                'email' => $user->email,
                'phone' => $user->phone_number,
            ]);
        } catch (\Throwable $e) {
            report($e);

            return back()->withInput()->withErrors(['gateway' => $e instanceof \RuntimeException ? $e->getMessage() : 'Could not reach Khalti. Please try again.']);
        }

        return redirect()->away($url);
    }

    /** Khalti sends the person back here; the payment is verified with Khalti's lookup API. */
    public function khaltiReturn(Request $request): RedirectResponse
    {
        $payment = $this->payment('khalti', 'gateway_token', (string) $request->query('pidx'));
        if (! $payment) {
            return $this->result('error', 'We couldn’t find that payment.');
        }

        $lookup = Khalti::lookup($payment->gateway_token);
        $status = $lookup['status'] ?? null;

        if ($status === 'Completed' && (int) ($lookup['total_amount'] ?? 0) === (int) round($payment->amount * 100)) {
            Topups::complete($payment, $lookup['transaction_id'] ?? null, $lookup);

            return $this->result('success', 'Payment received — Nrs ' . number_format((float) $payment->amount, 2) . ' added to your balance.');
        }
        // Still processing, or Khalti couldn't be reached: keep it pending, nothing is lost by checking again.
        if ($status === null || in_array($status, ['Pending', 'Initiated'], true)) {
            return $this->result('error', 'Khalti hasn’t confirmed the payment yet. Refresh this page in a minute.');
        }

        Topups::fail($payment, $status === 'User canceled' ? 'cancelled' : 'failed', $lookup);

        return $this->result('error', $status === 'User canceled' ? 'Payment cancelled. No money was taken.' : 'Payment was not completed. No balance was added.');
    }

    /** eSewa success: check the signed data, then confirm with eSewa's status API. */
    public function esewaSuccess(Request $request): RedirectResponse
    {
        $data    = Esewa::decode($request->query('data'));
        $payment = $data ? $this->payment('esewa', 'reference', (string) ($data['transaction_uuid'] ?? '')) : null;
        if (! $payment) {
            return $this->result('error', 'We couldn’t verify that eSewa payment.');
        }

        $check = Esewa::status($payment);
        if (($data['status'] ?? null) === 'COMPLETE' && ($check['status'] ?? null) === 'COMPLETE'
            && abs((float) ($check['total_amount'] ?? 0) - (float) $payment->amount) < 0.01) {
            Topups::complete($payment, $check['ref_id'] ?? ($data['transaction_code'] ?? null), ['callback' => $data, 'status' => $check]);

            return $this->result('success', 'Payment received — Nrs ' . number_format((float) $payment->amount, 2) . ' added to your balance.');
        }

        Topups::fail($payment, 'failed', ['callback' => $data, 'status' => $check]);

        return $this->result('error', 'eSewa did not confirm the payment. No balance was added.');
    }

    public function esewaFailure(Request $request): RedirectResponse
    {
        if ($payment = $this->payment('esewa', 'reference', (string) $request->query('ref'))) {
            Topups::fail($payment, 'cancelled');
        }

        return $this->result('error', 'Payment cancelled. No money was taken.');
    }

    /** A payment of this shop only (gateway callbacks carry ids from the browser). */
    private function payment(string $gateway, string $column, string $value): ?TopupPayment
    {
        return $value === '' ? null : TopupPayment::where('company_id', $this->company()->id)
            ->where('gateway', $gateway)->where($column, $value)->first();
    }

    private function result(string $type, string $message): RedirectResponse
    {
        return redirect()->route('shop.admin.subscription.topup')->with($type, $message);
    }

    private function company(): Company
    {
        abort_unless(request()->user('shop')?->isOwner(), 403, 'Only the shop owner can manage the plan and balance.');

        return ShopTenancy::company();
    }
}
