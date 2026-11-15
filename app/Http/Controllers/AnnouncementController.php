<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Announcement;

class AnnouncementController extends Controller
{
    public function index()
    {
        $announcements = Announcement::latest()->get()->map(function ($a) {
            return [
                'id'       => $a->id,
                'title'    => $a->title,
                'category' => $a->category,
                'content'  => $a->content,
                'date'     => $a->created_at->format('M d, Y'),
                'status'   => $a->status,
            ];
        })->toArray();

        $totalCount     = count($announcements);
        $publishedCount = collect($announcements)->where('status', 'published')->count();
        $draftCount     = collect($announcements)->where('status', 'draft')->count();

        return view('admin.announcements', compact(
            'announcements',
            'totalCount',
            'publishedCount',
            'draftCount'
        ));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'title'    => 'required|string|max:255',
            'category' => 'required|in:Event,Activity,Workshop,Newsletter,Notice,Update',
            'content'  => 'nullable|string',
            'status'   => 'required|in:published,draft',
        ]);

        $announcement = Announcement::create($data);
        \App\Models\AuditLog::record($data['status'] === 'published' ? 'announcement.published' : 'announcement.drafted',
            ($data['status'] === 'published' ? 'Published' : 'Saved a draft of') . " the announcement \"{$announcement->title}\"", $announcement);

        $msg = $data['status'] === 'published'
            ? 'Announcement published and visible to all alumni.'
            : 'Announcement saved as draft.';

        return redirect()->route('announcements.index')->with('success', $msg);
    }

    public function update(Request $request, $id)
    {
        $announcement = Announcement::findOrFail($id);

        $data = $request->validate([
            'title'    => 'required|string|max:255',
            'category' => 'required|in:Event,Activity,Workshop,Newsletter,Notice,Update',
            'content'  => 'nullable|string',
            'status'   => 'required|in:published,draft',
        ]);

        $wasPublished = $announcement->status === 'published';
        $announcement->update($data);
        if ($wasPublished !== ($data['status'] === 'published')) {
            \App\Models\AuditLog::record($data['status'] === 'published' ? 'announcement.published' : 'announcement.unpublished',
                ($data['status'] === 'published' ? 'Published' : 'Moved back to drafts') . " the announcement \"{$announcement->title}\"", $announcement);
        }

        $msg = $data['status'] === 'published'
            ? ($wasPublished ? 'Announcement updated and visible to alumni.' : 'Announcement published and now visible to alumni.')
            : 'Announcement saved as draft.';

        return redirect()->route('announcements.index')->with('success', $msg);
    }

    public function destroy($id)
    {
        $announcement = Announcement::findOrFail($id);
        $announcement->delete();
        \App\Models\AuditLog::record('announcement.deleted', "Deleted the announcement \"{$announcement->title}\"", $announcement);

        return redirect()->route('announcements.index')
                         ->with('success', 'Announcement deleted.');
    }
}