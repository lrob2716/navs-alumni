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

        $alumniByStrand = DB::table('alumni')
            ->select('strand', 'name')
            ->orderBy('name')
            ->get()
            ->groupBy('strand')
            ->map(fn($group) => $group->pluck('name')->toArray());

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

    public function store(Request $request)
    {
        $data = $request->validate([
            'code' => 'required|string|max:20|unique:strands,code',
            'name' => 'required|string|max:255',
            'icon' => 'nullable|string|max:100',
        ]);

        $data['icon']      = $data['icon'] ?? 'fa-graduation-cap';
        $data['graduates'] = 0;

        Strand::create($data);

        return redirect()->route('strands.index')
                         ->with('success', 'Strand added successfully.');
    }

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

    public function destroy($id)
    {
        Strand::findOrFail($id)->delete();

        return redirect()->route('strands.index')
                         ->with('success', 'Strand deleted successfully.');
    }
}