<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use App\Models\Alumni;
use App\Models\AlumnusProfile;
use App\Models\User;

class AlumniController extends Controller
{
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

        $years = collect($alumni)->pluck('year')->unique()->sortDesc()->values()->toArray();

        $totalCount    = count($alumni);
        $strandCount   = collect($alumni)->pluck('strand')->unique()->count();
        $latestBatch   = $years[0] ?? null;
        $batchCount    = collect($alumni)->where('year', $latestBatch)->count();
        $verifiedCount = Alumni::whereNotNull('user_id')->count();

        return view('admin.alumni', compact(
            'alumni', 'totalCount', 'verifiedCount',
            'strandCount', 'batchCount', 'latestBatch', 'years'
        ));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'first_name'     => 'required|string|max:100',
            'last_name'      => 'required|string|max:100',
            'email'          => 'required|email|unique:alumni,email',
            'strand'         => ['required', Rule::exists('strands', 'code')],
            'year_graduated' => 'required|digits:4|integer|min:1990|max:2099',
            'achievements'   => 'nullable|string',
            'photo'          => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ]);

        $data['name'] = trim($data['first_name'] . ' ' . $data['last_name']);
        unset($data['first_name'], $data['last_name']);

        if ($request->hasFile('photo')) {
            $data['photo'] = $request->file('photo')->store('alumni_photos', 'public');
        }

        Alumni::create($data);

        return redirect()->route('alumni.index')->with('success', 'Alumni record added successfully.');
    }

    public function update(Request $request, $id)
    {
        $alumni = Alumni::findOrFail($id);

        $data = $request->validate([
            'first_name'     => 'required|string|max:100',
            'last_name'      => 'required|string|max:100',
            'email'          => 'required|email|unique:alumni,email,' . $id,
            'strand'         => ['required', Rule::exists('strands', 'code')],
            'year_graduated' => 'required|digits:4|integer|min:1990|max:2099',
            'achievements'   => 'nullable|string',
            'photo'          => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ]);

        $data['name'] = trim($data['first_name'] . ' ' . $data['last_name']);
        unset($data['first_name'], $data['last_name']);

        if ($request->hasFile('photo')) {
            if ($alumni->photo) Storage::disk('public')->delete($alumni->photo);
            $data['photo'] = $request->file('photo')->store('alumni_photos', 'public');
        }

        $alumni->update($data);

        return redirect()->route('alumni.index')->with('success', 'Alumni record updated successfully.');
    }

    public function destroy($id)
    {
        $alumni  = Alumni::findOrFail($id);
        $profile = AlumnusProfile::where('alumni_id', $alumni->id)->first();

        foreach (array_unique(array_filter([$alumni->photo, $profile?->photo])) as $photo) {
            Storage::disk('public')->delete($photo);
        }

        $userId = $alumni->user_id;
        $alumni->delete();

        // The portal account belongs to this record; left behind, its next login
        // would come back as an empty alumnus.
        if ($userId) {
            User::where('id', $userId)->where('role', 'alumnus')->delete();
        }

        return redirect()->route('alumni.index')
                         ->with('success', 'Alumni record deleted successfully.');
    }
}
