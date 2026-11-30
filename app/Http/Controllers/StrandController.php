<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Strand;
use Illuminate\Support\Facades\DB;

class StrandController extends Controller
{
    public function index()
    {
        $graduateCounts = DB::table('alumni')
            ->select('strand', DB::raw('count(*) as total'))
            ->groupBy('strand')
            ->pluck('total', 'strand');

        // For the details window: each graduate's name, batch year and whether
        // they have signed up for an account.
        $alumniByStrand = DB::table('alumni')
            ->select('strand', 'name', 'year_graduated', 'user_id')
            ->orderBy('name')
            ->get()
            ->groupBy('strand')
            ->map(fn($group) => $group->map(fn($a) => [
                'name'    => $a->name,
                'year'    => $a->year_graduated ? (int) $a->year_graduated : null,
                'account' => $a->user_id !== null,
            ])->values()->all());

        $strands = Strand::orderBy('code')->get()->map(function ($s) use ($graduateCounts, $alumniByStrand) {
            return [
                'id'        => $s->id,
                'code'      => $s->code,
                'name'      => $s->name,
                'graduates' => $graduateCounts->get($s->code, 0),
                'icon'      => $s->icon,
                'color'     => strtolower($s->code),
                'alumni'    => $alumniByStrand->get($s->code, []),
            ];
        })->toArray();

        $totalStrands   = count($strands);
        $totalGraduates = collect($strands)->sum('graduates');
        // No "top strand" until some strand has graduates (otherwise the first
        // strand in the list would be named the top one with 0).
        $topStrand      = $totalGraduates > 0 ? collect($strands)->sortByDesc('graduates')->first() : null;
        $avgGraduates   = $totalStrands > 0 ? round($totalGraduates / $totalStrands) : 0;

        return view('admin.strands', compact(
            'strands',
            'totalStrands',
            'totalGraduates',
            'topStrand',
            'avgGraduates'
        ));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'code' => 'required|string|max:20|alpha_dash|unique:strands,code',
            'name' => 'required|string|max:255',
            'icon' => ['nullable', 'string', 'max:100', 'regex:/^fa-[a-z0-9-]+$/'],   // a Font Awesome icon name
        ]);

        $data['icon']      = $data['icon'] ?? 'fa-graduation-cap';
        $data['graduates'] = 0;

        Strand::create($data);

        return redirect()->route('strands.index')
                         ->with('success', 'Strand added successfully.');
    }

    public function update(Request $request, $id)
    {
        $strand  = Strand::findOrFail($id);
        $oldCode = $strand->code;

        $data = $request->validate([
            'code' => 'required|string|max:20|alpha_dash|unique:strands,code,' . $id,
            'name' => 'required|string|max:255',
            'icon' => ['nullable', 'string', 'max:100', 'regex:/^fa-[a-z0-9-]+$/'],   // a Font Awesome icon name
        ]);

        $data['icon'] = $data['icon'] ?? $strand->icon ?? 'fa-graduation-cap';

        // Everything that refers to the strand by its code follows a rename.
        DB::transaction(function () use ($strand, $data) {
            if ($data['code'] !== $strand->code) {
                foreach (['alumni', 'alumnus_profiles', 'sections', 'yearbook_sections', 'yearbooks'] as $table) {
                    DB::table($table)->where('strand', $strand->code)->update(['strand' => $data['code']]);
                }
                // Strand editions are titled "Yearbook 2024 – STEM"; publishing again
                // finds the edition to replace by that title.
                foreach (DB::table('yearbooks')->where('strand', $data['code'])->get(['id', 'title']) as $yb) {
                    $suffix = ' – ' . $strand->code;
                    if (str_ends_with($yb->title, $suffix)) {
                        DB::table('yearbooks')->where('id', $yb->id)
                            ->update(['title' => substr($yb->title, 0, -strlen($suffix)) . ' – ' . $data['code']]);
                    }
                }
            }
            $strand->update($data);
        });
        \App\Models\AuditLog::record('strand.updated', "Updated the strand {$data['code']}" . ($data['code'] !== $oldCode ? " (renamed from {$oldCode})" : ''), $strand);

        return redirect()->route('strands.index')
                         ->with('success', 'Strand updated successfully.');
    }

    public function destroy($id)
    {
        $strand = Strand::findOrFail($id);

        $graduates = DB::table('alumni')->where('strand', $strand->code)->count();
        if ($graduates > 0) {
            return redirect()->route('strands.index')
                ->with('error', "{$strand->code} still has {$graduates} alumni record(s). Move or delete them before removing the strand.");
        }

        $strand->delete();
        \App\Models\AuditLog::record('strand.deleted', "Deleted the strand {$strand->code}", $strand);

        return redirect()->route('strands.index')
                         ->with('success', 'Strand deleted successfully.');
    }
}