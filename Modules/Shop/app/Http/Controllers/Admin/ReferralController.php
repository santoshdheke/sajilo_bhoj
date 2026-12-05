<?php

namespace Modules\Shop\Http\Controllers\Admin;

use App\Billing\Billing;
use App\Billing\ReferralEarnings;
use App\Http\Controllers\Controller;
use App\Models\Billing\EarningTransaction;
use App\Models\Billing\WithdrawalRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Modules\Shop\Models\Company;
use Modules\Shop\Models\ShopSetting;
use Modules\Shop\Support\ShopSignup;
use Modules\Shop\Support\ShopTenancy;

/**
 * Refer & Earn for shops: add client shops and earn a bonus (billing.referral_bonus_percent) every time
 * one of them tops up. Bonuses collect as earnings; the owner moves them into the plan balance or
 * withdraws them (App\Billing\ReferralEarnings). Owner only.
 */
class ReferralController extends Controller
{
    public function index(Request $request): View
    {
        $company = $this->company();

        $clients = Company::where('referred_by_company_id', $company->id)
            ->with(['domains' => fn ($q) => $q->orderByDesc('is_primary')])
            ->latest('id')
            ->paginate(10);

        $earned = EarningTransaction::where('company_id', $company->id)->where('type', 'bonus')
            ->selectRaw('source_company_id, SUM(amount) AS total, COUNT(*) AS payments')
            ->groupBy('source_company_id')
            ->get()
            ->keyBy('source_company_id');

        $withdrawals = WithdrawalRequest::where('company_id', $company->id);

        return view('shop::admin.theme_one.subscription.referrals', [
            'company'      => Company::find($company->id), // fresh earnings
            'clients'      => $clients,
            'clientSubs'   => $clients->getCollection()->mapWithKeys(fn ($c) => [$c->id => Billing::current($c)]),
            'earned'       => $earned,
            'totalEarned'  => (float) $earned->sum('total'),
            'pendingOut'   => (float) (clone $withdrawals)->where('status', 'pending')->sum('amount'),
            'withdrawn'    => (float) (clone $withdrawals)->where('status', 'paid')->sum('amount'),
            'history'      => EarningTransaction::with(['source', 'withdrawal'])->where('company_id', $company->id)->latest('id')->limit(10)->get(),
            'clientCount'  => $clients->total(),
            'payingCount'  => $earned->whereNotNull('source_company_id')->count(),
            'percent'      => Billing::referralPercent(),
            'minWithdraw'  => ReferralEarnings::minWithdrawal(),
            'methods'      => WithdrawalRequest::METHODS,
            // New clients start with your own brand colour (they can change it later).
            'ownColor'     => '#' . ShopSetting::current()->brand()['primary'],
            'domainSuffix' => $this->domainSuffix($request->getHost()),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->company();
        $request->merge(['domain' => Str::lower(trim((string) $request->input('domain'), " \t\n\r\0\x0B/"))]);
        $request->merge(['domain' => preg_replace('#^https?://#', '', $request->input('domain'))]);

        $data = $request->validate([
            'shop_name'    => 'required|string|max:255',
            'domain'       => ['required', 'string', 'max:253', 'regex:/^(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z0-9][a-z0-9-]{0,61}[a-z0-9]$/', 'unique:domains,domain'],
            'theme_color'  => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'owner_name'   => 'required|string|max:255',
            'email'        => 'required|email|max:255|unique:companies,email|unique:shop.users,email',
            'phone_number' => ['required', 'regex:/^[0-9]{10}$/'],
            'password'     => 'required|string|min:8|confirmed',
        ], [
            'domain.regex'       => 'Enter a web address like newshop.example.com (no http:// or slashes).',
            'domain.unique'      => 'This web address is already used by another workspace.',
            'email.unique'       => 'This email is already used by another workspace.',
            'phone_number.regex' => 'Enter a 10-digit phone number.',
        ], ['shop_name' => 'shop name', 'domain' => 'web address']);

        ShopSignup::create($data, $data['domain'], ShopTenancy::company());

        return redirect()->route('shop.admin.subscription.referrals.index')
            ->with('success', "{$data['shop_name']} is ready. Its owner can sign in at {$data['domain']}/admin/login with {$data['email']}.");
    }

    /** Move earnings into the plan balance. */
    public function moveToBalance(Request $request): RedirectResponse
    {
        $company = $this->company();
        $data = $request->validateWithBag('toBalance', ['amount' => 'required|numeric|min:1']);

        try {
            ReferralEarnings::moveToBalance($company, round((float) $data['amount'], 2), $request->user('shop')->name);
        } catch (ValidationException $e) {
            throw $e->errorBag('toBalance');
        }

        return redirect()->route('shop.admin.subscription.referrals.index')
            ->with('success', 'Nrs ' . number_format((float) $data['amount'], 2) . ' added to your plan balance.');
    }

    /** Ask the SajiloBhoj team to pay out earnings to eSewa / Khalti / bank. */
    public function withdraw(Request $request): RedirectResponse
    {
        $company = $this->company();
        $bank    = $request->input('method') === 'bank';

        $data = $request->validateWithBag('withdraw', [
            'amount'         => 'required|numeric|min:' . ReferralEarnings::minWithdrawal(),
            'method'         => 'required|in:' . implode(',', array_keys(WithdrawalRequest::METHODS)),
            'account_name'   => 'required|string|max:120',
            'account_number' => ['required', 'string', 'max:40', $bank ? 'regex:/^[0-9A-Za-z\- ]+$/' : 'regex:/^9[678][0-9]{8}$/'],
            'bank_name'      => 'required_if:method,bank|nullable|string|max:120',
        ], [
            'amount.min'            => 'You can withdraw at least Nrs ' . number_format(ReferralEarnings::minWithdrawal()) . ' at a time.',
            'account_number.regex'  => $bank ? 'Enter the bank account number.' : 'Enter the 10-digit mobile number of the eSewa / Khalti account.',
            'bank_name.required_if' => 'Enter the bank name.',
        ], ['account_number' => $bank ? 'account number' : 'eSewa / Khalti ID']);

        try {
            $withdrawal = ReferralEarnings::requestWithdrawal($company, $data, $request->user('shop')->id);
        } catch (ValidationException $e) {
            throw $e->errorBag('withdraw');
        }

        $text = "Refer & Earn withdrawal #{$withdrawal->id}\n"
            . "Company: {$company->name} (#{$company->id}, shop)\n"
            . 'Amount: Nrs ' . number_format((float) $withdrawal->amount, 2) . "\n"
            . "Pay to: {$withdrawal->destination()} ({$withdrawal->account_name})\n\n"
            . "After paying: php artisan referrals:withdrawals --paid={$withdrawal->id} --reference=<transaction id>";
        Log::info($text);
        if ($to = config('billing.payout_notify_email')) {
            try {
                Mail::raw($text, fn ($m) => $m->to($to)->subject("Withdrawal request #{$withdrawal->id} — {$company->name}"));
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return redirect()->route('shop.admin.subscription.referrals.index')
            ->with('success', 'Withdrawal of Nrs ' . number_format((float) $withdrawal->amount, 2) . ' requested to ' . $withdrawal->destination()
                . '. The SajiloBhoj team will send it soon.');
    }

    /** ".example.com" from "first.example.com", to suggest a client address on the same domain. */
    private function domainSuffix(string $host): ?string
    {
        $parts = explode('.', $host);

        return count($parts) > 2 ? '.' . implode('.', array_slice($parts, 1)) : null;
    }

    private function company(): Company
    {
        abort_unless(request()->user('shop')?->isOwner(), 403, 'Only the shop owner can use Refer & Earn.');

        return ShopTenancy::company();
    }
}
