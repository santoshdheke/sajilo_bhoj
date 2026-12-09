<?php

namespace Modules\Restaurant\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Modules\Restaurant\Models\StaffApiToken;
use Modules\Restaurant\Models\User;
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

    public function me(Request $request): JsonResponse
    {
        return response()->json(['data' => ['user' => $this->userPayload($request->user('staff_api'))]]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->attributes->get('staff_api_token')?->delete();

        return response()->json(['message' => 'Logged out successfully.']);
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
