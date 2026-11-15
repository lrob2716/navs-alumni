<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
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
                'has_account'  => (bool) $a->user_id,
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
            'email'          => ['required', 'email', 'unique:alumni,email,' . $id,
                                 // The portal login uses the same address.
                                 Rule::unique('users', 'email')->ignore($alumni->user_id)],
            'strand'         => ['required', Rule::exists('strands', 'code')],
            'year_graduated' => 'required|digits:4|integer|min:1990|max:2099',
            'achievements'   => 'nullable|string',
            'photo'          => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'remove_photo'   => 'nullable|in:0,1',
        ]);

        $data['name'] = trim($data['first_name'] . ' ' . $data['last_name']);
        $removePhoto  = ($data['remove_photo'] ?? '0') === '1';
        unset($data['first_name'], $data['last_name'], $data['remove_photo']);

        $profile = AlumnusProfile::where('alumni_id', $alumni->id)->first();

        if ($request->hasFile('photo') || $removePhoto) {
            // The portal profile shows the same picture, so both follow.
            Storage::disk('public')->delete(array_unique(array_filter([$alumni->photo, $profile?->photo])));
            $data['photo'] = $request->hasFile('photo')
                ? $request->file('photo')->store('alumni_photos', 'public')
                : null;
        }

        DB::transaction(function () use ($alumni, $profile, $data) {
            $alumni->update($data);

            // Keep the alumnus's portal in step: the profile page and the
            // login email must show what the school now has on record.
            $profile?->update(array_filter([
                'first_name'     => explode(' ', $data['name'], 2)[0],
                'last_name'      => explode(' ', $data['name'], 2)[1] ?? '',
                'email'          => $data['email'],
                'strand'         => $data['strand'],
                'year_graduated' => $data['year_graduated'],
            ], fn($v) => $v !== null) + (array_key_exists('photo', $data) ? ['photo' => $data['photo']] : []));

            if ($alumni->user_id) {
                User::where('id', $alumni->user_id)->update(['name' => $data['name'], 'email' => $data['email']]);
            }
        });

        $note = $alumni->user_id ? ' Their portal profile and sign-in email were updated too.' : '';

        return redirect()->route('alumni.index')->with('success', 'Alumni record updated successfully.' . $note);
    }

    /**
     * Give an alumnus a new temporary password (there is no email reset, so a
     * forgotten password is handled by the school). Shown once to the admin.
     */
    public function resetPassword($id)
    {
        $alumni = Alumni::findOrFail($id);
        $user   = $alumni->user_id ? User::where('id', $alumni->user_id)->where('role', 'alumnus')->first() : null;

        if (!$user) {
            return redirect()->route('alumni.index')->with('error', "{$alumni->name} has no portal account yet, so there is no password to reset.");
        }

        $temp = Str::upper(Str::random(4)) . '-' . random_int(1000, 9999) . '-' . Str::lower(Str::random(4));
        $user->update(['password' => Hash::make($temp)]);

        return redirect()->route('alumni.index')
            ->with('sticky', "New temporary password for {$alumni->name}. Give it to them privately; they can change it under Security after signing in. It will not be shown again:")
            ->with('sticky_code', $temp);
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
