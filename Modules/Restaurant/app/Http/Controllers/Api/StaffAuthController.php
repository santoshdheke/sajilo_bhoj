<?php

namespace Modules\Restaurant\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Modules\Restaurant\Models\StaffApiToken;
use Modules\Restaurant\Models\User;
use Modules\Restaurant\Support\EmailCode;
use Modules\Restaurant\Support\Tenancy;

/** Staff login for the mobile app: bearer tokens on the staff_api guard. */
class StaffAuthController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'email'       => 'required|email',
            'password'    => 'required|string',
            'device_name' => 'nullable|string|max:255',
        ]);

        $company = Tenancy::company();

        if (! $company) {
            return response()->json(['message' => 'No restaurant is registered at this address.'], 404);
        }

        $user = User::withoutGlobalScope('company')
            ->where('email', $credentials['email'])
            ->where('company_id', $company->id)
            ->first();

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => 'These credentials do not match our records.',
            ]);
        }

        if (! $user->is_active) {
            throw ValidationException::withMessages([
                'email' => 'Your account is disabled. Please contact the restaurant owner.',
            ]);
        }

        [, $plain] = StaffApiToken::issue($user, $credentials['device_name'] ?? null);

        return response()->json([
            'message' => 'Logged in successfully.',
            'data'    => [
                'token'      => $plain,
                'token_type' => 'Bearer',
                'user'       => $this->userPayload($user),
            ],
        ]);
    }

    /**
     * Step 1 of a forgotten password: email a 6-digit code (valid 15 minutes, one email a minute).
     * The answer is the same whether or not the email has an account here, so it can't be used to find staff emails.
     */
    public function forgotPassword(Request $request): JsonResponse
    {
        $data = $request->validate(['email' => 'required|email']);

        $user = $this->staffByEmail($data['email']);

        if ($user && $user->is_active && EmailCode::resendIn($user, EmailCode::PURPOSE_RESET) === 0) {
            EmailCode::send($user, EmailCode::PURPOSE_RESET);
        }

        return response()->json([
            'message' => 'If this email belongs to a staff account, a 6-digit reset code has been sent to it.',
            'data'    => [
                'expires_in_minutes' => EmailCode::TTL_MINUTES,
                'resend_after_seconds' => EmailCode::RESEND_AFTER,
            ],
        ]);
    }

    /** Step 2: the code from the email and a new password. Logs the account out of every device. */
    public function resetPassword(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email'    => 'required|email',
            'code'     => 'required|digits:6',
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        $user = $this->staffByEmail($data['email']);

        $error = $user && $user->is_active
            ? EmailCode::check($user, $data['code'], EmailCode::PURPOSE_RESET)
            : 'This code has expired. Please send a new one.';

        if ($error) {
            throw ValidationException::withMessages(['code' => $error]);
        }

        $user->password = $data['password']; // hashed by the model's cast
        $user->email_verified_at ??= now();   // the code proved they own the address
        $user->save();

        StaffApiToken::where('user_id', $user->id)->delete();

        return response()->json(['message' => 'Your password has been reset. Please log in with your new password.']);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json(['data' => ['user' => $this->userPayload($request->user('staff_api'))]]);
    }

    /** Same rules as the admin profile page: a changed email must be verified again. */
    public function updateProfile(Request $request): JsonResponse
    {
        $user = $request->user('staff_api');

        $data = $request->validate([
            'name'  => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('restaurant.users', 'email')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:30'],
        ]);

        $user->fill($data);
        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }
        $user->save();

        return response()->json(['message' => 'Profile updated successfully.', 'data' => ['user' => $this->userPayload($user)]]);
    }

    /** Change the password and log out every other device (this token stays valid). */
    public function changePassword(Request $request): JsonResponse
    {
        $request->validate([
            'current_password' => ['required', 'string'],
            'password'         => ['required', 'confirmed', Password::min(8), 'different:current_password'],
        ]);

        $user = $request->user('staff_api');

        if (! Hash::check($request->current_password, $user->password)) {
            throw ValidationException::withMessages(['current_password' => 'Current password is incorrect.']);
        }

        $user->update(['password' => $request->password]); // hashed by the model's cast

        $current = $request->attributes->get('staff_api_token');
        StaffApiToken::where('user_id', $user->id)->when($current, fn ($q) => $q->whereKeyNot($current->id))->delete();

        return response()->json(['message' => 'Password changed successfully. Other devices have been logged out.']);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->attributes->get('staff_api_token')?->delete();

        return response()->json(['message' => 'Logged out successfully.']);
    }

    /** A staff account of the restaurant at this domain. */
    private function staffByEmail(string $email): ?User
    {
        $company = Tenancy::company();

        return $company
            ? User::withoutGlobalScope('company')->where('company_id', $company->id)->where('email', $email)->first()
            : null;
    }

    private function userPayload(User $user): array
    {
        $user->loadMissing('role', 'branch', 'company');

        return [
            'id'          => $user->id,
            'name'        => $user->name,
            'email'       => $user->email,
            'phone'       => $user->phone,
            'initials'    => $user->initials,
            'role'        => $user->role ? [
                'id'       => $user->role->id,
                'name'     => $user->role->name,
                'is_owner' => $user->role->isOwner(),
            ] : null,
            'permissions' => $user->role?->permissions ?? [],
            'branch'      => $user->branch ? [
                'id'   => $user->branch->id,
                'name' => $user->branch->name,
            ] : null,
            'company'     => $user->company ? [
                'id'   => $user->company->id,
                'name' => $user->company->name,
            ] : null,
        ];
    }
}
