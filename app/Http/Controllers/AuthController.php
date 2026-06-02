<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use App\Models\User;
use App\Models\Alumni;
use App\Models\AlumnusProfile;

class AuthController extends Controller
{
    /* ── Login ─────────────────────────────────────── */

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

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            $request->session()->regenerate();

            $user = Auth::user();
            if ($user->role === 'admin') {
                return redirect(route('dashboard'));
            }
            return redirect(route('alumnus.dashboard'));
        }

        return back()->withErrors([
            'email' => 'Invalid email or password. Please try again.',
        ])->onlyInput('email');
    }

    /* ── Admin Dashboard ────────────────────────────── */

    public function dashboard()
    {
        return view('admin.dashboard');
    }

    /* ── Register (Alumnus) ─────────────────────────── */

    public function showRegister()
    {
        return view('register');
    }

    public function register(Request $request)
    {
        $data = $request->validate([
            'first_name'     => 'required|string|max:100',
            'last_name'      => 'required|string|max:100',
            'email'          => 'required|email|unique:users,email',
            'password'       => 'required|string|min:8|confirmed',
            'strand'         => 'required|in:STEM,ABM,HUMSS,GAS,TVL',
            'year_graduated' => 'required|digits:4|integer|min:1990|max:' . date('Y'),
        ]);

        $fullName = trim($data['first_name'] . ' ' . $data['last_name']);

        // 1. Create User — immediately active
        $user = User::create([
            'name'     => $fullName,
            'email'    => $data['email'],
            'password' => Hash::make($data['password']),
            'role'     => 'alumnus',
            'status'   => 'active',
        ]);

        // 2. Create Alumni record
        $alumni = Alumni::create([
            'name'           => $fullName,
            'email'          => $data['email'],
            'strand'         => $data['strand'],
            'year_graduated' => $data['year_graduated'],
            'user_id'        => $user->id,
        ]);

        // 3. Pre-fill AlumnusProfile with first/last name so My Profile is ready
        AlumnusProfile::create([
            'alumni_id'      => $alumni->id,
            'first_name'     => $data['first_name'],
            'last_name'      => $data['last_name'],
            'email'          => $data['email'],
            'strand'         => $data['strand'],
            'year_graduated' => $data['year_graduated'],
        ]);

        // 4. Log in immediately
        Auth::login($user);
        $request->session()->regenerate();

        return redirect(route('alumnus.dashboard'))
            ->with('success', 'Welcome to NAVS Alumni Portal, ' . $data['first_name'] . '!');
    }

    /* ── Logout ─────────────────────────────────────── */

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('login');
    }
}