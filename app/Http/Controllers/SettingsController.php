<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use App\Models\Setting;

class SettingsController extends Controller
{
    public function index()
    {
        $settings  = Setting::allAsArray();
        $aiVisible = Setting::aiAssistantVisible(Auth::id());
        return view('admin.settings', compact('settings', 'aiVisible'));
    }

    public function update(Request $request)
    {
        $request->validate([
            'admin_email'              => 'required|email|max:255',
            'contact_number'           => 'nullable|string|max:30',
            'school_address'           => 'nullable|string|max:500',
            'current_password'         => 'nullable|required_with:new_password|string',
            'new_password'             => 'nullable|string|min:8|confirmed',
        ]);

        $changePassword = $request->filled('new_password');
        if ($changePassword && !Hash::check($request->current_password, Auth::user()->password)) {
            return back()
                ->withInput($request->except(['current_password', 'new_password', 'new_password_confirmation']))
                ->with('error', 'Current password is incorrect. Nothing was saved.');
        }

        // School contact details, shown to alumni on the home and sign-in pages.
        foreach (['admin_email', 'contact_number', 'school_address'] as $key) {
            Setting::set($key, $request->input($key, ''));
        }

        // Personal preference of the signed-in admin.
        if ($request->has('ai_assistant_form')) {
            Setting::setAiAssistantVisible(Auth::id(), $request->has('ai_assistant_visible'));
        }

        if ($changePassword) {
            Auth::user()->update(['password' => Hash::make($request->new_password)]);
        }

        \App\Models\AuditLog::record('settings.updated', 'Saved the school contact settings' . ($changePassword ? ' and changed own password' : ''));

        return redirect()->route('settings.index')
                         ->with('success', $changePassword ? 'Settings saved and password changed.' : 'Settings saved successfully.');
    }
}