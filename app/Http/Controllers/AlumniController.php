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
use App\Models\AuditLog;
use App\Models\User;
use App\Models\Strand;

class AlumniController extends Controller
{
    /** Filters from the query string, shared by the list, export and report. */
    private function filters(Request $request): array
    {
        return [
            'strand' => (string) $request->query('strand', ''),
            'year'   => preg_match('/^\d{4}$/', (string) $request->query('year')) ? (string) $request->query('year') : '',
            'q'      => mb_substr(trim((string) $request->query('q', '')), 0, 80),
        ];
    }

    private function filteredQuery(array $f)
    {
        return Alumni::query()
            ->when($f['strand'] !== '', fn($w) => $w->where('strand', $f['strand']))
            ->when($f['year'] !== '', fn($w) => $w->where('year_graduated', $f['year']))
            ->when($f['q'] !== '', fn($w) => $w->where(fn($x) => $x
                ->where('name', 'like', "%{$f['q']}%")
                ->orWhere('email', 'like', "%{$f['q']}%")));
    }

    public function index(Request $request)
    {
        $f = $this->filters($request);

        // Paged on the server so the page stays fast as records grow.
        $page = $this->filteredQuery($f)->with('user:id,status')
            ->latest()->paginate(25)->withQueryString();

        $alumni = collect($page->items())->map(fn($a) => [
            'id'             => $a->id,
            'name'           => $a->name,
            'strand'         => $a->strand,
            'year'           => $a->year_graduated,
            'email'          => $a->email,
            'achievements'   => $a->achievements,
            'photo_url'      => $a->photo_url,
            'initials'       => $a->initials,
            'has_account'    => (bool) $a->user_id,
            'account_status' => $a->user?->status,
        ])->all();

        $years = Alumni::whereNotNull('year_graduated')->distinct()->orderByDesc('year_graduated')->pluck('year_graduated')->all();

        $totalCount    = Alumni::count();
        $strandCount   = Alumni::distinct('strand')->count('strand');
        $latestBatch   = $years[0] ?? null;
        $batchCount    = $latestBatch ? Alumni::where('year_graduated', $latestBatch)->count() : 0;
        $verifiedCount = Alumni::whereNotNull('user_id')->count();
        $filters       = $f;

        return view('admin.alumni', compact(
            'alumni', 'page', 'filters', 'totalCount', 'verifiedCount',
            'strandCount', 'batchCount', 'latestBatch', 'years'
        ));
    }

    // ─── Export, report, import ────────────────────────────────────────────

    private const EXPORT_COLUMNS = ['First name', 'Last name', 'Email', 'Strand', 'Year graduated', 'Section', 'Portal account', 'Achievements'];

    private function exportRows(array $f): \Generator
    {
        foreach ($this->filteredQuery($f)->with('user:id,status')->orderByDesc('year_graduated')->orderBy('strand')->orderBy('name')->cursor() as $a) {
            [$first, $last] = array_pad(explode(' ', (string) $a->name, 2), 2, '');
            yield array_map([self::class, 'safeCell'], [$first, $last, $a->email, $a->strand, $a->year_graduated, $a->section ?? '',
                   $a->user ? ucfirst($a->user->status) : 'None', $a->achievements ?? '']);
        }
    }

    /**
     * A value that starts like a formula (=, +, -, @, tab, return) is prefixed
     * with an apostrophe so Excel shows it as text instead of running it.
     */
    public static function safeCell($value)
    {
        if (is_string($value) && $value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'" . $value;
        }
        return $value;
    }

