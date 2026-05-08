<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\YearbookRequest;
use App\Models\Alumni;

class PendingController extends Controller
{
    /**
     * Show all yearbook requests (pending page for admin).
     */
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
        return back()->with('success', "Yearbook request approved for {$r->alumni->name}.");
    }

    public function reject($id)
    {
        $r = YearbookRequest::findOrFail($id);
        $r->update(['status' => 'rejected']);
        return back()->with('success', "Yearbook request rejected for {$r->alumni->name}.");
    }
}