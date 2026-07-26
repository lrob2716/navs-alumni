<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Schema;
use App\Models\Yearbook;
use App\Models\Alumni;
use App\Models\YearbookRequest;
use App\Models\Conversation;
use App\Models\Message;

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

        $yearbook = Yearbook::create([
            'title'      => 'Yearbook ' . $year,
            'batch_year' => $year,
            'file_path'  => $path,
            'file_name'  => $fileName,
            'file_size'  => $file->getSize(),
        ]);

        $notified = $this->notifyBatchAlumni($year, $yearbook);
        $totalNotified = $notified['requesters'] + $notified['others'];

        $successMsg = 'Yearbook ' . $year . ' uploaded successfully.';
        if ($totalNotified > 0) {
            $successMsg .= " {$totalNotified} alumnus" . ($totalNotified === 1 ? '' : 'es')
                . " " . ($totalNotified === 1 ? 'was' : 'were') . " automatically notified.";
        }

        return redirect()->route('yearbook.index')->with('success', $successMsg);
    }

    // ─── Auto-notify the whole batch when a yearbook is published ─────────────
    // Same behavior as YearbookGeneratorController::notifyBatchAlumni() — kept
    // here too since this manual-upload path is a separate publish route that
    // should notify alumni exactly the same way the AI Builder's publish does.
    private function notifyBatchAlumni(int $batchYear, Yearbook $yearbook): array
    {
        $downloadUrl = route('alumnus.yearbook.download', $yearbook->id);
        $requesterIds = [];
        $notifiedRequesters = 0;

        if (Schema::hasTable('yearbook_requests')) {
            $requests = YearbookRequest::where('batch_year', $batchYear)
                ->where('status', 'pending')
                ->get();

            foreach ($requests as $req) {
                $req->update(['status' => 'approved']);
                $this->sendAlumnusMessage(
                    $req->alumni_id,
                    "Good news! Your requested Yearbook for Batch {$batchYear} has just been published. "
                    . "You can download it now from the My Yearbooks tab, or here: {$downloadUrl}"
                );
                $notifiedRequesters++;
            }

            $requesterIds = YearbookRequest::where('batch_year', $batchYear)->pluck('alumni_id')->toArray();
        }

        $others = Alumni::where('year_graduated', $batchYear)
            ->whereNotIn('id', $requesterIds)
            ->get();

        $notifiedOthers = 0;
        foreach ($others as $alumnus) {
            $this->sendAlumnusMessage(
                $alumnus->id,
                "Your Batch {$batchYear} yearbook is now ready! You can view or download it from the My Yearbooks tab, or here: {$downloadUrl}"
            );
            $notifiedOthers++;
        }

        return ['requesters' => $notifiedRequesters, 'others' => $notifiedOthers];
    }

    private function sendAlumnusMessage(int $alumniId, string $body): void
    {
        $conversation = Conversation::firstOrCreate(
            ['alumni_id' => $alumniId],
            ['status' => 'open', 'last_message_at' => now()]
        );

        if ($conversation->status === 'closed') {
            $conversation->update(['status' => 'open']);
        }

        Message::create([
            'conversation_id' => $conversation->id,
            'sender_id'       => 1,
            'sender_role'     => 'admin',
            'body'            => $body,
            'is_read'         => false,
        ]);

        $conversation->update(['last_message_at' => now()]);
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