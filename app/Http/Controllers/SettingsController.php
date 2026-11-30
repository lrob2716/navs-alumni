<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use App\Models\Alumni;
use App\Models\AuditLog;
use App\Models\Setting;

class SettingsController extends Controller
{
    public function index()
    {
        // Editors open on their own account settings.
        $startTab = Auth::user()->isAdmin() ? 'general' : 'assistant';
        if (in_array(request('tab'), ['general', 'years', 'assistant', 'security', 'twofactor', 'sections'], true)
            && !(in_array(request('tab'), ['general', 'years'], true) && !Auth::user()->isAdmin())) {
            $startTab = request('tab');
        }

        // Two-step sign-in setup: QR code for the authenticator app (secret not yet confirmed).
        $twoFactorQr = null;
        $u = Auth::user();
        if ($u->two_factor_secret && !$u->two_factor_confirmed_at) {
            $renderer = new \BaconQrCode\Renderer\ImageRenderer(
                new \BaconQrCode\Renderer\RendererStyle\RendererStyle(200, 1),
                new \BaconQrCode\Renderer\Image\SvgImageBackEnd()
            );
            $twoFactorQr = (new \BaconQrCode\Writer($renderer))->writeString(\App\Support\Totp::uri($u->two_factor_secret, $u->email));
        }
        $settings  = Setting::allAsArray();
        $aiVisible = Setting::aiAssistantVisible(Auth::id());

        // Batch years (administrators): the list, and the years alumni typed
        // in when registering that are not on it, so the admin can add them.
        $batchYears = $enteredYears = [];
        if (Auth::user()->isAdmin()) {
            $batchYears   = Setting::batchYears();
            $enteredYears = Alumni::whereNotNull('year_graduated')
                ->whereNotIn('year_graduated', $batchYears ?: [0])
                ->selectRaw('year_graduated AS year, COUNT(*) AS people')
                ->groupBy('year_graduated')->orderByDesc('year_graduated')
                ->get()->all();
        }

        return view('admin.settings', compact('settings', 'aiVisible', 'startTab', 'twoFactorQr', 'batchYears', 'enteredYears'));
    }

    /** Add a year to the batch years shown in the Yearbook Editor (administrators). */
    public function addBatchYear(Request $request)
    {
        $data = $request->validate([
            'year' => 'required|digits:4|integer|min:1990|max:' . (date('Y') + 1),
        ], [
            'year.*' => 'Enter a 4-digit year from 1990 to ' . (date('Y') + 1) . '.',
        ]);
        $year  = (int) $data['year'];
        $years = Setting::batchYears();

        if (in_array($year, $years, true)) {
            return redirect()->route('settings.index', ['tab' => 'years'])->with('success', "Batch {$year} is already on the list.");
        }

        Setting::setBatchYears([...$years, $year]);
        AuditLog::record('settings.batch_year_added', "Added Batch {$year} to the batch years");

        return redirect()->route('settings.index', ['tab' => 'years'])
            ->with('success', "Batch {$year} added. It can now be chosen in the Yearbook Editor.");
    }

    /** Remove a year from the list. Its yearbook, graduates and alumni stay as they are. */
    public function removeBatchYear(int $year)
    {
        $years = Setting::batchYears();
        if (in_array($year, $years, true)) {
            Setting::setBatchYears(array_diff($years, [$year]));
            AuditLog::record('settings.batch_year_removed', "Removed Batch {$year} from the batch years");
        }

        return redirect()->route('settings.index', ['tab' => 'years'])
            ->with('success', "Batch {$year} removed from the list. Its yearbook and alumni were not changed.");
    }

    public function update(Request $request)
    {
        $isAdmin = Auth::user()->isAdmin();

        // School contact details are the administrators' to change; every
        // staff member can change their own password and assistant button.
        $request->validate(array_merge($isAdmin ? [
            'admin_email'              => 'required|email|max:255',
            'contact_number'           => 'nullable|string|max:30',
            'school_address'           => 'nullable|string|max:500',
            'dpo_name'                 => 'nullable|string|max:120',
            'dpo_email'                => 'nullable|email|max:255',
            'maintenance_starts_at'    => 'nullable|date|required_with:maintenance_ends_at',
            'maintenance_ends_at'      => 'nullable|date|after:maintenance_starts_at|required_with:maintenance_starts_at',
            'maintenance_message'      => 'nullable|string|max:300',
        ] : [], [
            'current_password'         => 'nullable|required_with:new_password|string',
            'new_password'             => ['nullable', 'string', 'confirmed', \Illuminate\Validation\Rules\Password::defaults()],
        ]));

        $changePassword = $request->filled('new_password');
        if ($changePassword && !Hash::check($request->current_password, Auth::user()->password)) {
            return back()
                ->withInput($request->except(['current_password', 'new_password', 'new_password_confirmation']))
                ->with('error', 'Current password is incorrect. Nothing was saved.');
        }

        // School contact details, shown to alumni on the home and sign-in pages.
        if ($isAdmin) {
            foreach (['admin_email', 'contact_number', 'school_address', 'dpo_name', 'dpo_email',
                      'maintenance_starts_at', 'maintenance_ends_at', 'maintenance_message'] as $key) {
                Setting::set($key, trim((string) $request->input($key, '')));
            }

            // Cross-border transfer control: AI replies in the alumni chat.
            if ($request->has('alumni_ai_form')) {
                $on = $request->has('alumni_ai_enabled');
                if ($on !== Setting::alumniAiEnabled()) {
                    \App\Models\AuditLog::record('settings.alumni_ai', ($on ? 'Turned on' : 'Turned off') . ' AI auto-replies in the alumni chat');
                }
                Setting::set('alumni_ai_enabled', $on ? '1' : '0');
            }
        }

        // Personal preference of the signed-in admin.
        if ($request->has('ai_assistant_form')) {
            Setting::setAiAssistantVisible(Auth::id(), $request->has('ai_assistant_visible'));
        }

        if ($changePassword) {
            Auth::user()->update(['password' => Hash::make($request->new_password)]);
            Auth::user()->signOutOtherSessions($request->session()->getId());
            \App\Models\AuditLog::record('account.password_changed', Auth::user()->name . ' changed their password', Auth::user());
        }

        \App\Models\AuditLog::record('settings.updated', ($isAdmin ? 'Saved the school contact settings' : 'Updated own account settings') . ($changePassword ? ' and changed own password' : ''));

        // Back to the tab that was open (the page reads and checks ?tab itself).
        $tab = in_array($request->input('tab'), ['general', 'assistant', 'security', 'sections'], true) ? $request->input('tab') : null;

        return redirect()->route('settings.index', array_filter(['tab' => $tab]))
                         ->with('success', $changePassword ? 'Settings saved and password changed.' : 'Settings saved successfully.');
    }
}