<?php

namespace Modules\Restaurant\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Company as BaseCompany;
use App\Models\Domain as BaseDomain;
use Modules\Restaurant\Mail\VerificationCodeMail;
use Modules\Restaurant\Models\Company;
use Modules\Restaurant\Models\User;
use Modules\Restaurant\Support\EmailCode;
use Modules\Restaurant\Support\RestaurantSignup;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Public sign-up flow served on a host without a workspace. The owner first verifies their
 * email with a 6-digit code on the form; only then is the new tenant created (Company +
 * default Branch + Domain + Owner role + owner User, plus a starter menu, Table 1–4 and
 * kitchen columns), so the restaurant is live at once.
 */
class CompanyRegistrationController extends Controller
{
    /** Session keys: the pending code (hash, email, expiry, wrong tries) and the email it verified. */
    private const OTP = 'restaurant_otp';
    private const VERIFIED_EMAIL = 'restaurant_otp_verified_email';

    public function create(Request $request): View
    {
        return view('restaurant::admin.theme_one.auth.register', [
            'host'          => $request->getHost(),
            'verifiedEmail' => session(self::VERIFIED_EMAIL),
        ]);
    }

    public function sendOtp(Request $request): JsonResponse
    {
        $stale = $this->unfinishedSignup($this->claimableDomain($request));

        $data = $request->validate([
            'owner_email' => $this->emailRules($stale),
            'owner_name'  => 'nullable|string|max:255',
        ], $this->messages());

        $email = $data['owner_email'];
        $code  = (string) random_int(100000, 999999);

        session([self::OTP => [
            'hash'       => Hash::make($code),
            'email'      => $email,
            'expires_at' => now()->addMinutes(EmailCode::TTL_MINUTES)->timestamp,
            'attempts'   => 0,
        ]]);
        session()->forget(self::VERIFIED_EMAIL);

        try {
            // The owner has no account yet: an unsaved user carries the name and address for the email.
            $owner = new User(['name' => ($data['owner_name'] ?? null) ?: 'there', 'email' => $email]);
            Mail::to($email)->send(new VerificationCodeMail($owner, $code));
        } catch (\Throwable $e) {
            session()->forget(self::OTP);
            Log::error('Restaurant sign-up code email failed', ['email' => $email, 'error' => $e->getMessage()]);

            return response()->json(['message' => 'We could not send the email. Please check the address and try again.'], 500);
        }

        return response()->json(['message' => "A 6-digit code has been sent to {$email}"]);
    }

    public function verifyOtp(Request $request): JsonResponse
    {
        $data = $request->validate([
            'owner_email' => 'required|email',
            'otp'         => 'required|digits:6',
        ], [
            'otp.required' => 'Enter the 6-digit code from the email.',
            'otp.digits'   => 'Enter the 6-digit code from the email.',
        ]);

        $otp = session(self::OTP);

        $error = match (true) {
            ! $otp                                        => 'No code found. Please request a new code.',
            now()->timestamp > $otp['expires_at']         => 'The code has expired. Please request a new code.',
            $data['owner_email'] !== $otp['email']        => 'This email does not match the one the code was sent to.',
            $otp['attempts'] >= EmailCode::MAX_ATTEMPTS   => 'Too many wrong tries. Please request a new code.',
            default                                       => null,
        };

        if (! $error && ! Hash::check($data['otp'], $otp['hash'])) {
            $otp['attempts']++;
            session([self::OTP => $otp]);
            $error = 'Incorrect code. Please try again.';
        }

        if ($error) {
            return response()->json(['message' => $error], 422);
        }

        session()->forget(self::OTP);
        session([self::VERIFIED_EMAIL => $data['owner_email']]);

        return response()->json(['message' => 'Email verified.']);
    }

    public function store(Request $request): RedirectResponse
    {
        $domain   = $request->getHost();
        $existing = $this->claimableDomain($request);
        $stale    = $this->unfinishedSignup($existing);

        $data = $request->validate([
            'company_name' => 'required|string|max:255',
            'theme_color'  => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'owner_name'   => 'required|string|max:255',
            'owner_email'  => $this->emailRules($stale),
            'password'     => 'required|string|min:8|confirmed',
        ], $this->messages());

        if (session(self::VERIFIED_EMAIL) !== $data['owner_email']) {
            throw ValidationException::withMessages(['owner_email' => 'Please verify this email address with the code we send you.']);
        }

        // An older sign-up here that was never finished, or a domain row left without a company: start over cleanly.
        $stale ? Company::find($stale->id)->purgeUnverified() : $existing?->delete();

        // Company + domain (common database) first, then the restaurant data (restaurant database).
        $owner = RestaurantSignup::create($data, $domain);

        Auth::guard('web')->login($owner);
        $request->session()->regenerate();
        session()->forget([self::OTP, self::VERIFIED_EMAIL]);

        // A path, not a route name: sign-up runs before the host is a restaurant domain, when only the
        // sign-up routes are loaded (Modules\Restaurant\Providers\RouteServiceProvider).
        return redirect('/admin/dashboard')->with('status', 'Your restaurant is ready — welcome aboard!');
    }

    /**
     * This host's domain row, if any. Stops when a live workspace already uses the host
     * (restaurants and shops share the domains table).
     */
    private function claimableDomain(Request $request): ?BaseDomain
    {
        $host     = $request->getHost();
        $existing = BaseDomain::with('company')->where('domain', $host)->first();
        $company  = $existing?->company;

        if ($company && ($company->isVerified() || $company->company_type !== BaseCompany::TYPE_RESTAURANT)) {
            throw ValidationException::withMessages(['company_name' => "A workspace already exists for {$host}."]);
        }

        return $existing;
    }

    /** A restaurant created here whose owner never verified the email; a new sign-up replaces it. */
    private function unfinishedSignup(?BaseDomain $domain): ?BaseCompany
    {
        return $domain?->company;
    }

    /** The email must be unused, except by the unfinished sign-up that is about to be replaced. */
    private function emailRules(?BaseCompany $stale): array
    {
        return [
            'required', 'email', 'max:255',
            Rule::unique('companies', 'email')->ignore($stale?->id),
            Rule::unique('restaurant.users', 'email')->where(fn ($query) => $stale
                ? $query->where(fn ($q) => $q->whereNull('company_id')->orWhere('company_id', '!=', $stale->id))
                : $query),
        ];
    }

    private function messages(): array
    {
        return [
            'owner_email.required' => 'Enter your email first.',
            'owner_email.email'    => 'Enter a valid email address.',
            'owner_email.unique'   => 'This email is already used by another workspace.',
        ];
    }
}
