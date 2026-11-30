<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\YearbookRequest;
use App\Models\Alumni;
use App\Models\Yearbook;
use App\Models\User;
use App\Models\AuditLog;
use App\Services\YearbookNotifier;

class PendingController extends Controller
{
    public function index()
    {
        $requests = YearbookRequest::with('alumni')
            ->orderBy('created_at', 'desc')
            ->get()
            ->map(fn($r) => [
                'id'         => $r->id,
                'alumni_id'  => $r->alumni_id,
                'name'       => $r->alumni->name ?? '—',
                'email'      => $r->alumni->email ?? '—',
                'strand'     => $r->alumni->strand ?? '—',
                'batch_year' => $r->batch_year,
                'note'       => $r->note,
                'date'       => $r->created_at->format('M d, Y'),
                'status'     => $r->status,
                // Can this alumnus already open a yearbook? Decides what Approve does.
                'yearbook_ready' => $r->alumni && Yearbook::visibleTo($r->alumni)->exists(),
            ])->toArray();

        // Named for this page only: "pendingCount" is shared with every admin
        // page for the sidebar badge (accounts + requests) and would replace it.
        $requestCounts = [
            'pending'  => collect($requests)->where('status', 'pending')->count(),
            'approved' => collect($requests)->where('status', 'approved')->count(),
            'rejected' => collect($requests)->where('status', 'rejected')->count(),
        ];

        // New portal accounts waiting for a decision (and the ones turned down,
        // so a mistake can be undone).
        $accounts = User::where('role', 'alumnus')->whereIn('status', ['pending', 'rejected'])
            ->with('alumni')->orderByRaw("status = 'pending' desc")->latest()->get()
            ->map(fn($u) => [
                'id'     => $u->id,
                'name'   => $u->name,
                'email'  => $u->email,
                'strand' => $u->alumni->strand ?? '—',
                'year'   => $u->alumni->year_graduated ?? '—',
                'status' => $u->status,
                'date'   => $u->created_at?->format('M d, Y') ?? '—',
                'minor'    => (bool) $u->registered_as_minor,
                'guardian' => $u->guardian_name,
                // How many others the school has on record for that batch.
                'batchmates' => $u->alumni
                    ? Alumni::where('year_graduated', $u->alumni->year_graduated)->where('id', '!=', $u->alumni->id)->count()
                    : 0,
            ]);
        $accountsPending = $accounts->where('status', 'pending')->count();

        // Open the tab that has someone waiting (or the one asked for).
        $tab = in_array(request('tab'), ['accounts', 'requests'], true)
            ? request('tab')
            : ($accountsPending === 0 && $requestCounts['pending'] > 0 ? 'requests' : 'accounts');

        return view('admin.pending', compact('requests', 'requestCounts', 'accounts', 'accountsPending', 'tab'));
    }

    /**
     * A request that was already decided (a double-click, or a second tab) is
     * left alone, so the alumnus never gets the same message twice.
     */
    private function alreadyDecided(YearbookRequest $r)
    {
        return $r->status !== 'pending'
            ? back()->with('error', 'This request was already ' . $r->status . ', so nothing was changed.')
            : null;
    }

    public function approve($id)
    {
        $r = YearbookRequest::findOrFail($id);
        if ($done = $this->alreadyDecided($r)) return $done;
        $r->update(['status' => 'approved']);

        $yearbook = $r->alumni ? Yearbook::visibleTo($r->alumni)->latest('updated_at')->first() : null;

        $body = $yearbook
            ? "Good news! Your requested Yearbook for Batch {$r->batch_year} is ready. "
                . "You can download it now from the My Yearbooks tab, or here: "
                . route('alumnus.yearbook.download', $yearbook->id)
            : "Your yearbook request for Batch {$r->batch_year} has been approved. "
                . "You'll get a message here as soon as it's published.";

        YearbookNotifier::message($r->alumni_id, $body);
        AuditLog::record('request.approved', 'Approved the yearbook request of ' . ($r->alumni->name ?? 'an alumnus') . " (Batch {$r->batch_year})", $r);

        return back()->with('success', 'Yearbook request approved for ' . ($r->alumni->name ?? 'the alumnus') . '.');
    }

    public function reject($id)
    {
        $r = YearbookRequest::findOrFail($id);
        if ($done = $this->alreadyDecided($r)) return $done;
        $r->update(['status' => 'rejected']);

        YearbookNotifier::message(
            $r->alumni_id,
            "Your yearbook request for Batch {$r->batch_year} was not approved. "
            . "If you think this is a mistake, please reach out here and we'll take another look."
        );

        AuditLog::record('request.rejected', 'Rejected the yearbook request of ' . ($r->alumni->name ?? 'an alumnus') . " (Batch {$r->batch_year})", $r);

        return back()->with('success', 'Yearbook request rejected for ' . ($r->alumni->name ?? 'the alumnus') . '.');
    }

    /** Let a newly registered alumnus sign in. */
    public function approveAccount($id)
    {
        $user = User::where('role', 'alumnus')->findOrFail($id);
        // Only registrations waiting (or turned down) are decided here; a
        // deactivated account is turned back on from the Alumni page.
        if (!in_array($user->status, ['pending', 'rejected'], true)) {
            return back()->with('error', "{$user->name}'s account is already {$user->status}, so nothing was changed.");
        }
        $user->update(['status' => 'active']);

        if ($user->alumni) {
            YearbookNotifier::message($user->alumni->id,
                'Welcome to the NAVS Alumni Portal, ' . explode(' ', $user->name)[0] . '! Your account has been approved. '
                . 'Your batch yearbook and events album are under Yearbooks, and you can message the school here any time.');
        }
        AuditLog::record('account.approved', "Approved the portal account of {$user->name} ({$user->email})", $user);

        return back()->with('success', "{$user->name} can now sign in.");
    }

    /** Turn down a registration; it can still be approved later from this page. */
    public function rejectAccount($id)
    {
        $user = User::where('role', 'alumnus')->findOrFail($id);
        if ($user->status !== 'pending') {
            return back()->with('error', "{$user->name}'s account is already {$user->status}, so nothing was changed.");
        }
        $user->update(['status' => 'rejected']);
        AuditLog::record('account.rejected', "Rejected the portal account of {$user->name} ({$user->email})", $user);

        return back()->with('success', "{$user->name}'s registration was rejected. They are told so when they try to sign in.");
    }
}
