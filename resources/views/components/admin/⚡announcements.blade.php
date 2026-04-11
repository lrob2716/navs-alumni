<?php

use Livewire\Component;
use App\Models\Announcement;

new class extends Component
{
    public function render()
    {
        $announcements = Announcement::latest()->get()->map(fn($a) => [
            'id'       => $a->id,
            'title'    => $a->title,
            'category' => $a->category,
            'content'  => $a->content,
            'date'     => $a->created_at->format('M d, Y'),
            'status'   => $a->status,
        ])->toArray();

        $totalCount     = count($announcements);
        $publishedCount = collect($announcements)->where('status', 'published')->count();
        $draftCount     = collect($announcements)->where('status', 'draft')->count();

        return view('components.admin.announcements', compact(
            'announcements', 'totalCount', 'publishedCount', 'draftCount'
        ))->layout('layouts.app', ['pageTitle' => 'Announcements']);
    }
};
?>

<div>
    <div class="page-header">
        <div class="page-title-wrap">
            <h1 class="page-title">Announcements</h1>
            <p class="page-subtitle">Create and manage announcements for the NAVS alumni community.</p>
        </div>
        <button class="ann-add-btn" id="openAddModal">
            <i class="fa fa-plus"></i> Add Announcement
        </button>
    </div>

    <div class="stats-grid" style="grid-template-columns:repeat(3,1fr);margin-bottom:28px;">
        <div class="stat-card" style="--delay:.05s;--card-top:linear-gradient(90deg,#9b1c1c,#c8960c);--card-orb:radial-gradient(circle,rgba(155,28,28,0.08),transparent 70%)">
            <div class="stat-top">
                <div class="stat-icon ic1"><i class="fa fa-bullhorn"></i></div>
                <span class="stat-trend trend-up"><i class="fa fa-arrow-up"></i> 2</span>
            </div>
            <span class="stat-num" data-target="{{ $totalCount }}">0</span>
            <span class="stat-label">Total Announcements</span>
            <div class="stat-shimmer"></div>
        </div>
        <div class="stat-card" style="--delay:.12s;--card-top:linear-gradient(90deg,#16a34a,#4ade80);--card-orb:radial-gradient(circle,rgba(22,163,74,0.08),transparent 70%)">
            <div class="stat-top">
                <div class="stat-icon" style="background:linear-gradient(135deg,rgba(22,163,74,.12),rgba(74,222,128,.06));color:#16a34a;border:1px solid rgba(22,163,74,.15);width:52px;height:52px;border-radius:14px;display:grid;place-items:center;font-size:20px;">
                    <i class="fa fa-circle-check"></i>
                </div>
                <span class="stat-trend trend-up"><i class="fa fa-arrow-up"></i> 1</span>
            </div>
            <span class="stat-num" data-target="{{ $publishedCount }}">0</span>
            <span class="stat-label">Published</span>
            <div class="stat-shimmer"></div>
        </div>
        <div class="stat-card" style="--delay:.19s;--card-top:linear-gradient(90deg,#d97706,#fbbf24);--card-orb:radial-gradient(circle,rgba(217,119,6,0.08),transparent 70%)">
            <div class="stat-top">
                <div class="stat-icon ic3"><i class="fa fa-file-pen"></i></div>
                <span class="stat-trend trend-down"><i class="fa fa-arrow-down"></i> 1</span>
            </div>
            <span class="stat-num" data-target="{{ $draftCount }}">0</span>
            <span class="stat-label">Drafts</span>
            <div class="stat-shimmer"></div>
        </div>
    </div>

    <div class="panel" style="--delay:.26s">
        <div class="panel-header">
            <h2 class="panel-title"><i class="fa fa-list"></i> Manage Announcements</h2>
            <div style="display:flex;align-items:center;gap:10px;">
                <span class="panel-badge" id="tableCount">{{ $totalCount }} announcements</span>
                <button class="pr-filter-btn active" data-filter="all">All</button>
                <button class="pr-filter-btn" data-filter="published">Published</button>
                <button class="pr-filter-btn" data-filter="draft">Draft</button>
            </div>
        </div>

        <div class="table-wrap">
            <table class="data-table" id="annTable">
                <thead>
                    <tr>
                        <th>Title</th>
                        <th>Category</th>
                        <th>Date Posted</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody id="annBody">
                    @foreach($announcements as $a)
                    <tr data-status="{{ $a['status'] }}" data-id="{{ $a['id'] }}">
                        <td>
                            <div class="ann-title-cell">
                                <div class="ann-icon-wrap">
                                    <i class="fa fa-bullhorn"></i>
                                </div>
                                <span class="ann-title-text">{{ $a['title'] }}</span>
                            </div>
                        </td>
                        <td>
                            <span class="ann-category ann-cat-{{ strtolower($a['category']) }}">
                                {{ $a['category'] }}
                            </span>
                        </td>
                        <td>
                            <span style="display:flex;align-items:center;gap:6px;font-size:13px;color:var(--text2)">
                                <i class="fa fa-calendar-days" style="font-size:11px;color:var(--muted)"></i>
                                {{ $a['date'] }}
                            </span>
                        </td>
                        <td>
                            @if($a['status'] === 'published')
                                <span class="badge badge-success">Published</span>
                            @else
                                <span class="badge badge-warn">Draft</span>
                            @endif
                        </td>
                        <td>
                            <div class="ann-actions">
                                <button class="ann-btn ann-btn-edit"
                                    onclick="openEditModal({{ $a['id'] }},'{{ addslashes($a['title']) }}','{{ $a['category'] }}','{{ $a['status'] }}')"
                                    title="Edit">
                                    <i class="fa fa-pen-to-square"></i> Edit
                                </button>
                                <form method="POST" action="{{ route('announcements.destroy', $a['id']) }}"
                                    style="display:inline"
                                    onsubmit="return confirm('Delete this announcement?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="ann-btn ann-btn-delete" title="Delete">
                                        <i class="fa fa-trash"></i> Delete
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="pr-empty" id="emptyState" style="display:none;">
            <i class="fa fa-bullhorn"></i>
            <p>No announcements found.</p>
        </div>
    </div>

    {{-- ADD / EDIT MODAL --}}
    <div class="pr-modal-overlay" id="modalOverlay" onclick="closeModal(event)">
        <div class="pr-modal" style="max-width:520px">
            <div class="pr-modal-header">
                <h3 class="pr-modal-title" id="modalTitle">
                    <i class="fa fa-bullhorn"></i> Add Announcement
                </h3>
                <button class="pr-modal-close" onclick="closeModal(null)">
                    <i class="fa fa-xmark"></i>
                </button>
            </div>
            <form method="POST" id="annForm" action="{{ route('announcements.store') }}"
                  data-store-url="{{ route('announcements.store') }}">
                @csrf
                <input type="hidden" name="_method" id="formMethod" value="POST">
                <input type="hidden" name="ann_id" id="annId">
                <div class="pr-modal-body" style="align-items:stretch;padding:24px;">
                    <div class="ann-form-group">
                        <label class="ann-form-label">
                            <span class="lbl-dot" style="background:var(--primary)"></span> Title
                        </label>
                        <input type="text" name="title" id="fTitle" class="ann-form-input"
                            placeholder="e.g. Alumni Homecoming 2025" required/>
                    </div>
                    <div class="ann-form-row">
                        <div class="ann-form-group">
                            <label class="ann-form-label">
                                <span class="lbl-dot" style="background:var(--gold)"></span> Category
                            </label>
                            <select name="category" id="fCategory" class="ann-form-input">
                                <option value="Event">Event</option>
                                <option value="Activity">Activity</option>
                                <option value="Workshop">Workshop</option>
                                <option value="Newsletter">Newsletter</option>
                                <option value="Notice">Notice</option>
                            </select>
                        </div>
                        <div class="ann-form-group">
                            <label class="ann-form-label">
                                <span class="lbl-dot" style="background:#16a34a"></span> Status
                            </label>
                            <select name="status" id="fStatus" class="ann-form-input">
                                <option value="published">Published</option>
                                <option value="draft">Draft</option>
                            </select>
                        </div>
                    </div>
                    <div class="ann-form-group">
                        <label class="ann-form-label">
                            <span class="lbl-dot" style="background:#7c3aed"></span> Content
                        </label>
                        <textarea name="content" id="fContent"
                            class="ann-form-input ann-form-textarea"
                            placeholder="Write your announcement content here…"></textarea>
                    </div>
                </div>
                <div class="pr-modal-footer">
                    <button type="button" class="pr-btn pr-btn-view"
                        style="color:var(--text)" onclick="closeModal(null)">
                        <i class="fa fa-xmark"></i> Cancel
                    </button>
                    <button type="submit" class="ann-btn ann-btn-save">
                        <i class="fa fa-floppy-disk"></i>
                        <span id="saveBtnText">Save Announcement</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    @push('styles')
        <link rel="stylesheet" href="{{ asset('css/admin/announcements.css') }}">
    @endpush

    @push('scripts')
        <script src="{{ asset('js/admin/announcements.js') }}"></script>
    @endpush
</div>