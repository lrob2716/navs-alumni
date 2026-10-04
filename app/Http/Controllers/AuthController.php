<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use App\Models\User;
use App\Models\Alumni;
use App\Models\AlumnusProfile;

class AuthController extends Controller
{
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

            return Auth::user()->role === 'admin'
                ? redirect()->intended(route('dashboard'))
                : redirect()->intended(route('alumnus.dashboard'));
        }

        return back()->withErrors([
            'email' => 'Invalid email or password. Please try again.',
        ])->onlyInput('email');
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
