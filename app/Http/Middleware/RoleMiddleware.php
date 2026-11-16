<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * role:admin            only administrators
 * role:admin,editor     administrators and yearbook editors (staff)
 * role:alumnus          alumni portal
 *
 * Accounts that are pending, rejected or deactivated are signed out.
 */
class RoleMiddleware
{
    private const BLOCKED = [
        'pending'  => 'Your account is still waiting for admin approval.',
        'rejected' => 'Your account registration was not approved. Please contact the NAVS alumni office.',
        'inactive' => 'Your account has been deactivated. Please contact the NAVS alumni office.',
    ];

    public function handle(Request $request, Closure $next, string ...$roles): mixed
    {
        if (!Auth::check()) {
            return redirect()->route('login');
        }

        $user = Auth::user();

        if (isset(self::BLOCKED[$user->status])) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            if ($request->expectsJson()) {
                return response()->json(['message' => self::BLOCKED[$user->status]], 403);
            }
            return redirect()->route('login')->withErrors(['email' => self::BLOCKED[$user->status]]);
        }

        if (!in_array($user->role, $roles, true)) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'You do not have permission to do that.'], 403);
            }
            if ($user->isStaff()) {
                return redirect()->route('dashboard')->with('error', 'Only administrators can open that page.');
            }
            return redirect()->route('alumnus.dashboard');
        }

        return $next($request);
    }
}
