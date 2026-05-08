<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Strand;
use Illuminate\Support\Facades\DB;

class StrandController extends Controller
{
    /**
     * Show all strands — graduates counted live from the alumni table.
     */
    public function index()
    {
        // Count alumni per strand directly from the alumni table
        $graduateCounts = DB::table('alumni')
            ->select('strand', DB::raw('count(*) as total'))
            ->groupBy('strand')
            ->pluck('total', 'strand'); // e.g. ['STEM' => 3, 'ABM' => 1]

        $strands = Strand::orderBy('code')->get()->map(function ($s) use ($graduateCounts) {
            $liveCount = $graduateCounts->get($s->code, 0); // live count from alumni table
            return [
                'id'        => $s->id,
                'code'      => $s->code,
                'name'      => $s->name,
                'graduates' => $liveCount,
                'icon'      => $s->icon,
                'color'     => strtolower($s->code),
            ];
        })->toArray();

        $totalStrands   = count($strands);
        $totalGraduates = collect($strands)->sum('graduates');
        $topStrand      = collect($strands)->sortByDesc('graduates')->first();
        $avgGraduates   = $totalStrands > 0 ? round($totalGraduates / $totalStrands) : 0;

        return view('admin.strands', compact(
            'strands',
            'totalStrands',
            'totalGraduates',
            'topStrand',
            'avgGraduates'
        ));
    }

    /**
     * Store a new strand.
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'code' => 'required|string|max:20|unique:strands,code',
            'name' => 'required|string|max:255',
            'icon' => 'nullable|string|max:100',
        ]);

        $data['icon']      = $data['icon'] ?? 'fa-graduation-cap';
        $data['graduates'] = 0; // always 0 on create — live count from alumni table

        Strand::create($data);

        return redirect()->route('strands.index')
                         ->with('success', 'Strand added successfully.');
    }

    /**
     * Update an existing strand.
     */
    public function update(Request $request, $id)
    {
        $strand = Strand::findOrFail($id);

        $data = $request->validate([
            'code' => 'required|string|max:20|unique:strands,code,' . $id,
            'name' => 'required|string|max:255',
            'icon' => 'nullable|string|max:100',
        ]);

        $data['icon'] = $data['icon'] ?? $strand->icon ?? 'fa-graduation-cap';

        $strand->update($data);

        return redirect()->route('strands.index')
                         ->with('success', 'Strand updated successfully.');
    }

    /**
     * Delete a strand.
     */
    public function destroy($id)
    {
        $strand = Strand::findOrFail($id);
        $strand->delete();

        return redirect()->route('strands.index')
                         ->with('success', 'Strand deleted successfully.');
    }
}