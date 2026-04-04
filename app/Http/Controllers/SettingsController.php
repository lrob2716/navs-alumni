<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use App\Models\Setting;

class SettingsController extends Controller
{
    /**
     * Show the settings page.
     */
    public function index()
    {
        $settings = Setting::allAsArray();
        return view('admin.settings', compact('settings'));
    }

    /**
     * Save general, notification, and security settings.
     */
    public function update(Request $request)
    {
        // ── Validate ──────────────────────────────────────
        $request->validate([
            'school_name'              => 'required|string|max:255',
            'system_name'              => 'required|string|max:255',
            'admin_email'              => 'required|email|max:255',
            'contact_number'           => 'nullable|string|max:30',
            'school_address'           => 'nullable|string|max:500',
            'current_password'         => 'nullable|string',
            'new_password'             => 'nullable|string|min:8|confirmed',
        ]);

        // ── General settings ──────────────────────────────
        $keys = [
            'school_name', 'system_name', 'admin_email',
            'contact_number', 'school_address',
        ];
        foreach ($keys as $key) {
            Setting::set($key, $request->input($key, ''));
        }

        // ── Notification toggles ──────────────────────────
        Setting::set('notif_new_alumni', $request->has('notif_new_alumni') ? '1' : '0');
        Setting::set('notif_pending',    $request->has('notif_pending')    ? '1' : '0');
        Setting::set('notif_weekly',     $request->has('notif_weekly')     ? '1' : '0');

        // ── Password change ───────────────────────────────
        if ($request->filled('current_password') && $request->filled('new_password')) {
            $user = Auth::user();

            if (!Hash::check($request->current_password, $user->password)) {
                return back()
                    ->withErrors(['current_password' => 'Current password is incorrect.'])
                    ->with('error', 'Current password is incorrect.');
            }

            $user->update(['password' => Hash::make($request->new_password)]);
        }

        return redirect()->route('settings.index')
                         ->with('success', 'Settings saved successfully.');
    }
}