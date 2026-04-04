<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class RoleMiddleware
{
    public function handle(Request $request, Closure $next, string $role): mixed
    {
        // Not logged in
        if (!Auth::check()) {
            return redirect()->route('login');
        }

        $user = Auth::user();

        // Account not yet active
        if ($user->status === 'pending') {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            return redirect()->route('login')
                ->withErrors(['email' => 'Your account is still pending admin approval.']);
        }

        if ($user->status === 'rejected') {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            return redirect()->route('login')
                ->withErrors(['email' => 'Your account registration was rejected. Please contact the admin.']);
        }

        // Wrong role
        if ($user->role !== $role) {
            // Redirect to the correct dashboard instead of 403
            if ($user->role === 'admin') {
                return redirect()->route('dashboard');
            }
            return redirect()->route('alumnus.dashboard');
        }

        return $next($request);
    }
}