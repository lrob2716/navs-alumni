<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use App\Models\Alumni;
use App\Models\Strand;
use App\Models\Yearbook;
use App\Services\YearbookNotifier;

class YearbookController extends Controller
{
    public function index()
    {
        $yearbooks = Yearbook::orderByDesc('batch_year')->orderByDesc('updated_at')->get()->map(fn($yb) => [
            'id'         => $yb->id,
            'title'      => $yb->title,
            'batch_year' => $yb->batch_year,
            // Builder titles read "Yearbook 2024 – STEM"; the part after the dash is the strand.
            'strand'     => str_contains($yb->title, ' – ') ? trim(explode(' – ', $yb->title, 2)[1]) : '',
            'size'       => $yb->file_size_label,
            'downloads'  => $yb->downloads,
            'updated'    => $yb->updated_at?->format('M d, Y') ?? '—',
        ])->all();

        $availableBatches = Alumni::whereNotNull('year_graduated')
            ->distinct()
            ->orderByDesc('year_graduated')
            ->pluck('year_graduated')
            ->all();

        $strands = Strand::orderBy('code')->pluck('code')->all();

        return view('admin.yearbook', compact('yearbooks', 'availableBatches', 'strands'));
    }

    /** Publish a ready-made PDF for a batch. */
    public function store(Request $request)
    {
        $data = $request->validate([
            'yearbook_file' => 'required|file|mimes:pdf|max:51200',
            'batch_year'    => 'required|digits:4|integer|min:1990|max:2099',
        ]);

        $file     = $request->file('yearbook_file');
        $year     = (int) $data['batch_year'];
        $fileName = 'yearbook_' . $year . '_' . time() . '.pdf';
        $path     = $file->storeAs('yearbooks', $fileName, 'public');

        $yearbook = Yearbook::create([
            'title'      => 'Yearbook ' . $year,
            'batch_year' => $year,
            'file_path'  => $path,
            'file_name'  => $fileName,
            'file_size'  => $file->getSize(),
        ]);

        $notified = YearbookNotifier::announce($year, $yearbook);

        return redirect()->route('yearbook.index')
            ->with('success', "Yearbook {$year} uploaded successfully." . YearbookNotifier::summary($notified));
    }

    public function download($id)
    {
        $yb = Yearbook::findOrFail($id);

        abort_unless(Storage::disk('public')->exists($yb->file_path), 404, 'The yearbook file is missing. Please publish it again.');

        $yb->increment('downloads');

        return response()->download(Storage::disk('public')->path($yb->file_path), $yb->file_name);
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

        $yearbooks = Yearbook::whereIn('id', $data['ids'])->get();
        foreach ($yearbooks as $yb) {
            Storage::disk('public')->delete($yb->file_path);
            $yb->delete();
        }

        $count = $yearbooks->count();

        return response()->json([
            'success' => true,
            'deleted' => $count,
            'message' => $count . ' yearbook' . ($count === 1 ? '' : 's') . ' deleted.',
        ]);
    }
}
