<?php

namespace App\Http\Controllers\Alumnus;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Schema;
use App\Models\Announcement;
use App\Models\Yearbook;
use App\Models\YearbookRequest;
use App\Models\Alumni;
use App\Models\AlumnusProfile;
use App\Models\Section;

class AlumnusDashboardController extends Controller
{
    private function ensureAlumni()
    {
        $user   = Auth::user();
        $alumni = $user->alumni;

        if (!$alumni) {
            $alumni = Alumni::where('email', $user->email)->first();

            if ($alumni) {
                $alumni->update(['user_id' => $user->id]);
            } else {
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

    public function announcements()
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

        return view('alumnus.announcements', compact('alumni', 'profile', 'announcements'));
    }

    public function yearbooks()
    {
        $alumni  = $this->ensureAlumni();
        $profile = AlumnusProfile::where('alumni_id', $alumni->id)->first();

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

        // Status of this alumnus's own yearbook request for their batch, if any —
        // used by the UI to show a "Requested" / "Ready to view" badge.
        $yearbookRequestStatus = null;
        if (Schema::hasTable('yearbook_requests') && $alumni->year_graduated) {
            $yearbookRequestStatus = YearbookRequest::where('alumni_id', $alumni->id)
                ->where('batch_year', $alumni->year_graduated)
                ->latest()->value('status');
        }

        return view('alumnus.my-yearbooks', compact(
            'alumni', 'profile', 'yearbooks', 'yearbookCount', 'yearbookJson', 'yearbookRequestStatus'
        ));
    }

    public function profile()
    {
        $alumni  = $this->ensureAlumni();
        $profile = AlumnusProfile::where('alumni_id', $alumni->id)->first();

        $checks = [
            'Basic Information'   => $profile && $profile->first_name && $profile->last_name,
            'Education Details'   => $alumni->strand && $alumni->year_graduated,
            'Contact Information' => $profile && $profile->mobile,
            'Career Information'  => $profile && $profile->employment_status,
        ];

        // Sections the alumnus can choose from (grouped by strand), plus their own.
        $sectionsByStrand = [];
        foreach (Section::orderBy('name')->get() as $s) {
            $sectionsByStrand[$s->strand][] = $s->name;
        }
        $mySection = $alumni->section ?? '';

        return view('alumnus.profile', compact(
            'alumni', 'profile', 'checks', 'sectionsByStrand', 'mySection'
        ));
    }

    public function settings()
    {
        $alumni  = $this->ensureAlumni();
        $profile = AlumnusProfile::where('alumni_id', $alumni->id)->first();

        return view('alumnus.settings', compact('alumni', 'profile'));
    }

    public function updateProfile(Request $request)
    {
        $alumni = $this->ensureAlumni();

        $data = $request->validate([
            'first_name'        => 'required|string|max:100',
            'last_name'         => 'required|string|max:100',
            'date_of_birth'     => 'nullable|date',
            'gender'            => 'nullable|in:Male,Female,Prefer not to say',
            'strand'            => 'required|in:STEM,ABM,HUMSS,GAS,TVL',
            'section'           => 'nullable|string|max:80',
            'year_graduated'    => 'required|digits:4|integer|min:1990|max:2099',
            'student_id'        => 'nullable|string|max:50',
            'motto'             => 'nullable|string|max:200',
            'parent_guardian'   => 'nullable|string|max:255',
            'ambition'          => 'nullable|string|max:255',
            'email'             => 'required|email|max:255',
            'mobile'            => 'nullable|string|max:30',
            'alt_number'        => 'nullable|string|max:30',
            'address'           => 'nullable|string|max:255',
            'employment_status' => 'nullable|in:Employed,Self-employed,Unemployed,Student,Others',
            'company'           => 'nullable|string|max:255',
            'position'          => 'nullable|string|max:255',
            'photo'             => 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096',
            'remove_photo'      => 'nullable|in:0,1',
        ]);

        $alumni->update([
            'name'            => trim($data['first_name'] . ' ' . $data['last_name']),
            'email'           => $data['email'],
            'strand'          => $data['strand'],
            'section'         => $data['section'] ?? null,
            'year_graduated'  => $data['year_graduated'],
            'motto'           => $data['motto'] ?? null,
            'birthdate'       => $data['date_of_birth'] ?? null,
            'address'         => $data['address'] ?? null,
            'parent_guardian' => $data['parent_guardian'] ?? null,
            'ambition'        => $data['ambition'] ?? null,
        ]);

        $existing = AlumnusProfile::where('alumni_id', $alumni->id)->first();

        if ($request->input('remove_photo') == '1') {
            if ($existing?->photo) Storage::disk('public')->delete($existing->photo);
            if ($alumni->photo)    Storage::disk('public')->delete($alumni->photo);
            $data['photo'] = null;
            $alumni->update(['photo' => null]);
        }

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

    public function downloadYearbook($id)
    {
        $yb     = Yearbook::findOrFail($id);
        $alumni = $this->ensureAlumni();

        if ($yb->batch_year != $alumni->year_graduated) {
            abort(403, 'You can only download yearbooks for your own batch.');
        }

        $yb->increment('downloads');

        $path = Storage::disk('public')->path($yb->file_path);

        return response()->download($path, $yb->file_name);
    }

    // Same batch-ownership check as downloadYearbook(), but serves the PDF
    // inline (no forced download) so it can be shown in the in-app preview modal.
    public function viewYearbook($id)
    {
        $yb     = Yearbook::findOrFail($id);
        $alumni = $this->ensureAlumni();

        if ($yb->batch_year != $alumni->year_graduated) {
            abort(403, 'You can only view yearbooks for your own batch.');
        }

        $path = Storage::disk('public')->path($yb->file_path);

        return response()->file($path, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . $yb->file_name . '"',
        ]);
    }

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