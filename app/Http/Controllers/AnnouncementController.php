<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Announcement;

class AnnouncementController extends Controller
{
    /**
     * Show all announcements.
     */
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

    /**
     * Store a new announcement.
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'title'    => 'required|string|max:255',
            'category' => 'required|in:Event,Activity,Workshop,Newsletter,Notice',
            'content'  => 'nullable|string',
            'status'   => 'required|in:published,draft',
        ]);

        Announcement::create($data);

        return redirect()->route('announcements.index')
                         ->with('success', 'Announcement created successfully.');
    }

    /**
     * Update an existing announcement.
     */
    public function update(Request $request, $id)
    {
        $announcement = Announcement::findOrFail($id);

        $data = $request->validate([
            'title'    => 'required|string|max:255',
            'category' => 'required|in:Event,Activity,Workshop,Newsletter,Notice',
            'content'  => 'nullable|string',
            'status'   => 'required|in:published,draft',
        ]);

        $announcement->update($data);

        return redirect()->route('announcements.index')
                         ->with('success', 'Announcement updated successfully.');
    }

    /**
     * Delete an announcement.
     */
    public function destroy($id)
    {
        $announcement = Announcement::findOrFail($id);
        $announcement->delete();

        return redirect()->route('announcements.index')
                         ->with('success', 'Announcement deleted successfully.');
    }
}