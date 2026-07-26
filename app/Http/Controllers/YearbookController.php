<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use App\Models\Yearbook;
use App\Models\Alumni;

class YearbookController extends Controller
{
    public function index()
    {
        $yearbooks = Yearbook::latest('batch_year')->get()->map(function ($yb) {
            return [
                'id'        => $yb->id,
                'title'     => $yb->title,
                'batch'     => 'Batch ' . $yb->batch_year,
                'size'      => $yb->file_size_label,
                'file'      => $yb->file_name,
                'color'     => $yb->color,
                'downloads' => $yb->downloads,
            ];
        })->toArray();

        $totalFiles     = count($yearbooks);
        $totalSizeMB    = round(Yearbook::sum('file_size') / (1024 * 1024), 1);
        $latestBatch    = Yearbook::max('batch_year');
        $totalDownloads = Yearbook::sum('downloads');

        $availableBatches = Alumni::whereNotNull('year_graduated')
            ->distinct()
            ->orderByDesc('year_graduated')
            ->pluck('year_graduated')
            ->toArray();

        return view('admin.yearbook', compact(
            'yearbooks',
            'totalFiles',
            'totalSizeMB',
            'latestBatch',
            'totalDownloads',
            'availableBatches'
        ));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'yearbook_file' => 'required|file|mimes:pdf|max:51200',
            'batch_year'    => 'required|digits:4|integer|min:1990|max:2099',
        ]);

        $file     = $request->file('yearbook_file');
        $year     = $data['batch_year'];
        $fileName = 'yearbook_' . $year . '_' . time() . '.pdf';
        $path     = $file->storeAs('yearbooks', $fileName, 'public');

        Yearbook::create([
            'title'      => 'Yearbook ' . $year,
            'batch_year' => $year,
            'file_path'  => $path,
            'file_name'  => $fileName,
            'file_size'  => $file->getSize(),
        ]);

        return redirect()->route('yearbook.index')
                         ->with('success', 'Yearbook ' . $year . ' uploaded successfully.');
    }

    public function download($id)
    {
        $yb = Yearbook::findOrFail($id);
        $yb->increment('downloads');

        $path = Storage::disk('public')->path($yb->file_path);

        return response()->download($path, $yb->file_name);
    }

    public function destroy($id)
    {
        $yb = Yearbook::findOrFail($id);
        Storage::disk('public')->delete($yb->file_path);
        $yb->delete();

        return redirect()->route('yearbook.index')
                         ->with('success', $yb->title . ' deleted successfully.');
    }

    public function bulkDestroy(Request $request)
    {
        $data = $request->validate([
            'ids'   => 'required|array|min:1',
            'ids.*' => 'integer',
        ]);

        $count = 0;
        foreach (Yearbook::whereIn('id', $data['ids'])->get() as $yb) {
            Storage::disk('public')->delete($yb->file_path);
            $yb->delete();
            $count++;
        }

        return response()->json([
            'success' => true,
            'deleted' => $count,
            'message' => $count . ' yearbook' . ($count === 1 ? '' : 's') . ' deleted.',
        ]);
    }
}