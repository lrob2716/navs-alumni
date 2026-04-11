<?php
// ═══════════════════════════════════════
// app/Livewire/Admin/Pending.php
// ═══════════════════════════════════════
namespace App\Livewire\Admin;

use Livewire\Component;
use App\Models\AlumniRequest;

class Pending extends Component
{
    public function render()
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

        return view('livewire.admin.pending', compact(
            'requests', 'pendingCount', 'approvedCount', 'rejectedCount'
        ))->layout('layouts.app', ['pageTitle' => 'Pending Requests']);
    }
}
