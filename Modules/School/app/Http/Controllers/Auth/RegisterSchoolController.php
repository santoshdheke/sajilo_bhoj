<?php

namespace Modules\School\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Domain;
use App\Support\Workspace;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Modules\School\Http\Requests\Auth\RegisterSchoolRequest;
use Modules\School\Mail\SchoolVerificationCodeMail;
use Modules\School\Services\Registration\SchoolRegistrationService;
use Throwable;

/**
 * School sign-up on a host nobody owns yet (linked from the 410 "create your workspace" page).
 * The school's domain is the host being visited, never a form field. The administrator first
 * verifies their email with a 6-digit code on the form; only then is the school created.
 */
class RegisterSchoolController extends Controller
{
    private const CODE_MINUTES = 15;
    private const MAX_ATTEMPTS = 5;

    /** Session keys: the pending code (hash, email, expiry, wrong tries) and the email it verified. */
    private const OTP = 'school_otp';
    private const VERIFIED_EMAIL = 'school_otp_verified_email';

    public function __construct(private readonly SchoolRegistrationService $registration) {}

    public function create(Request $request): View|RedirectResponse
    {
        if (Workspace::company()) {
            return redirect('/');
        }

        return view('school::auth.register', [
            'domain' => $request->getHost(),
            'verifiedEmail' => session(self::VERIFIED_EMAIL),
        ]);
    }

    public function sendOtp(Request $request): JsonResponse
    {
        $this->claimableDomain($request->getHost());

        $data = $request->validate([
            'admin_email' => RegisterSchoolRequest::emailRules(),
            'admin_name' => ['nullable', 'string', 'max:255'],
        ], RegisterSchoolRequest::emailMessages());

        $email = $data['admin_email'];
        $code = (string) random_int(100000, 999999);

        session([self::OTP => [
            'hash' => Hash::make($code),
            'email' => $email,
            'expires_at' => now()->addMinutes(self::CODE_MINUTES)->timestamp,
            'attempts' => 0,
        ]]);
        session()->forget(self::VERIFIED_EMAIL);

        try {
            Mail::to($email)->send(new SchoolVerificationCodeMail($code, self::CODE_MINUTES, ($data['admin_name'] ?? null) ?: 'there'));
        } catch (Throwable $e) {
            session()->forget(self::OTP);
            Log::error('School sign-up code email failed', ['email' => $email, 'error' => $e->getMessage()]);

            return response()->json(['message' => 'We could not send the email. Please check the address and try again.'], 500);
        }

        return response()->json(['message' => "A 6-digit code has been sent to {$email}"]);
    }

    public function verifyOtp(Request $request): JsonResponse
    {
        $data = $request->validate([
            'admin_email' => ['required', 'email'],
            'otp' => ['required', 'digits:6'],
        ], [
            'otp.required' => 'Enter the 6-digit code from the email.',
            'otp.digits' => 'Enter the 6-digit code from the email.',
        ]);

        $otp = session(self::OTP);

        $error = match (true) {
            ! $otp => 'No code found. Please request a new code.',
            now()->timestamp > $otp['expires_at'] => 'The code has expired. Please request a new code.',
            $data['admin_email'] !== $otp['email'] => 'This email does not match the one the code was sent to.',
            $otp['attempts'] >= self::MAX_ATTEMPTS => 'Too many wrong tries. Please request a new code.',
            default => null,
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
        session([self::VERIFIED_EMAIL => $data['admin_email']]);

        return response()->json(['message' => 'Email verified.']);
    }

    public function store(RegisterSchoolRequest $request): RedirectResponse
    {
        $host = $request->getHost();

        $existing = $this->claimableDomain($host);

        if (session(self::VERIFIED_EMAIL) !== $request->validated('admin_email')) {
            throw ValidationException::withMessages(['admin_email' => 'Please verify this email address with the code we send you.']);
        }

        try {
            $existing?->delete(); // a domain row left without a company

            $admin = $this->registration->register($host, $request->validated());
            Workspace::flush();

            Auth::guard('school')->login($admin);
            $request->session()->regenerate();
            session()->forget([self::OTP, self::VERIFIED_EMAIL]);

            // A path, not a route name: only the sign-up routes are loaded until this host is a school domain.
            return redirect('/admin/dashboard')->with('success', 'Your school is ready.');
        } catch (Throwable $e) {
            Log::error('School registration failed', ['domain' => $host, 'error' => $e->getMessage()]);

            return back()->withInput($request->except('password', 'password_confirmation', 'logo'))
                ->with('error', 'Could not register the school. Please try again.');
        }
    }

    /**
     * This host's leftover domain row, if any. Stops when a workspace already uses the host
     * (the domains table is shared by every module: one workspace per host).
     */
    private function claimableDomain(string $host): ?Domain
    {
        $existing = Domain::with('company')->where('domain', $host)->first();

        if ($existing?->company) {
            throw ValidationException::withMessages(['school_name' => "A workspace already exists for {$host}."]);
        }

        return $existing;
    }
}
