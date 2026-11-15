<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\YearbookRequest;
use App\Models\Alumni;
use App\Models\Yearbook;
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

        $pendingCount  = collect($requests)->where('status', 'pending')->count();
        $approvedCount = collect($requests)->where('status', 'approved')->count();
        $rejectedCount = collect($requests)->where('status', 'rejected')->count();

        return view('admin.pending', compact(
            'requests', 'pendingCount', 'approvedCount', 'rejectedCount'
        ));
    }

    public function approve($id)
    {
        $r = YearbookRequest::findOrFail($id);
        $r->update(['status' => 'approved']);

        $yearbook = $r->alumni ? Yearbook::visibleTo($r->alumni)->latest('updated_at')->first() : null;

        $body = $yearbook
            ? "Good news! Your requested Yearbook for Batch {$r->batch_year} is ready. "
                . "You can download it now from the My Yearbooks tab, or here: "
                . route('alumnus.yearbook.download', $yearbook->id)
            : "Your yearbook request for Batch {$r->batch_year} has been approved. "
                . "You'll get a message here as soon as it's published.";

        YearbookNotifier::message($r->alumni_id, $body);

        return back()->with('success', 'Yearbook request approved for ' . ($r->alumni->name ?? 'the alumnus') . '.');
    }

    public function reject($id)
    {
        $r = YearbookRequest::findOrFail($id);
        $r->update(['status' => 'rejected']);

        YearbookNotifier::message(
            $r->alumni_id,
            "Your yearbook request for Batch {$r->batch_year} was not approved. "
            . "If you think this is a mistake, please reach out here and we'll take another look."
        );

        return back()->with('success', 'Yearbook request rejected for ' . ($r->alumni->name ?? 'the alumnus') . '.');
    }

    // Sends a system message to a specific alumnus, creating their conversation
    // if they don't have one yet, and reopening it if it was closed.
}
