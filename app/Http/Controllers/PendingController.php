<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\YearbookRequest;
use App\Models\Alumni;
use App\Models\Yearbook;
use App\Models\Conversation;
use App\Models\Message;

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

        $yearbook = Yearbook::where('batch_year', $r->batch_year)->latest()->first();

        $body = $yearbook
            ? "Good news! Your requested Yearbook for Batch {$r->batch_year} is ready. "
                . "You can download it now from the My Yearbooks tab, or here: "
                . route('alumnus.yearbook.download', $yearbook->id)
            : "Your yearbook request for Batch {$r->batch_year} has been approved. "
                . "You'll get a message here as soon as it's published.";

        $this->sendAlumnusMessage($r->alumni_id, $body);

        return back()->with('success', "Yearbook request approved for {$r->alumni->name}.");
    }

    public function reject($id)
    {
        $r = YearbookRequest::findOrFail($id);
        $r->update(['status' => 'rejected']);

        $this->sendAlumnusMessage(
            $r->alumni_id,
            "Your yearbook request for Batch {$r->batch_year} was not approved. "
            . "If you think this is a mistake, please reach out here and we'll take another look."
        );

        return back()->with('success', "Yearbook request rejected for {$r->alumni->name}.");
    }

    // Sends a system message to a specific alumnus, creating their conversation
    // if they don't have one yet, and reopening it if it was closed.
    private function sendAlumnusMessage(int $alumniId, string $body): void
    {
        $conversation = Conversation::firstOrCreate(
            ['alumni_id' => $alumniId],
            ['status' => 'open', 'last_message_at' => now()]
        );

        if ($conversation->status === 'closed') {
            $conversation->update(['status' => 'open']);
        }

        Message::create([
            'conversation_id' => $conversation->id,
            'sender_id'       => 1,
            'sender_role'     => 'admin',
            'body'            => $body,
            'is_read'         => false,
        ]);

        $conversation->update(['last_message_at' => now()]);
    }
}