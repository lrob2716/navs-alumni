<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use App\Models\User;
use App\Models\Alumni;
use App\Models\AlumniRequest;

class AuthController extends Controller
{
    /* ── Login ─────────────────────────────────────── */

    public function showLogin()
    {
        return view('login');   // resources/views/login.blade.php
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email'    => 'required|email',
            'password' => 'required',
        ]);

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            $request->session()->regenerate();

            // Redirect by role
            $user = Auth::user();
            if ($user->role === 'admin') {
                return redirect()->intended(route('dashboard'));
            }
            return redirect()->intended(route('alumnus.dashboard'));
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
        return view('register');   // resources/views/register.blade.php
    }

    public function register(Request $request)
    {
        $data = $request->validate([
            'name'           => 'required|string|max:255',
            'email'          => 'required|email|unique:users,email',
            'password'       => 'required|string|min:8|confirmed',
            'strand'         => 'required|in:STEM,ABM,HUMSS,GAS,TVL',
            'year_graduated' => 'required|digits:4|integer|min:1990|max:' . date('Y'),
            'student_id'     => 'nullable|string|max:50',
        ]);

        // 1. Create the User account (role = alumnus, pending approval)
        $user = User::create([
            'name'     => $data['name'],
            'email'    => $data['email'],
            'password' => Hash::make($data['password']),
            'role'     => 'alumnus',
            'status'   => 'pending',   // needs admin approval
        ]);

        // 2. Create the Alumni record linked to this user
        $alumni = Alumni::create([
            'name'           => $data['name'],
            'email'          => $data['email'],
            'strand'         => $data['strand'],
            'year_graduated' => $data['year_graduated'],
            'user_id'        => $user->id,
        ]);

        // 3. Create a pending request for admin to review
        AlumniRequest::create([
            'alumni_id' => 'ALM-' . $data['year_graduated'] . '-' . str_pad($alumni->id, 3, '0', STR_PAD_LEFT),
            'name'      => $data['name'],
            'email'     => $data['email'],
            'status'    => 'pending',
        ]);

        return redirect()->route('login')
            ->with('success', 'Account created! Please wait for admin approval before logging in.');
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