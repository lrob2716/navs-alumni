<?php

namespace App\Http\Controllers\Alumnus;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use App\Models\Announcement;
use App\Models\Yearbook;
use App\Models\Alumni;
use App\Models\AlumnusProfile;

class AlumnusDashboardController extends Controller
{
    /* ══════════════════════════════════════
       Ensure alumni record exists for user
    ══════════════════════════════════════ */
    private function ensureAlumni()
    {
        $user   = Auth::user();
        $alumni = $user->alumni;

        if (!$alumni) {
            // Try to find existing alumni by email first
            $alumni = Alumni::where('email', $user->email)->first();

            if ($alumni) {
                // Link existing alumni record to this user
                $alumni->update(['user_id' => $user->id]);
            } else {
                // Create a new alumni record
                $alumni = Alumni::create([
                    'user_id'        => $user->id,
                    'name'           => $user->name,
                    'email'          => $user->email,
                    'strand'         => 'STEM',
                    'year_graduated' => date('Y'),
                ]);
            }
        }

        return $alumni;
    }

    /* ══════════════════════════════════════
       INDEX
    ══════════════════════════════════════ */
    public function index()
    {
        $alumni  = $this->ensureAlumni();
        $profile = AlumnusProfile::where('alumni_id', $alumni->id)->first();

        $announcements = Announcement::where('status', 'published')
            ->latest()->get()->map(fn($a) => [
                'id'       => $a->id,
                'title'    => $a->title,
                'date'     => $a->created_at->format('F d, Y'),
                'category' => strtoupper($a->category),
                'content'  => $a->content,
            ])->toArray();

        $yearbooks = [];
        if ($alumni->year_graduated) {
            $yearbooks = Yearbook::where('batch_year', $alumni->year_graduated)
                ->latest('batch_year')
                ->get()->map(fn($yb) => [
                    'id'          => $yb->id,
                    'title'       => $yb->title,
                    'batch_year'  => $yb->batch_year,
                    'is_my_batch' => true,
                ])->toArray();
        }

        $yearbookCount = count($yearbooks);
        $yearbookJson  = $this->buildYearbookJson($yearbooks);

        $checks = [
            'Basic Information'   => $profile && $profile->first_name && $profile->last_name,
            'Education Details'   => $alumni->strand && $alumni->year_graduated,
            'Contact Information' => $profile && $profile->mobile,
            'Career Information'  => $profile && $profile->employment_status,
        ];

        return view('alumnus.dashboard', compact(
            'alumni', 'profile', 'announcements',
            'yearbooks', 'yearbookCount', 'yearbookJson', 'checks'
        ));
    }

    /* ══════════════════════════════════════
       UPDATE PROFILE
    ══════════════════════════════════════ */
    public function updateProfile(Request $request)
    {
        $alumni = $this->ensureAlumni();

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
            'photo'             => 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096',
            'remove_photo'      => 'nullable|in:0,1',
        ]);

        // Update alumni core record
        $alumni->update([
            'name'           => trim($data['first_name'] . ' ' . $data['last_name']),
            'email'          => $data['email'],
            'strand'         => $data['strand'],
            'year_graduated' => $data['year_graduated'],
        ]);

        $existing = AlumnusProfile::where('alumni_id', $alumni->id)->first();

        // Remove photo
        if ($request->input('remove_photo') == '1') {
            if ($existing?->photo) Storage::disk('public')->delete($existing->photo);
            if ($alumni->photo)    Storage::disk('public')->delete($alumni->photo);
            $data['photo'] = null;
            $alumni->update(['photo' => null]);
        }

        // New photo upload
        if ($request->hasFile('photo')) {
            if ($existing?->photo) Storage::disk('public')->delete($existing->photo);
            if ($alumni->photo)    Storage::disk('public')->delete($alumni->photo);
            $path = $request->file('photo')->store('alumni_photos', 'public');
            $data['photo'] = $path;
            $alumni->update(['photo' => $path]);
        }

        AlumnusProfile::updateOrCreate(
            ['alumni_id' => $alumni->id],
            array_merge($data, ['alumni_id' => $alumni->id])
        );

        return back()->with('success', 'Profile updated successfully.');
    }

    /* ══════════════════════════════════════
       UPDATE PASSWORD
    ══════════════════════════════════════ */
    public function updatePassword(Request $request)
    {
        $request->validate([
            'current_password' => 'required|string',
            'new_password'     => 'required|string|min:8|confirmed',
        ]);

        $user = Auth::user();
        if (!Hash::check($request->current_password, $user->password)) {
            return back()->with('error', 'Current password is incorrect.');
        }

        $user->update(['password' => Hash::make($request->new_password)]);
        return back()->with('success', 'Password updated successfully.');
    }

    /* ══════════════════════════════════════
       DOWNLOAD YEARBOOK
    ══════════════════════════════════════ */
    public function downloadYearbook($id)
    {
        $yb     = Yearbook::findOrFail($id);
        $alumni = $this->ensureAlumni();

        if ($yb->batch_year != $alumni->year_graduated) {
            abort(403, 'You can only download yearbooks for your own batch.');
        }

        $yb->increment('downloads');
        return Storage::disk('public')->download($yb->file_path, $yb->file_name);
    }

    /* ══════════════════════════════════════
       PRIVATE — build yearbook JSON
    ══════════════════════════════════════ */
    private function buildYearbookJson(array $yearbooks): string
    {
        $json = [];
        foreach ($yearbooks as $yb) {
            $year  = $yb['batch_year'];
            $grads = Alumni::where('year_graduated', $year)->orderBy('strand')->get();
            $strands = [];
            foreach ($grads->groupBy('strand') as $strand => $members) {
                $strands[$strand] = $members->map(fn($m) => [
                    'initials' => $m->initials,
                    'name'     => $m->name,
                    'photo'    => $m->photo ? asset('storage/' . $m->photo) : null,
                ])->toArray();
            }
            $json[$year] = ['year' => $year, 'strands' => $strands];
        }
        return json_encode($json);
    }
}