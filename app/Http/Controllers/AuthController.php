<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use App\Models\User;
use App\Models\Alumni;
use App\Models\AlumnusProfile;
use App\Models\AuditLog;

class AuthController extends Controller
{
    // Wrong passwords allowed before sign-in is locked, and how long the lock lasts.
    private const MAX_ATTEMPTS    = 5;
    private const LOCKOUT_SECONDS = 60;

    // Failed attempts older than this no longer count towards the lock.
    private const ATTEMPT_WINDOW  = 600;

    // Failed sign-ins allowed from one address (any accounts) per 10 minutes.
    private const MAX_ATTEMPTS_PER_IP = 30;

    public function showLogin()
    {
        return view('login');
    }

    public function login(Request $request)
    {
        $request->merge(['email' => Str::lower(trim((string) $request->email))]);
        $credentials = $request->validate([
            'email'    => 'required|email',
            'password' => 'required',
        ]);

        $key  = 'login:' . Str::lower($credentials['email']) . '|' . $request->ip();
        $lock = $key . ':locked';
        // Password spraying / credential stuffing: many accounts from one address.
        $ipKey = 'login-ip:' . $request->ip();

        if (RateLimiter::tooManyAttempts($lock, 1)) {
            return $this->lockedOut($lock);
        }
        if (RateLimiter::tooManyAttempts($ipKey, self::MAX_ATTEMPTS_PER_IP)) {
            return $this->lockedOut($ipKey);
        }

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            RateLimiter::clear($key);

            // Right password, but the account is not cleared to sign in yet.
            $status = Auth::user()->status;
            if (in_array($status, ['pending', 'rejected', 'inactive'], true)) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return back()->withErrors(['email' => match ($status) {
                    'pending'  => 'Your account is waiting for approval. The school checks new registrations first; you can sign in as soon as an admin approves it.',
                    'rejected' => 'Your registration was not approved. If you think this is a mistake, please contact the NAVS alumni office.',
                    default    => 'Your account has been deactivated. Please contact the NAVS alumni office if you need access again.',
                }])->onlyInput('email');
            }

            $request->session()->regenerate();

            // Played once by the page the user lands on (see partials/login-splash).
            $request->session()->flash('login_splash', true);

            // Two-step sign-in: password was right, now ask for the app code.
            $user = Auth::user();
            if ($user->hasTwoFactor()) {
                Auth::logout();
                $request->session()->regenerate();
                $request->session()->put([
                    '2fa.user_id'  => $user->id,
                    '2fa.remember' => $request->boolean('remember'),
                    '2fa.expires'  => time() + 300,
                ]);
                return redirect()->route('two-factor.challenge');
            }

            $user->forceFill(['last_login_at' => now()])->saveQuietly();
            AuditLog::record('auth.login', "{$user->name} signed in", $user);

