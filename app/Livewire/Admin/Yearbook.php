<?php
// ═══════════════════════════════════════
// app/Livewire/Admin/Yearbook.php
// ═══════════════════════════════════════
namespace App\Livewire\Admin;

use Livewire\Component;
use App\Models\Yearbook as YearbookModel;

class Yearbook extends Component
{
    public function render()
    {
        $yearbooks = YearbookModel::latest('batch_year')->get()->map(fn($yb) => [
            'id'        => $yb->id,
            'title'     => $yb->title,
            'batch'     => 'Batch ' . $yb->batch_year,
            'size'      => $yb->file_size_label,
            'file'      => $yb->file_name,
            'color'     => $yb->color,
            'downloads' => $yb->downloads,
        ])->toArray();

        $totalFiles     = count($yearbooks);
        $totalSizeMB    = round(YearbookModel::sum('file_size') / (1024 * 1024), 1);
        $latestBatch    = YearbookModel::max('batch_year') ?? date('Y');
        $totalDownloads = YearbookModel::sum('downloads');

        return view('livewire.admin.yearbook', compact(
            'yearbooks', 'totalFiles', 'totalSizeMB', 'latestBatch', 'totalDownloads'
        ))->layout('layouts.app', ['pageTitle' => 'Yearbook Files']);
    }
}
