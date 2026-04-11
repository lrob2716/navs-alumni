<?php

use Livewire\Component;
use App\Models\Yearbook as YearbookModel;

new class extends Component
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

        return view('components.admin.yearbook', compact(
            'yearbooks', 'totalFiles', 'totalSizeMB', 'latestBatch', 'totalDownloads'
        ))->layout('layouts.app', ['pageTitle' => 'Yearbook Files']);
    }
};
?>

<div>
    <div class="page-header">
        <div class="page-title-wrap">
            <h1 class="page-title">Yearbook Files</h1>
            <p class="page-subtitle">Upload, manage, and download digital yearbooks for each batch.</p>
        </div>
    </div>

    <div class="stats-grid" style="grid-template-columns:repeat(4,1fr);margin-bottom:28px;">
        <div class="stat-card" style="--delay:.05s;--card-top:linear-gradient(90deg,#9b1c1c,#c8960c);--card-orb:radial-gradient(circle,rgba(155,28,28,0.08),transparent 70%)">
            <div class="stat-top">
                <div class="stat-icon ic1"><i class="fa fa-book"></i></div>
                <span class="stat-trend trend-up"><i class="fa fa-arrow-up"></i> 1</span>
            </div>
            <span class="stat-num" data-target="{{ $totalFiles }}">0</span>
            <span class="stat-label">Total Yearbooks</span>
            <div class="stat-shimmer"></div>
        </div>
        <div class="stat-card" style="--delay:.12s;--card-top:linear-gradient(90deg,#2563eb,#60a5fa);--card-orb:radial-gradient(circle,rgba(37,99,235,0.08),transparent 70%)">
            <div class="stat-top">
                <div class="stat-icon" style="background:linear-gradient(135deg,rgba(37,99,235,.12),rgba(96,165,250,.06));color:#2563eb;border:1px solid rgba(37,99,235,.15);width:52px;height:52px;border-radius:14px;display:grid;place-items:center;font-size:20px;">
                    <i class="fa fa-hard-drive"></i>
                </div>
                <span class="stat-trend trend-up"><i class="fa fa-arrow-up"></i> 5%</span>
            </div>
            <span class="stat-num" data-target="{{ $totalSizeMB }}">0</span>
            <span class="stat-label">Total Size (MB)</span>
            <div class="stat-shimmer"></div>
        </div>
        <div class="stat-card" style="--delay:.19s;--card-top:linear-gradient(90deg,#16a34a,#4ade80);--card-orb:radial-gradient(circle,rgba(22,163,74,0.08),transparent 70%)">
            <div class="stat-top">
                <div class="stat-icon" style="background:linear-gradient(135deg,rgba(22,163,74,.12),rgba(74,222,128,.06));color:#16a34a;border:1px solid rgba(22,163,74,.15);width:52px;height:52px;border-radius:14px;display:grid;place-items:center;font-size:20px;">
                    <i class="fa fa-calendar"></i>
                </div>
                <span class="stat-trend trend-up"><i class="fa fa-arrow-up"></i> 1</span>
            </div>
            <span class="stat-num" data-target="{{ $latestBatch }}">0</span>
            <span class="stat-label">Latest Batch</span>
            <div class="stat-shimmer"></div>
        </div>
        <div class="stat-card" style="--delay:.26s;--card-top:linear-gradient(90deg,#7c3aed,#a78bfa);--card-orb:radial-gradient(circle,rgba(124,58,237,0.08),transparent 70%)">
            <div class="stat-top">
                <div class="stat-icon ic4"><i class="fa fa-download"></i></div>
                <span class="stat-trend trend-up"><i class="fa fa-arrow-up"></i> 8%</span>
            </div>
            <span class="stat-num" data-target="{{ $totalDownloads }}">0</span>
            <span class="stat-label">Total Downloads</span>
            <div class="stat-shimmer"></div>
        </div>
    </div>

    <div class="panel" style="--delay:.28s;margin-bottom:28px;">
        <div class="panel-header">
            <h2 class="panel-title"><i class="fa fa-cloud-arrow-up"></i> Upload Yearbook</h2>
        </div>
        <div class="yb-upload-zone" id="uploadZone">
            <div class="yb-upload-icon"><i class="fa fa-cloud-arrow-up"></i></div>
            <p class="yb-upload-title">Upload Yearbook File</p>
            <p class="yb-upload-sub">Click to browse or drag and drop PDF files</p>
            <form method="POST" action="{{ route('yearbook.store') }}"
                  enctype="multipart/form-data" id="uploadForm">
                @csrf
                <input type="file" name="yearbook_file" id="fileInput" accept=".pdf" style="display:none"/>
                <input type="number" name="batch_year" id="batchYear"
                    placeholder="Batch Year e.g. 2024"
                    class="yb-year-input" min="1990" max="2099"/>
                <button type="button" class="yb-browse-btn"
                    onclick="document.getElementById('fileInput').click()">
                    <i class="fa fa-folder-open"></i> Browse File
                </button>
                <div class="yb-selected-file" id="selectedFile" style="display:none">
                    <i class="fa fa-file-pdf"></i>
                    <span id="selectedFileName">No file chosen</span>
                    <button type="submit" class="yb-upload-btn">
                        <i class="fa fa-cloud-arrow-up"></i> Upload
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div class="panel" style="--delay:.34s">
        <div class="panel-header">
            <h2 class="panel-title"><i class="fa fa-book-open"></i> Yearbook Library</h2>
            <span class="panel-badge" id="ybCount">{{ $totalFiles }} files</span>
        </div>
        <div class="yb-grid" id="ybGrid">
            @forelse($yearbooks as $yb)
            <div class="yb-card {{ $yb['color'] }}" data-title="{{ strtolower($yb['title']) }}">
                <div class="yb-card-cover">
                    <i class="fa fa-book-open yb-cover-icon"></i>
                    <div class="yb-cover-shine"></div>
                </div>
                <div class="yb-card-body">
                    <h3 class="yb-card-title">{{ $yb['title'] }}</h3>
                    <p class="yb-card-meta">{{ $yb['batch'] }} &bull; {{ $yb['size'] }}</p>
                    <div class="yb-card-actions">
                        <a href="{{ route('yearbook.download', $yb['id']) }}"
                           class="yb-btn yb-btn-download">
                            <i class="fa fa-download"></i> Download
                        </a>
                        <form method="POST" action="{{ route('yearbook.destroy', $yb['id']) }}"
                            onsubmit="return confirm('Delete {{ $yb['title'] }}?')"
                            style="display:inline">
                            @csrf @method('DELETE')
                            <button type="submit" class="yb-btn yb-btn-delete">
                                <i class="fa fa-trash"></i>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
            @empty
            <div class="pr-empty" style="grid-column:1/-1">
                <i class="fa fa-book"></i>
                <p>No yearbook files yet.</p>
            </div>
            @endforelse
        </div>
    </div>

    @push('styles')
        <link rel="stylesheet" href="{{ asset('css/admin/yearbook.css') }}">
    @endpush

    @push('scripts')
        <script src="{{ asset('js/admin/yearbook.js') }}"></script>
    @endpush
</div>