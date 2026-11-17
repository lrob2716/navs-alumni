<?php

namespace App\Http\Controllers\Alumnus;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use App\Models\Announcement;
use App\Models\Yearbook;
use App\Models\YearbookEvent;
use App\Models\YearbookRequest;
use App\Models\Alumni;
use App\Models\AlumnusProfile;
use App\Models\Section;
use App\Models\Strand;
use App\Services\YearbookBuilder;
use App\Support\YearbookPhotos;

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
                    'strand'         => Strand::orderBy('code')->value('code') ?? 'STEM',
                    'year_graduated' => date('Y'),
                ]);
            }
        }

        return $alumni;
    }

    public function dashboard()
    {
        $alumni  = $this->ensureAlumni();
        $profile = AlumnusProfile::where('alumni_id', $alumni->id)->first();
        $year    = $alumni->year_graduated;

        $yearbooks = Yearbook::visibleTo($alumni)->latest('updated_at')->get();
        $events    = YearbookEvent::where('batch_year', $year)->published()->withCount('photos')->get()->where('photos_count', '>', 0);

        $latest = Announcement::where('status', 'published')->latest()->take(4)->get();

        $stats = [
            'yearbooks'     => $yearbooks->count(),
            'events'        => $events->count(),
            'batchmates'    => Alumni::where('year_graduated', $year)->count(),
            'announcements' => Announcement::where('status', 'published')->where('created_at', '>=', now()->subDays(30))->count(),
        ];

        return view('alumnus.dashboard', [
            'alumni'      => $alumni,
            'profile'     => $profile,
            'stats'       => $stats,
            'latest'      => $latest,
            'yearbooks'   => $yearbooks,
            'eventsAlbum' => $events->isNotEmpty() ? ['events' => $events->count(), 'photos' => $events->sum('photos_count')] : null,
        ]);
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
        $year    = $alumni->year_graduated;

        $yearbooks = Yearbook::visibleTo($alumni)
            ->latest('updated_at')
            ->get()->map(fn($yb) => [
                'id'          => $yb->id,
                'title'       => $yb->title,
                'batch_year'  => $yb->batch_year,
                'is_my_batch' => true,
            ])->toArray();

        $yearbookCount = count($yearbooks);
        $yearbookJson  = $this->buildYearbookJson($yearbooks);

        // Status of this alumnus's own yearbook request for their batch, if any —
        // used by the UI to show a "Requested" / "Ready to view" badge.
        $yearbookRequestStatus = YearbookRequest::where('alumni_id', $alumni->id)
            ->where('batch_year', $year)
            ->latest()->value('status');

        // The year's events album (a separate document with the pictures of every event).
        $events      = YearbookEvent::where('batch_year', $year)->published()->withCount('photos')->get()->where('photos_count', '>', 0);
        $eventsAlbum = $events->isNotEmpty()
            ? ['events' => $events->count(), 'photos' => $events->sum('photos_count')]
            : null;

        return view('alumnus.my-yearbooks', compact(
            'alumni', 'profile', 'yearbooks', 'yearbookCount', 'yearbookJson', 'yearbookRequestStatus', 'eventsAlbum'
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

        // Strand, graduation year and email are shown read-only on the form and
        // decide which yearbooks the alumnus may open, so they are never taken
        // from the request.
        $data = $request->validate([
            'first_name'        => 'required|string|max:100',
            'last_name'         => 'required|string|max:100',
            'date_of_birth'     => 'nullable|date',
            'gender'            => 'nullable|in:Male,Female,Prefer not to say',
            'section'           => 'nullable|string|max:80',
            'student_id'        => 'nullable|string|max:50',
            'motto'             => 'nullable|string|max:200',
            'parent_guardian'   => 'nullable|string|max:255',
            'ambition'          => 'nullable|string|max:255',
            'mobile'            => 'nullable|string|max:30',
            'alt_number'        => 'nullable|string|max:30',
            'address'           => 'nullable|string|max:255',
            'employment_status' => 'nullable|in:Employed,Self-employed,Unemployed,Student,Others',
            'company'           => 'nullable|string|max:255',
            'position'          => 'nullable|string|max:255',
            'photo'             => 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096|dimensions:max_width=8000,max_height=8000',
            'remove_photo'      => 'nullable|in:0,1',
            'show_photo_to_batch' => 'nullable|in:0,1',
        ]);

        $alumni->update([
            'name'            => trim($data['first_name'] . ' ' . $data['last_name']),
            'section'         => $data['section'] ?? null,
            'motto'           => $data['motto'] ?? null,
            'birthdate'       => $data['date_of_birth'] ?? null,
            'address'         => $data['address'] ?? null,
            'parent_guardian' => $data['parent_guardian'] ?? null,
            'ambition'        => $data['ambition'] ?? null,
            'show_photo_to_batch' => ($data['show_photo_to_batch'] ?? '0') === '1',
        ]);

        $existing = AlumnusProfile::where('alumni_id', $alumni->id)->first();
        $oldPhotos = array_unique(array_filter([$existing?->photo, $alumni->photo]));

        if ($request->hasFile('photo')) {
            $path = $request->file('photo')->store('alumni_photos', 'public');
            YearbookPhotos::optimise(Storage::disk('public')->path($path));
            $data['photo'] = $path;
        } elseif ($request->input('remove_photo') == '1') {
            $data['photo'] = null;
        }

        if (array_key_exists('photo', $data)) {
            Storage::disk('public')->delete($oldPhotos);
            $alumni->update(['photo' => $data['photo']]);
        }

        unset($data['remove_photo'], $data['show_photo_to_batch']);

        AlumnusProfile::updateOrCreate(
            ['alumni_id' => $alumni->id],
            array_merge($data, [
                'email'          => $alumni->email,
                'strand'         => $alumni->strand,
                'year_graduated' => $alumni->year_graduated,
            ])
        );

        Auth::user()->update(['name' => $alumni->name]);

        return back()->with('success', 'Profile updated successfully.');
    }

    public function updatePassword(Request $request)
    {
        $request->validate([
            'current_password' => 'required|string',
            'new_password'     => ['required', 'string', 'confirmed', \Illuminate\Validation\Rules\Password::defaults()],
        ]);

        $user = Auth::user();
        if (!Hash::check($request->current_password, $user->password)) {
            return back()->with('error', 'Current password is incorrect.');
        }

        $user->update(['password' => Hash::make($request->new_password)]);
        $user->signOutOtherSessions($request->session()->getId());
        \App\Models\AuditLog::record('account.password_changed', "{$user->name} changed their password", $user);

        return back()->with('success', 'Password updated. You were signed out everywhere else.');
    }

    /** A yearbook of the alumnus's own batch (and strand, for a strand edition), or a 403/404. */
    private function ownYearbook($id): Yearbook
    {
        $yearbook = Yearbook::findOrFail($id);

        $this->ensureAlumni();
        abort_unless(\Illuminate\Support\Facades\Gate::allows('open-yearbook', $yearbook), 403, 'You can only open the yearbook of your own batch and strand.');
        abort_unless($yearbook->fileExists(), 404, 'This yearbook file is no longer available.');

        return $yearbook;
    }

    public function downloadYearbook($id)
    {
        $yearbook = $this->ownYearbook($id);
        $yearbook->increment('downloads');

        return response()->download($yearbook->absolutePath(), $yearbook->file_name);
    }

    // Serves the PDF inline (no forced download) for the in-app preview modal.
    public function viewYearbook($id)
    {
        $yearbook = $this->ownYearbook($id);

        return response()->file($yearbook->absolutePath(), [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . $yearbook->file_name . '"',
        ]);
    }

    /** The events album of the alumnus's own batch year (inline, or ?download=1). */
    public function eventsAlbum(Request $request, YearbookBuilder $builder)
    {
        $year = (int) $this->ensureAlumni()->year_graduated;
        $path = $year ? $builder->eventsAlbum($year, publishedOnly: true) : null;

        abort_unless($path, 404, 'No events album has been published for your batch yet.');

        $name = "NAVS_Events_Album_{$year}.pdf";

        return $request->boolean('download')
            ? response()->download($path, $name)
            : response()->file($path, ['Content-Type' => 'application/pdf', 'Content-Disposition' => "inline; filename=\"{$name}\""]);
    }

    private function buildYearbookJson(array $yearbooks): string
    {
        $json = [];
        foreach ($yearbooks as $yb) {
            $year = $yb['batch_year'];
            if (isset($json[$year])) {
                continue;
            }

            $strands = [];
            foreach (Alumni::where('year_graduated', $year)->orderBy('strand')->orderBy('name')->get()->groupBy('strand') as $strand => $members) {
                $strands[$strand] = $members->map(fn($m) => [
                    'initials' => $m->initials,
                    'name'     => $m->name,
                    // Hidden when the graduate chose not to show it (default for minors).
                    'photo'    => ($m->photo && $m->show_photo_to_batch) ? asset('storage/' . $m->photo) : null,
                ])->toArray();
            }
            $json[$year] = ['year' => $year, 'strands' => $strands];
        }

        return json_encode($json, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
    }
}
