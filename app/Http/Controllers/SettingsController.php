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
            'school_name'              => 'required|string|max:255',
            'system_name'              => 'required|string|max:255',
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

        $keys = [
            'school_name', 'system_name', 'admin_email',
            'contact_number', 'school_address',
        ];
        foreach ($keys as $key) {
            Setting::set($key, $request->input($key, ''));
        }
        
        Setting::set('notif_new_alumni', $request->has('notif_new_alumni') ? '1' : '0');
        Setting::set('notif_pending',    $request->has('notif_pending')    ? '1' : '0');
        Setting::set('notif_weekly',     $request->has('notif_weekly')     ? '1' : '0');

        // Personal preference of the signed-in admin.
        if ($request->has('ai_assistant_form')) {
            Setting::setAiAssistantVisible(Auth::id(), $request->has('ai_assistant_visible'));
        }

        if ($changePassword) {
            Auth::user()->update(['password' => Hash::make($request->new_password)]);
        }

        return redirect()->route('settings.index')
                         ->with('success', $changePassword ? 'Settings saved and password changed.' : 'Settings saved successfully.');
    }
}