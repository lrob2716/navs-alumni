<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Strand;

class StrandController extends Controller
{
    /**
     * Show all strands.
     */
    public function index()
    {
        $strands = Strand::orderBy('graduates', 'desc')->get()->map(function ($s) {
            return [
                'id'        => $s->id,
                'code'      => $s->code,
                'name'      => $s->name,
                'graduates' => $s->graduates,
                'icon'      => $s->icon,
                'color'     => strtolower($s->code),
            ];
        })->toArray();

        $totalStrands    = count($strands);
        $totalGraduates  = collect($strands)->sum('graduates');
        $topStrand       = collect($strands)->sortByDesc('graduates')->first();
        $avgGraduates    = $totalStrands > 0 ? round($totalGraduates / $totalStrands) : 0;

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
            'code'       => 'required|string|max:20|unique:strands,code',
            'name'       => 'required|string|max:255',
            'graduates'  => 'required|integer|min:0',
            'icon'       => 'nullable|string|max:100',
        ]);

        $data['icon'] = $data['icon'] ?? 'fa-graduation-cap';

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
            'code'      => 'required|string|max:20|unique:strands,code,' . $id,
            'name'      => 'required|string|max:255',
            'graduates' => 'required|integer|min:0',
            'icon'      => 'nullable|string|max:100',
        ]);

        $data['icon'] = $data['icon'] ?? 'fa-graduation-cap';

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