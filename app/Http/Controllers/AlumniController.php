<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use App\Models\Alumni;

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
        $verifiedCount = $totalCount;
        $strandCount   = collect($alumni)->pluck('strand')->unique()->count();
        $batchCount    = collect($alumni)->where('year', '2023')->count();

        return view('admin.alumni', compact(
            'alumni', 'totalCount', 'verifiedCount',
            'strandCount', 'batchCount', 'years'
        ));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'first_name'     => 'required|string|max:100',
            'last_name'      => 'required|string|max:100',
            'email'          => 'required|email|unique:alumni,email',
            'strand'         => 'required|in:STEM,ABM,HUMSS,GAS,TVL',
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
            'strand'         => 'required|in:STEM,ABM,HUMSS,GAS,TVL',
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
        $alumni = Alumni::findOrFail($id);
        if ($alumni->photo) Storage::disk('public')->delete($alumni->photo);
        $alumni->delete();

        return redirect()->route('alumni.index')
                         ->with('success', 'Alumni record deleted successfully.');
    }
}