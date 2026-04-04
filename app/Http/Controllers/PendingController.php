<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\AlumniRequest;
use App\Models\User;

class PendingController extends Controller
{
    public function index()
    {
        $requests = AlumniRequest::orderBy('created_at', 'desc')
            ->get()
            ->map(fn($r) => [
                'id'     => $r->alumni_id,
                'name'   => $r->name,
                'email'  => $r->email,
                'date'   => $r->created_at->format('M d, Y'),
                'status' => $r->status,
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
        $alumniRequest = AlumniRequest::where('alumni_id', $id)->firstOrFail();
        $alumniRequest->update(['status' => 'approved']);

        // Activate the linked user account so they can log in
        User::where('email', $alumniRequest->email)
            ->where('role', 'alumnus')
            ->update(['status' => 'active']);

        return back()->with('success', "Alumni {$alumniRequest->name} has been approved. Their account is now active.");
    }

    public function reject($id)
    {
        $alumniRequest = AlumniRequest::where('alumni_id', $id)->firstOrFail();
        $alumniRequest->update(['status' => 'rejected']);

        // Mark user as rejected so they cannot log in
        User::where('email', $alumniRequest->email)
            ->where('role', 'alumnus')
            ->update(['status' => 'rejected']);

        return back()->with('success', "Alumni {$alumniRequest->name} has been rejected.");
    }
}