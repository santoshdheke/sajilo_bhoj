<?php

namespace Modules\Restaurant\Http\Middleware;

use Modules\Restaurant\Models\Role;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Gates an admin route behind one of the active user's role permissions.
 * Usage: ->middleware('permission:orders.manage')
 * or, for "any of": ->middleware('permission:orders.view,orders.manage')
 */
class EnsureUserHasPermission
{
    public function handle(Request $request, Closure $next, string ...$permissions): Response
    {
        // Admin panel (session) or mobile app (bearer token on the staff_api guard).
        $user = $request->user('web') ?? ($request->bearerToken() ? $request->user('staff_api') : null);

        if (! $user) {
            abort(401);
        }

        foreach ($permissions as $permission) {
            if ($user->hasPermission($permission)) {
                return $next($request);
            }
        }

        // The role allows it but the plan doesn't (an Owner on a small plan): say so instead of "no permission".
        $locked = collect($permissions)->first(fn ($p) => $user->role?->hasPermission($p));
        if ($locked) {
            $section = Role::PERMISSIONS[$locked] ?? 'This section';
            $message = "{$section} is not included in your {$user->company?->currentPlan()?->name} plan. Choose a bigger plan to use it.";

            if (! $request->expectsJson() && $request->isMethod('GET') && $user->hasPermission('users.manage')) {
                return redirect()->route('admin.subscription.choose')->with('error', $message);
            }
            abort(403, $message);
        }

        abort(403, 'You do not have permission to access this section.');
    }
}
