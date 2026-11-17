<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Staff accounts (administrators and yearbook editors) and what they may do.
 *
 *   Administrator    everything, including alumni records, approvals,
 *                    settings, staff and the activity log.
 *   Yearbook Editor  yearbook editor, events, announcements and the AI
 *                    assistant. Publishing, unpublishing and deleting need
 *                    the "Can publish" permission.
 */
class StaffController extends Controller
{
    public function index()
    {
        $staff = User::whereIn('role', User::STAFF_ROLES)
            ->orderByRaw("role = 'admin' desc")->orderBy('name')->get();

        return view('admin.staff', ['staff' => $staff]);
    }

    public function store(Request $request)
    {
        $request->merge(['email' => Str::lower(trim((string) $request->email))]);
        $data = $request->validate([
            'name'        => 'required|string|max:120',
            'email'       => 'required|email|max:255|unique:users,email',
            'role'        => ['required', Rule::in(User::STAFF_ROLES)],
            'can_publish' => 'nullable|boolean',
        ]);

        $temp = $this->temporaryPassword();
        $user = User::create([
            'name'        => trim($data['name']),
            'email'       => $data['email'],
            'password'    => Hash::make($temp),
            'role'        => $data['role'],
            'status'      => 'active',
            'can_publish' => $data['role'] === 'admin' || $request->boolean('can_publish'),
        ]);

        AuditLog::record('account.staff_created', "Added {$user->roleLabel()} {$user->name} ({$user->email})" . ($user->isEditor() && $user->can_publish ? ' with publishing permission' : ''), $user);

        return redirect()->route('staff.index')
            ->with('sticky', "{$user->name} was added as {$user->roleLabel()}. Their first password (give it privately; they can change it in Settings → Security):")
            ->with('sticky_code', $temp);
    }

    /** Change role and publishing permission. */
    public function update(Request $request, $id)
    {
        $user = User::whereIn('role', User::STAFF_ROLES)->findOrFail($id);
        $data = $request->validate([
            'role'        => ['required', Rule::in(User::STAFF_ROLES)],
            'can_publish' => 'nullable|boolean',
        ]);

        if ($user->isAdmin() && $data['role'] !== 'admin' && $this->lastActiveAdmin($user)) {
            return back()->with('error', 'There must always be at least one active administrator.');
        }

        $before = [$user->role, (bool) $user->can_publish];
        $user->update([
            'role'        => $data['role'],
            'can_publish' => $data['role'] === 'admin' || $request->boolean('can_publish'),
        ]);

        if ($before !== [$user->role, (bool) $user->can_publish]) {
            AuditLog::record('account.permissions_changed',
                "Changed {$user->name} to {$user->roleLabel()}" . ($user->isEditor() ? ($user->can_publish ? ' (can publish)' : ' (drafts only)') : ''),
                $user, ['before' => ['role' => $before[0], 'can_publish' => $before[1]]]);
        }

        return back()->with('success', "{$user->name}'s access was updated.");
    }

    public function toggle($id)
    {
        $user = User::whereIn('role', User::STAFF_ROLES)->findOrFail($id);

        if ($user->id === Auth::id()) {
            return back()->with('error', 'You cannot deactivate your own account.');
        }
        if ($user->status === 'active' && $user->isAdmin() && $this->lastActiveAdmin($user)) {
            return back()->with('error', 'There must always be at least one active administrator.');
        }

        $deactivate = $user->status === 'active';
        $user->update(['status' => $deactivate ? 'inactive' : 'active']);
        AuditLog::record($deactivate ? 'account.deactivated' : 'account.reactivated',
            ($deactivate ? 'Deactivated' : 'Reactivated') . " the staff account of {$user->name}", $user);

        return back()->with('success', $deactivate ? "{$user->name} can no longer sign in." : "{$user->name} can sign in again.");
    }

    public function resetPassword($id)
    {
        $user = User::whereIn('role', User::STAFF_ROLES)->findOrFail($id);
        $temp = $this->temporaryPassword();
        $user->update(['password' => Hash::make($temp)]);
        $user->signOutOtherSessions();
        AuditLog::record('account.password_reset', "Reset the password of staff member {$user->name}", $user);

        return back()
            ->with('sticky', "New temporary password for {$user->name}. Give it privately; it will not be shown again:")
            ->with('sticky_code', $temp);
    }

    private function lastActiveAdmin(User $user): bool
    {
        return User::where('role', 'admin')->where('status', 'active')->where('id', '!=', $user->id)->doesntExist();
    }

    private function temporaryPassword(): string
    {
        return Str::upper(Str::random(4)) . '-' . random_int(1000, 9999) . '-' . Str::lower(Str::random(4));
    }
}