            return Auth::user()->isStaff()
                ? redirect()->intended(route('dashboard'))
                : redirect()->intended(route('alumnus.dashboard'));
        }

        RateLimiter::hit($key, self::ATTEMPT_WINDOW);
        RateLimiter::hit($ipKey, self::ATTEMPT_WINDOW);
        $left = self::MAX_ATTEMPTS - RateLimiter::attempts($key);
        // The typed email is kept so attacks can be seen; never the password.
        AuditLog::record('auth.login_failed', 'Failed sign-in for ' . mb_substr($credentials['email'], 0, 120));

        if ($left <= 0) {
            // Start the lock, and give a fresh set of tries once it ends.
            RateLimiter::clear($key);
            RateLimiter::hit($lock, self::LOCKOUT_SECONDS);
            \Illuminate\Support\Facades\Log::channel('daily')->warning('Sign-in lockout', ['ip' => $request->ip()]);
            AuditLog::record('auth.lockout', 'Sign-in locked for ' . mb_substr($credentials['email'], 0, 120) . ' after ' . self::MAX_ATTEMPTS . ' wrong passwords');
            return $this->lockedOut($lock);
        }

        return back()->withErrors([
            'email' => 'Invalid email or password. ' . $left . ' ' . Str::plural('attempt', $left) . ' left.',
        ])->onlyInput('email');
    }

    private function lockedOut(string $lock)
    {
        $seconds = max(1, RateLimiter::availableIn($lock));

        return back()
            ->withErrors(['email' => "Too many failed attempts. Please wait {$seconds} seconds before trying again."])
            ->with('lockout_seconds', $seconds)
            ->onlyInput('email');
    }

    public function showRegister()
    {
        return view('register');
    }

    public function register(Request $request)
    {
        $request->merge([
            'email'      => Str::lower(trim((string) $request->email)),
            'first_name' => preg_replace('/\s+/u', ' ', trim((string) $request->first_name)),
            'last_name'  => preg_replace('/\s+/u', ' ', trim((string) $request->last_name)),
        ]);
        $data = $request->validate([
            'first_name'     => 'required|string|max:100',
            'last_name'      => 'required|string|max:100',
            'email'          => 'required|email|max:255',
            'password'       => ['required', 'string', 'confirmed', \Illuminate\Validation\Rules\Password::defaults()],
            'strand'         => ['required', Rule::exists('strands', 'code')],
            'year_graduated' => 'required|digits:4|integer|min:1990|max:' . date('Y'),
            'privacy_consent' => 'accepted',
            // Under 18: a parent or guardian agrees (Data Privacy Act; DepEd child protection).
            'age_group'        => 'required|in:adult,minor',
            'guardian_name'    => 'required_if:age_group,minor|nullable|string|max:150',
            'guardian_consent' => 'accepted_if:age_group,minor',
        ], [
            'age_group.required'           => 'Please tell us whether you are 18 or older.',
            'guardian_name.required_if'    => 'Please enter the name of your parent or guardian.',
            'guardian_consent.accepted_if' => 'Your parent or guardian needs to agree before you can register.',
            'privacy_consent.accepted' => 'Please agree to the Privacy Notice and Terms of Use to create an account.',
        ]);

        $fullName = trim($data['first_name'] . ' ' . $data['last_name']);

        // Account enumeration: an existing email gets the same reply as a new
        // registration waiting for approval, so the form can't be used to test emails.
        if (User::where('email', $data['email'])->exists()) {
            AuditLog::record('account.duplicate_registration', 'Registration attempt for an email that already has an account');
            return redirect()->route('login')->with('success', $this->pendingMessage($data['first_name']));
        }

        // A graduate the school already added (same email, no account yet) is
        // known, so they get in straight away. Anyone else waits for an admin,
        // because an account opens a batch yearbook and classmates' details.
        $schoolRecord = Alumni::where('email', $data['email'])->whereNull('user_id')->first();
        $status       = $schoolRecord ? 'active' : 'pending';

        $isMinor = $data['age_group'] === 'minor';

        $user = DB::transaction(function () use ($data, $fullName, $schoolRecord, $status, $isMinor) {
            $user = User::create([
                'name'     => $fullName,
                'email'    => $data['email'],
                'password' => Hash::make($data['password']),
                'role'     => 'alumnus',
                'status'   => $status,
                'privacy_consent_at' => now(),
                'registered_as_minor' => $isMinor,
                'guardian_name'       => $isMinor ? trim((string) $data['guardian_name']) : null,
                'guardian_consent_at' => $isMinor ? now() : null,
            ]);

            // The school's record wins for strand and year (they decide which
            // yearbook opens); otherwise a new record is made from the form.
            if ($schoolRecord) {
                $schoolRecord->update(['user_id' => $user->id, 'name' => $fullName] + ($isMinor ? ['show_photo_to_batch' => false] : []));
                $alumni = $schoolRecord;
            } else {
                $alumni = Alumni::create([
                    'name'           => $fullName,
                    'email'          => $data['email'],
                    'strand'         => $data['strand'],
                    'year_graduated' => $data['year_graduated'],
                    'user_id'        => $user->id,
                    // Minors' photos stay out of the batch list unless they choose otherwise.
                    'show_photo_to_batch' => !$isMinor,
                ]);
            }

            AlumnusProfile::updateOrCreate(
                ['alumni_id' => $alumni->id],
                [
                    'first_name'     => $data['first_name'],
                    'last_name'      => $data['last_name'],
                    'email'          => $data['email'],
                    'strand'         => $alumni->strand,
                    'year_graduated' => $alumni->year_graduated,
                ]
            );

            return $user;
        });

        AuditLog::record(
            $status === 'active' ? 'account.registered' : 'account.requested',
            $status === 'active'
                ? "{$fullName} registered and was matched to the school's alumni record"
                : "{$fullName} registered (Batch {$data['year_graduated']}, {$data['strand']}) and is waiting for approval",
            $user
        );

        if ($status === 'pending') {
            return redirect()->route('login')->with('success', $this->pendingMessage($data['first_name']));
        }

        Auth::login($user);
        $request->session()->regenerate();
        $request->session()->flash('login_splash', true);

        return redirect(route('alumnus.dashboard'))
            ->with('success', 'Welcome to NAVS Alumni Portal, ' . $data['first_name'] . '!');
    }

    private function pendingMessage(string $firstName): string
    {
        // Must read true both for a new registration and for an email that already
        // has an account (the reply is the same so the form can't reveal which).
        return "Thanks, {$firstName}! We received your registration. "
            . 'The school checks every new account, and you can sign in as soon as an admin approves it. '
            . 'If this email already had an account, nothing new was created and your details were not changed: '
            . 'sign in with that account instead, or use Forgot password.';
    }

    public function logout(Request $request)
    {
        if ($request->user()) {
            AuditLog::record('auth.logout', "{$request->user()->name} signed out", $request->user());
        }
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('login');
    }
}
