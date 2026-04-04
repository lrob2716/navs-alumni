<?php

namespace App\Http\Controllers\Alumnus;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use App\Models\Announcement;
use App\Models\Yearbook;
use App\Models\AlumnusProfile;

class AlumnusDashboardController extends Controller
{
    /**
     * Show the alumnus dashboard.
     */
    public function index()
    {
        $alumni  = Auth::user()->alumni;   // assumes User hasOne Alumni
        $profile = AlumnusProfile::where('alumni_id', $alumni?->id)->first();

        $announcements = Announcement::where('status', 'published')
            ->latest()->get()->map(fn($a) => [
                'id'       => $a->id,
                'title'    => $a->title,
                'date'     => $a->created_at->format('F d, Y'),
                'category' => strtoupper($a->category),
                'content'  => $a->content,
            ])->toArray();

        // Yearbooks matching this alumnus' batch year
        $yearbooks = Yearbook::where('batch_year', $alumni?->year_graduated)
            ->orWhereNull('id')   // fallback — show all if no match
            ->latest('batch_year')
            ->get()->map(fn($yb) => [
                'id'           => $yb->id,
                'title'        => $yb->title,
                'batch_year'   => $yb->batch_year,
                'is_my_batch'  => $yb->batch_year == $alumni?->year_graduated,
            ])->toArray();

        $yearbookCount = count($yearbooks);

        // Build yearbook data JSON for JS modal
        $yearbookJson = $this->buildYearbookJson($yearbooks);

        // Profile completion checks
        $checks = [
            'Basic Information'   => $profile && $profile->first_name && $profile->last_name,
            'Education Details'   => $alumni && $alumni->strand && $alumni->year_graduated,
            'Contact Information' => $profile && $profile->mobile,
            'Career Information'  => $profile && $profile->employment_status,
        ];

        return view('alumnus.dashboard', compact(
            'alumni', 'profile', 'announcements',
            'yearbooks', 'yearbookCount', 'yearbookJson', 'checks'
        ));
    }

    /**
     * Update profile information.
     */
    public function updateProfile(Request $request)
    {
        $alumni = Auth::user()->alumni;

        $data = $request->validate([
            'first_name'        => 'required|string|max:100',
            'last_name'         => 'required|string|max:100',
            'date_of_birth'     => 'nullable|date',
            'gender'            => 'nullable|in:Male,Female,Prefer not to say',
            'strand'            => 'required|in:STEM,ABM,HUMSS,GAS,TVL',
            'year_graduated'    => 'required|digits:4|integer|min:1990|max:2099',
            'student_id'        => 'nullable|string|max:50',
            'email'             => 'required|email|max:255',
            'mobile'            => 'nullable|string|max:30',
            'alt_number'        => 'nullable|string|max:30',
            'address'           => 'nullable|string|max:500',
            'employment_status' => 'nullable|in:Employed,Self-employed,Unemployed,Student,Others',
            'company'           => 'nullable|string|max:255',
            'position'          => 'nullable|string|max:255',
            'photo'             => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ]);

        // Update alumni core record
        if ($alumni) {
            $alumni->update([
                'name'           => trim($data['first_name'] . ' ' . $data['last_name']),
                'email'          => $data['email'],
                'strand'         => $data['strand'],
                'year_graduated' => $data['year_graduated'],
            ]);
        }

        // Handle photo upload
        if ($request->hasFile('photo')) {
            $existing = AlumnusProfile::where('alumni_id', $alumni?->id)->first();
            if ($existing?->photo) {
                \Illuminate\Support\Facades\Storage::disk('public')->delete($existing->photo);
            }
            $data['photo'] = $request->file('photo')->store('alumni_photos', 'public');
        }

        // Upsert extended profile
        AlumnusProfile::updateOrCreate(
            ['alumni_id' => $alumni?->id],
            array_merge($data, ['alumni_id' => $alumni?->id])
        );

        return back()->with('success', 'Profile updated successfully.');
    }

    /**
     * Update password.
     */
    public function updatePassword(Request $request)
    {
        $request->validate([
            'current_password'         => 'required|string',
            'new_password'             => 'required|string|min:8|confirmed',
        ]);

        $user = Auth::user();

        if (!Hash::check($request->current_password, $user->password)) {
            return back()->with('error', 'Current password is incorrect.');
        }

        $user->update(['password' => Hash::make($request->new_password)]);

        return back()->with('success', 'Password updated successfully.');
    }

    /**
     * Download a yearbook (increment counter).
     */
    public function downloadYearbook($id)
    {
        $yb = Yearbook::findOrFail($id);
        $yb->increment('downloads');
        return \Illuminate\Support\Facades\Storage::disk('public')
                ->download($yb->file_path, $yb->file_name);
    }

    /* ── Private helpers ── */

    private function buildYearbookJson(array $yearbooks): string
    {
        // For the JS modal: pull alumni grouped by strand for each batch year
        $json = [];
        foreach ($yearbooks as $yb) {
            $year   = $yb['batch_year'];
            $grads  = \App\Models\Alumni::where('year_graduated', $year)
                        ->orderBy('strand')->get();

            $strands = [];
            foreach ($grads->groupBy('strand') as $strand => $members) {
                $strands[$strand] = $members->map(fn($m) => [
                    'initials' => strtoupper(
                        collect(explode(' ', $m->name))
                          ->map(fn($w) => substr($w, 0, 1))
                          ->take(2)->implode('')
                    ),
                    'name' => $m->name,
                ])->toArray();
            }

            $json[$year] = ['year' => $year, 'strands' => $strands];
        }
        return json_encode($json);
    }
}