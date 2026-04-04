<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use App\Models\Alumni;

class AlumniController extends Controller
{
    /**
     * Show all alumni records.
     */
    public function index()
    {
        $alumni = Alumni::latest()->get()->map(function ($a) {
            return [
                'id'           => $a->id,
                'name'         => $a->name,
                'strand'       => $a->strand,
                'year'         => $a->year_graduated,
                'email'        => $a->email,
                'achievements' => $a->achievements,
                'photo_url'    => $a->photo_url,
                'initials'     => $a->initials,
            ];
        })->toArray();

        $totalCount     = count($alumni);
        $verifiedCount  = $totalCount;
        $strandCount    = collect($alumni)->pluck('strand')->unique()->count();
        $batch2023Count = collect($alumni)->where('year', '2023')->count();

        return view('admin.alumni', compact(
            'alumni', 'totalCount', 'verifiedCount',
            'strandCount', 'batch2023Count'
        ));
    }

    /**
     * Store a new alumni record.
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'name'           => 'required|string|max:255',
            'email'          => 'required|email|unique:alumni,email',
            'strand'         => 'required|in:STEM,ABM,HUMSS,GAS,TVL',
            'year_graduated' => 'required|digits:4|integer|min:1990|max:2099',
            'achievements'   => 'nullable|string',
            'photo'          => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ]);

        if ($request->hasFile('photo')) {
            $data['photo'] = $request->file('photo')
                ->store('alumni_photos', 'public');
        }

        Alumni::create($data);

        return redirect()->route('alumni.index')
                         ->with('success', 'Alumni record added successfully.');
    }

    /**
     * Update an existing alumni record.
     */
    public function update(Request $request, $id)
    {
        $alumni = Alumni::findOrFail($id);

        $data = $request->validate([
            'name'           => 'required|string|max:255',
            'email'          => 'required|email|unique:alumni,email,' . $id,
            'strand'         => 'required|in:STEM,ABM,HUMSS,GAS,TVL',
            'year_graduated' => 'required|digits:4|integer|min:1990|max:2099',
            'achievements'   => 'nullable|string',
            'photo'          => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ]);

        if ($request->hasFile('photo')) {
            // Delete old photo if exists
            if ($alumni->photo) {
                Storage::disk('public')->delete($alumni->photo);
            }
            $data['photo'] = $request->file('photo')
                ->store('alumni_photos', 'public');
        }

        // Allow removing photo
        if ($request->input('remove_photo') === '1' && $alumni->photo) {
            Storage::disk('public')->delete($alumni->photo);
            $data['photo'] = null;
        }

        $alumni->update($data);

        return redirect()->route('alumni.index')
                         ->with('success', 'Alumni record updated successfully.');
    }

    /**
     * Delete an alumni record.
     */
    public function destroy($id)
    {
        $alumni = Alumni::findOrFail($id);

        // Clean up photo from storage
        if ($alumni->photo) {
            Storage::disk('public')->delete($alumni->photo);
        }

        $alumni->delete();

        return redirect()->route('alumni.index')
                         ->with('success', 'Alumni record deleted successfully.');
    }
}