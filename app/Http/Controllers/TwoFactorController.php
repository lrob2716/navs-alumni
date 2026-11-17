<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use App\Support\Totp;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

/**
 * Two-step sign-in for staff: after the right password, a 6-digit code from
 * an authenticator app (or a one-time recovery code) is required.
 */
class TwoFactorController extends Controller
{
    private const CHALLENGE_TTL = 300;   // seconds to enter the code after the password

    // ─── Sign-in step 2 ─────────────────────────────────────────────────────

    public function challenge(Request $request)
    {
        if (!$this->pendingUser($request)) {
            return redirect()->route('login');
        }
        return view('two-factor-challenge');
    }

    public function verify(Request $request)
    {
        $user = $this->pendingUser($request);
        if (!$user) {
            return redirect()->route('login')->withErrors(['email' => 'Please sign in again.']);
        }

        $key = '2fa:' . $user->id;
        if (RateLimiter::tooManyAttempts($key, 5)) {
            return back()->withErrors(['code' => 'Too many wrong codes. Wait ' . RateLimiter::availableIn($key) . ' seconds and try again.']);
        }

        $request->validate(['code' => 'required|string|max:32']);
        $input = trim($request->input('code'));

        $counter = Totp::verify((string) $user->two_factor_secret, $input, $user->two_factor_last_counter);
        $usedRecovery = false;
        if ($counter === null) {
            $codes = $user->two_factor_recovery_codes ?? [];
            $match = collect($codes)->first(fn($c) => hash_equals($c, strtoupper(str_replace(' ', '', $input))));
            if ($match) {
                $user->forceFill(['two_factor_recovery_codes' => array_values(array_diff($codes, [$match]))])->save();
                $usedRecovery = true;
            }
        }

        if ($counter === null && !$usedRecovery) {
            RateLimiter::hit($key, 60);
            AuditLog::record('auth.two_factor_failed', "Wrong two-step code for {$user->email}", $user);
            return back()->withErrors(['code' => 'That code is not right. Use the current 6-digit code from your authenticator app.']);
        }

        RateLimiter::clear($key);
        if ($counter !== null) {
            $user->forceFill(['two_factor_last_counter' => $counter])->save();
        }

        $remember = (bool) $request->session()->pull('2fa.remember', false);
        $request->session()->forget(['2fa.user_id', '2fa.expires']);
        Auth::login($user, $remember);
        $request->session()->regenerate();
        $request->session()->flash('login_splash', true);
        $user->forceFill(['last_login_at' => now()])->saveQuietly();
        AuditLog::record('auth.login', "{$user->name} signed in (two-step" . ($usedRecovery ? ', recovery code' : '') . ')', $user);

        $redirect = redirect()->intended(route('dashboard'));
        return $usedRecovery
            ? $redirect->with('error', 'You used a recovery code. ' . count($user->two_factor_recovery_codes ?? []) . ' left; make new ones under Settings → Two-step sign-in.')
            : $redirect;
    }

    private function pendingUser(Request $request): ?User
    {
        $id = $request->session()->get('2fa.user_id');
        if (!$id || $request->session()->get('2fa.expires', 0) < time()) {
            return null;
        }
        $user = User::find($id);
        return $user && $user->status === 'active' && $user->two_factor_confirmed_at ? $user : null;
    }

    // ─── Settings: turn it on/off ───────────────────────────────────────────

    public function enable(Request $request)
    {
        $user = $request->user();
        $user->forceFill(['two_factor_secret' => Totp::newSecret(), 'two_factor_confirmed_at' => null, 'two_factor_recovery_codes' => null])->save();
        return redirect()->route('settings.index', ['tab' => 'twofactor']);
    }

    public function confirm(Request $request)
    {
        $request->validate(['code' => 'required|string|max:12']);
        $user = $request->user();
        $counter = $user->two_factor_secret ? Totp::verify($user->two_factor_secret, $request->input('code')) : null;
        if ($counter === null) {
            return redirect()->route('settings.index', ['tab' => 'twofactor'])->with('error', 'That code did not match. Check the time on your phone and try the newest code.');
        }

        $codes = $this->newRecoveryCodes();
        $user->forceFill(['two_factor_confirmed_at' => now(), 'two_factor_last_counter' => $counter, 'two_factor_recovery_codes' => $codes])->save();
        AuditLog::record('account.two_factor_enabled', "{$user->name} turned on two-step sign-in", $user);

        return redirect()->route('settings.index', ['tab' => 'twofactor'])
            ->with('sticky', 'Two-step sign-in is on. Keep these recovery codes somewhere safe; each works once if you lose your phone:')
            ->with('sticky_code', implode('  ', $codes));
    }

    public function regenerateCodes(Request $request)
    {
        $request->validate(['current_password' => 'required|current_password']);
        $user = $request->user();
        abort_unless($user->two_factor_confirmed_at, 404);
        $codes = $this->newRecoveryCodes();
        $user->forceFill(['two_factor_recovery_codes' => $codes])->save();
        AuditLog::record('account.two_factor_codes', "{$user->name} made new recovery codes", $user);

        return redirect()->route('settings.index', ['tab' => 'twofactor'])
            ->with('sticky', 'New recovery codes (the old ones no longer work):')->with('sticky_code', implode('  ', $codes));
    }

    public function disable(Request $request)
    {
        $request->validate(['current_password' => 'required|current_password']);
        $user = $request->user();
        $user->forceFill(['two_factor_secret' => null, 'two_factor_recovery_codes' => null, 'two_factor_confirmed_at' => null, 'two_factor_last_counter' => null])->save();
        AuditLog::record('account.two_factor_disabled', "{$user->name} turned off two-step sign-in", $user);

        return redirect()->route('settings.index', ['tab' => 'twofactor'])->with('success', 'Two-step sign-in is off.');
    }

    /** Administrators: remove two-step sign-in for a staff member who lost their phone. */
    public function resetFor($id)
    {
        $user = User::whereIn('role', User::STAFF_ROLES)->findOrFail($id);
        $user->forceFill(['two_factor_secret' => null, 'two_factor_recovery_codes' => null, 'two_factor_confirmed_at' => null, 'two_factor_last_counter' => null])->save();
        AuditLog::record('account.two_factor_reset', "Removed two-step sign-in for {$user->name} (lost device)", $user);

        return back()->with('success', "Two-step sign-in was removed for {$user->name}. Ask them to turn it on again after signing in.");
    }

    private function newRecoveryCodes(): array
    {
        return collect(range(1, 8))->map(fn() => Str::upper(Str::random(5) . '-' . Str::random(5)))->all();
    }
}
