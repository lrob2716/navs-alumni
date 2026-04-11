<?php
// ═══════════════════════════════════════
// app/Livewire/Admin/Announcements.php
// ═══════════════════════════════════════
namespace App\Livewire\Admin;

use Livewire\Component;
use App\Models\Announcement;

class Announcements extends Component
{
    public function render()
    {
        $announcements = Announcement::latest()->get()->map(fn($a) => [
            'id'       => $a->id,
            'title'    => $a->title,
            'category' => $a->category,
            'content'  => $a->content,
            'date'     => $a->created_at->format('M d, Y'),
            'status'   => $a->status,
        ])->toArray();

        $totalCount     = count($announcements);
        $publishedCount = collect($announcements)->where('status', 'published')->count();
        $draftCount     = collect($announcements)->where('status', 'draft')->count();

        return view('livewire.admin.announcements', compact(
            'announcements', 'totalCount', 'publishedCount', 'draftCount'
        ))->layout('layouts.app', ['pageTitle' => 'Announcements']);
    }
}
