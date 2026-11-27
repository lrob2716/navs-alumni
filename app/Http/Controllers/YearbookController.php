<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use App\Models\AuditLog;
use App\Models\Setting;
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
            'strand'     => $yb->strand ?? '',
            'status'     => $yb->status ?? Yearbook::PUBLISHED,
            'size'       => $yb->file_size_label,
            'downloads'  => $yb->downloads,
            'updated'    => $yb->updated_at?->format('M d, Y') ?? '—',
        ])->all();

        // Chosen by the administrators in Settings → Batch years.
        $availableBatches = Setting::batchYears();

        $strands = Strand::orderBy('code')->pluck('code')->all();

        return view('admin.yearbook', compact('yearbooks', 'availableBatches', 'strands'));
    }

    /** Publish a ready-made PDF for a batch. */
    public function store(Request $request)
    {
        $this->requirePublishPermission();

        $data = $request->validate([
            'yearbook_file' => 'required|file|mimes:pdf|max:51200',
            'batch_year'    => ['required', 'integer', \Illuminate\Validation\Rule::in(Setting::batchYears())],
        ], [
            'batch_year.in' => 'Choose a year from the list. Years are added in Settings → Batch years.',
        ]);

        $file     = $request->file('yearbook_file');
        $year     = (int) $data['batch_year'];
        $fileName = 'yearbook_' . $year . '_' . time() . '.pdf';
        $path     = $file->storeAs('yearbooks', $fileName, Yearbook::DISK);

        $yearbook = Yearbook::create([
            'title'      => 'Yearbook ' . $year,
            'batch_year' => $year,
            'file_path'  => $path,
            'file_name'  => $fileName,
            'file_size'  => $file->getSize(),
            'status'     => Yearbook::PUBLISHED,
            'published_at' => now(),
        ]);

        $notified = YearbookNotifier::announceAfterResponse($year, $yearbook);
        AuditLog::record('yearbook.uploaded', "Uploaded and published {$yearbook->title} (ready-made PDF)", $yearbook, ['file' => $fileName] + $notified);

        return redirect()->route('yearbook.index')
            ->with('success', "Yearbook {$year} uploaded successfully." . YearbookNotifier::summary($notified));
    }

    public function download($id)
    {
        $yb = Yearbook::findOrFail($id);

        abort_unless($yb->fileExists(), 404, 'The yearbook file is missing. Please publish it again.');

        $yb->countDownload();

        return response()->download($yb->absolutePath(), $yb->file_name);
    }

    /**
     * Withdraw a published yearbook from alumni, or put it back. The file stays
     * in the library either way. When it comes back, the batch is not messaged
     * again, but alumni who asked for it while it was hidden are.
     */
    public function toggleStatus($id)
    {
        $this->requirePublishPermission();

        $yb = Yearbook::findOrFail($id);

        if ($yb->isPublished()) {
            $yb->update(['status' => Yearbook::UNPUBLISHED]);
            AuditLog::record('yearbook.unpublished', "Unpublished {$yb->title}: hidden from alumni", $yb);
            $msg = "{$yb->title} is unpublished. Alumni can no longer see or download it; it stays here in the library.";
        } else {
            $hiddenSince = $yb->updated_at;   // set when it was unpublished
            $yb->update(['status' => Yearbook::PUBLISHED, 'published_at' => now()]);
            $notified = YearbookNotifier::announceAfterResponse((int) $yb->batch_year, $yb, true, $hiddenSince);
            AuditLog::record('yearbook.republished', "Published {$yb->title} again", $yb, $notified);
            $msg = "{$yb->title} is published again. Alumni of that batch can open it." . YearbookNotifier::summary($notified);
        }

        return request()->expectsJson()
            ? response()->json(['success' => true, 'status' => $yb->status, 'message' => $msg])
            : redirect()->route('yearbook.index')->with('success', $msg);
    }

    public function destroy($id)
    {
        $this->requirePublishPermission();

        $yb = Yearbook::findOrFail($id);
        $yb->deleteFile();
        $yb->delete();
        AuditLog::record('yearbook.deleted', "Deleted {$yb->title} and its PDF", $yb, ['batch_year' => $yb->batch_year, 'file' => $yb->file_name]);

        return redirect()->route('yearbook.index')
                         ->with('success', $yb->title . ' deleted successfully.');
    }

    public function bulkDestroy(Request $request)
    {
        $this->requirePublishPermission();

        $data = $request->validate([
            'ids'   => 'required|array|min:1',
            'ids.*' => 'integer',
        ]);

        $yearbooks = Yearbook::whereIn('id', $data['ids'])->get();
        foreach ($yearbooks as $yb) {
            $yb->deleteFile();
            $yb->delete();
            AuditLog::record('yearbook.deleted', "Deleted {$yb->title} and its PDF (bulk delete)", $yb, ['batch_year' => $yb->batch_year, 'file' => $yb->file_name]);
        }

        $count = $yearbooks->count();

        return response()->json([
            'success' => true,
            'deleted' => $count,
            'message' => $count . ' yearbook' . ($count === 1 ? '' : 's') . ' deleted.',
        ]);
    }
}
