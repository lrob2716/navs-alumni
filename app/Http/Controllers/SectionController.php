<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Section;

class SectionController extends Controller
{
    /** List sections, optionally filtered by strand (used by the Settings panel). */
    public function index(Request $request)
    {
        $request->validate(['strand' => 'nullable|string|max:50']);

        $query = Section::query();
        if ($request->strand) $query->where('strand', $request->strand);

        return response()->json([
            'sections' => $query->orderBy('strand')->orderBy('name')
                ->get(['id', 'strand', 'name']),
        ]);
    }

    /** Whole list as { STRAND: [names...] } — used by the yearbook builder dropdowns. */
    public function allMap()
    {
        $map = [];
        foreach (Section::orderBy('name')->get() as $s) {
            $map[$s->strand][] = $s->name;
        }
        return response()->json(['map' => $map]);
    }

    /** Section names for a single strand — used by the alumnus portal dropdown. */
    public function forStrand(Request $request)
    {
        $request->validate(['strand' => 'nullable|string|max:50']);

        $query = Section::query();
        if ($request->strand) $query->where('strand', $request->strand);

        return response()->json([
            'sections' => $query->orderBy('name')->pluck('name'),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'strand' => 'required|string|max:50',
            'name'   => 'required|string|max:80',
        ]);

        $section = Section::firstOrCreate([
            'strand' => trim($data['strand']),
            'name'   => trim($data['name']),
        ]);

        return response()->json([
            'success' => true,
            'section' => ['id' => $section->id, 'strand' => $section->strand, 'name' => $section->name],
        ]);
    }

    public function destroy($id)
    {
        Section::where('id', $id)->delete();
        return response()->json(['success' => true]);
    }
}