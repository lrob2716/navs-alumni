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

class AuthController extends Controller
{
    // Wrong passwords allowed before sign-in is locked, and how long the lock lasts.
    private const MAX_ATTEMPTS    = 5;
    private const LOCKOUT_SECONDS = 60;

    // Failed attempts older than this no longer count towards the lock.
    private const ATTEMPT_WINDOW  = 600;

    public function showLogin()
    {
        return view('login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email'    => 'required|email',
            'password' => 'required',
        ]);

        $key  = 'login:' . Str::lower($credentials['email']) . '|' . $request->ip();
        $lock = $key . ':locked';

        if (RateLimiter::tooManyAttempts($lock, 1)) {
            return $this->lockedOut($lock);
        }

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            RateLimiter::clear($key);
            $request->session()->regenerate();

            // Played once by the page the user lands on (see partials/login-splash).
            $request->session()->flash('login_splash', true);

            return Auth::user()->role === 'admin'
                ? redirect()->intended(route('dashboard'))
                : redirect()->intended(route('alumnus.dashboard'));
        }

        RateLimiter::hit($key, self::ATTEMPT_WINDOW);
        $left = self::MAX_ATTEMPTS - RateLimiter::attempts($key);

        if ($left <= 0) {
            // Start the lock, and give a fresh set of tries once it ends.
            RateLimiter::clear($key);
            RateLimiter::hit($lock, self::LOCKOUT_SECONDS);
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
        $data = $request->validate([
            'first_name'     => 'required|string|max:100',
            'last_name'      => 'required|string|max:100',
            'email'          => 'required|email|max:255|unique:users,email',
            'password'       => 'required|string|min:8|confirmed',
            'strand'         => ['required', Rule::exists('strands', 'code')],
            'year_graduated' => 'required|digits:4|integer|min:1990|max:' . date('Y'),
        ]);

        $fullName = trim($data['first_name'] . ' ' . $data['last_name']);

        $user = DB::transaction(function () use ($data, $fullName) {
            $user = User::create([
                'name'     => $fullName,
                'email'    => $data['email'],
                'password' => Hash::make($data['password']),
                'role'     => 'alumnus',
                'status'   => 'active',
            ]);

            // The admin may already have a record for this graduate: claim it
            // rather than creating a second one with the same email.
            $alumni = Alumni::where('email', $data['email'])->first();
            if ($alumni) {
                $alumni->update(['user_id' => $user->id, 'name' => $fullName]);
            } else {
                $alumni = Alumni::create([
                    'name'           => $fullName,
                    'email'          => $data['email'],
                    'strand'         => $data['strand'],
                    'year_graduated' => $data['year_graduated'],
                    'user_id'        => $user->id,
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

        Auth::login($user);
        $request->session()->regenerate();
        $request->session()->flash('login_splash', true);

        return redirect(route('alumnus.dashboard'))
            ->with('success', 'Welcome to NAVS Alumni Portal, ' . $data['first_name'] . '!');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('login');
    }
}