    /** Download the (filtered) list as Excel (.xlsx) or CSV that opens correctly in Excel. */
    public function export(Request $request)
    {
        $f      = $this->filters($request);
        $format = $request->query('format') === 'csv' ? 'csv' : 'xlsx';
        $name   = 'NAVS_Alumni_' . ($f['year'] ?: 'all') . ($f['strand'] ? '_' . $f['strand'] : '') . '_' . now()->format('Y-m-d');

        AuditLog::record('alumni.exported', 'Exported the alumni list (' . strtoupper($format) . ')', null, $f);

        if ($format === 'csv') {
            return response()->streamDownload(function () use ($f) {
                $out = fopen('php://output', 'w');
                fwrite($out, "\xEF\xBB\xBF");               // BOM: Excel reads it as UTF-8 (ñ, é)
                fputcsv($out, self::EXPORT_COLUMNS);
                foreach ($this->exportRows($f) as $row) fputcsv($out, $row);
                fclose($out);
            }, $name . '.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
        }

        $book  = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $book->getActiveSheet()->setTitle('Alumni');
        $sheet->fromArray(self::EXPORT_COLUMNS, null, 'A1');
        $r = 2;
        foreach ($this->exportRows($f) as $row) {
            // Write every cell as text so nothing is ever evaluated as a formula.
            foreach (array_values($row) as $c => $value) {
                $sheet->setCellValueExplicit([$c + 1, $r], (string) $value, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            }
            $r++;
        }
        $sheet->getStyle('A1:H1')->getFont()->setBold(true);
        $sheet->freezePane('A2');
        foreach (range('A', 'H') as $col) { $sheet->getColumnDimension($col)->setAutoSize(true); }

        return response()->streamDownload(function () use ($book) {
            (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($book))->save('php://output');
        }, $name . '.xlsx', ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }

    /** Printable alumni directory (PDF), grouped by batch and strand. */
    public function report(Request $request)
    {
        $f = $this->filters($request);
        $groups = $this->filteredQuery($f)->orderByDesc('year_graduated')->orderBy('strand')->orderBy('name')
            ->get(['name', 'email', 'strand', 'year_graduated', 'section', 'user_id'])
            ->groupBy(fn($a) => $a->year_graduated . '|' . $a->strand);

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('admin.reports.alumni-directory', [
            'groups'  => $groups,
            'filters' => $f,
            'total'   => $groups->flatten()->count(),
        ])->setPaper('a4');

        AuditLog::record('alumni.reported', 'Printed the alumni directory report', null, $f);

        return $pdf->stream('NAVS_Alumni_Directory_' . now()->format('Y-m-d') . '.pdf');
    }

    /** A blank CSV with the expected columns, to fill in Excel. */
    public function importTemplate()
    {
        return response()->streamDownload(function () {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['first_name', 'last_name', 'email', 'strand', 'year_graduated', 'section']);
            fputcsv($out, ['Juan', 'Dela Cruz', 'juan.delacruz@example.com', Strand::orderBy('code')->value('code') ?? 'STEM', date('Y') - 1, '']);
            fclose($out);
        }, 'NAVS_alumni_import_template.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function importForm()
    {
        return view('admin.alumni-import', ['preview' => null, 'strands' => Strand::orderBy('code')->pluck('code')->all()]);
    }

    /** Step 1: read the file and show every row with what will happen to it. Nothing is saved yet. */
    public function importPreview(Request $request, \App\Support\AlumniImport $import)
    {
        $request->validate(['file' => 'required|file|mimes:csv,txt,xlsx,xls|max:5120']);

        $preview = $import->read($request->file('file')->getRealPath(), $request->file('file')->getClientOriginalExtension());
        if (isset($preview['error'])) {
            return back()->with('error', $preview['error']);
        }

        $token = Str::random(32);
        session(["alumni_import.$token" => collect($preview['rows'])->where('status', 'new')->values()->all()]);

        return view('admin.alumni-import', [
            'preview' => $preview + ['token' => $token, 'file' => $request->file('file')->getClientOriginalName()],
            'strands' => Strand::orderBy('code')->pluck('code')->all(),
        ]);
    }

    /** Step 2: save the rows that passed the checks, all at once. */
    public function importConfirm(Request $request)
    {
        $token = (string) $request->input('token');
        $rows  = session()->pull("alumni_import.$token");
        if (!$rows) {
            return redirect()->route('alumni.import')->with('error', 'That preview has expired. Please upload the file again.');
        }

        $created = 0;
        DB::transaction(function () use ($rows, &$created) {
            foreach ($rows as $row) {
                // Checked again in case someone added the same email meanwhile.
                if (Alumni::where('email', $row['email'])->exists()) continue;
                Alumni::create([
                    'name'           => trim($row['first_name'] . ' ' . $row['last_name']),
                    'email'          => $row['email'],
                    'strand'         => $row['strand'],
                    'year_graduated' => $row['year_graduated'],
                    'section'        => $row['section'] ?: null,
                ]);
                $created++;
            }
        });

        AuditLog::record('alumni.imported', "Imported {$created} alumni record(s) from a spreadsheet", null, ['rows' => $created]);

        return redirect()->route('alumni.index')->with('success', "{$created} alumni record" . ($created === 1 ? '' : 's') . ' imported. Graduates with these emails can now register and sign in straight away.');
    }

    /** Deactivate a portal account (it can no longer sign in) or turn it back on. */
    public function toggleAccount($id)
    {
        $alumni = Alumni::findOrFail($id);
        $user   = $alumni->user_id ? User::where('id', $alumni->user_id)->where('role', 'alumnus')->first() : null;
        abort_unless($user && in_array($user->status, ['active', 'inactive'], true), 404);

        $deactivate = $user->status === 'active';
        $user->update(['status' => $deactivate ? 'inactive' : 'active']);
        AuditLog::record($deactivate ? 'account.deactivated' : 'account.reactivated',
            ($deactivate ? 'Deactivated' : 'Reactivated') . " the portal account of {$alumni->name}", $user);

        return redirect()->back()->with('success', $deactivate
            ? "{$alumni->name}'s portal account is deactivated. Their record stays; they just can't sign in."
            : "{$alumni->name} can sign in again.");
    }

    public function store(Request $request)
    {
        $request->merge(['email' => Str::lower(trim((string) $request->email))]);
        $data = $request->validate([
            'first_name'     => 'required|string|max:100',
            'last_name'      => 'required|string|max:100',
            'email'          => ['required', 'email', 'unique:alumni,email',
                                 // A staff sign-in already uses it, so the graduate could never register.
                                 Rule::unique('users', 'email')->where(fn($q) => $q->whereIn('role', User::STAFF_ROLES))],
            'strand'         => ['required', Rule::exists('strands', 'code')],
            'year_graduated' => 'required|digits:4|integer|min:1990|max:2099',
            'achievements'   => 'nullable|string',
            'photo'          => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048|dimensions:max_width=8000,max_height=8000',
        ], [
            'email.unique' => 'This email is already used by an alumni record or a staff account.',
        ]);

        $data['name'] = trim($data['first_name'] . ' ' . $data['last_name']);
        unset($data['first_name'], $data['last_name']);

        if ($request->hasFile('photo')) {
            $data['photo'] = $request->file('photo')->store('alumni_photos', 'public');
        }

        $record = Alumni::create($data);
        AuditLog::record('alumni.created', "Added the alumni record of {$record->name} (Batch {$record->year_graduated}, {$record->strand})", $record);

        return redirect()->route('alumni.index')->with('success', 'Alumni record added successfully.');
    }

    public function update(Request $request, $id)
    {
        $request->merge(['email' => Str::lower(trim((string) $request->email))]);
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
            'photo'          => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048|dimensions:max_width=8000,max_height=8000',
            'remove_photo'   => 'nullable|in:0,1',
        ], [
            'email.unique' => 'This email is already used by another alumni record or account.',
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

        AuditLog::record('alumni.updated', "Edited the alumni record of {$alumni->name}", $alumni, ['email' => $data['email'], 'strand' => $data['strand'], 'year' => $data['year_graduated']]);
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
        $user->signOutOtherSessions();
        AuditLog::record('account.password_reset', "Reset the password of {$alumni->name}", $user);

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
        AuditLog::record('alumni.deleted', "Deleted the alumni record of {$alumni->name}" . ($userId ? ' and their portal account' : ''), $alumni, ['email' => $alumni->email]);

        // The portal account belongs to this record; left behind, its next login
        // would come back as an empty alumnus.
        if ($userId) {
            User::where('id', $userId)->where('role', 'alumnus')->delete();
        }

        return redirect()->route('alumni.index')
                         ->with('success', 'Alumni record deleted successfully.');
    }
}
