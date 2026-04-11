<?php

use Livewire\Component;
use App\Models\Alumni as AlumniModel;

new class extends Component
{
    public function render()
    {
        $alumni = AlumniModel::latest()->get()->map(fn($a) => [
            'id'           => $a->id,
            'name'         => $a->name,
            'strand'       => $a->strand,
            'year'         => $a->year_graduated,
            'email'        => $a->email,
            'achievements' => $a->achievements,
            'photo_url'    => $a->photo_url,
            'initials'     => $a->initials,
        ])->toArray();

        $totalCount     = count($alumni);
        $verifiedCount  = $totalCount;
        $strandCount    = collect($alumni)->pluck('strand')->unique()->count();
        $batch2023Count = collect($alumni)->where('year', '2023')->count();

        return view('components.admin.alumni', compact(
            'alumni', 'totalCount', 'verifiedCount',
            'strandCount', 'batch2023Count'
        ))->layout('layouts.app', ['pageTitle' => 'Alumni Records']);
    }
};
?>

<div>
    @if(session('success'))
        <div class="alm-flash alm-flash-success">
            <i class="fa fa-circle-check"></i> {{ session('success') }}
        </div>
    @endif
    @if(session('error'))
        <div class="alm-flash alm-flash-error">
            <i class="fa fa-circle-exclamation"></i> {{ session('error') }}
        </div>
    @endif

    <div class="page-header">
        <div class="page-title-wrap">
            <h1 class="page-title">Alumni Records</h1>
            <p class="page-subtitle">Manage and view all registered NAVS alumni.</p>
        </div>
        <div class="alm-header-actions">
            <button class="alm-btn-print" onclick="window.print()">
                <i class="fa fa-print"></i> Print
            </button>
            <button class="alm-btn-export" id="exportBtn">
                <i class="fa fa-download"></i> Export
            </button>
            <button class="alm-btn-add" id="openAddModal">
                <i class="fa fa-plus"></i> Add Alumni
            </button>
        </div>
    </div>

    <div class="stats-grid" style="grid-template-columns:repeat(4,1fr);margin-bottom:28px;">
        <div class="stat-card" style="--delay:.05s;--card-top:linear-gradient(90deg,#9b1c1c,#c8960c);--card-orb:radial-gradient(circle,rgba(155,28,28,0.08),transparent 70%)">
            <div class="stat-top">
                <div class="stat-icon ic1"><i class="fa fa-users"></i></div>
                <span class="stat-trend trend-up"><i class="fa fa-arrow-up"></i> 12%</span>
            </div>
            <span class="stat-num" data-target="{{ $totalCount }}">0</span>
            <span class="stat-label">Total Alumni</span>
            <div class="stat-shimmer"></div>
        </div>
        <div class="stat-card" style="--delay:.12s;--card-top:linear-gradient(90deg,#2563eb,#60a5fa);--card-orb:radial-gradient(circle,rgba(37,99,235,0.08),transparent 70%)">
            <div class="stat-top">
                <div class="stat-icon" style="background:linear-gradient(135deg,rgba(37,99,235,.12),rgba(96,165,250,.06));color:#2563eb;border:1px solid rgba(37,99,235,.15);width:52px;height:52px;border-radius:14px;display:grid;place-items:center;font-size:20px;">
                    <i class="fa fa-graduation-cap"></i>
                </div>
                <span class="stat-trend trend-up"><i class="fa fa-arrow-up"></i> 2</span>
            </div>
            <span class="stat-num" data-target="{{ $batch2023Count }}">0</span>
            <span class="stat-label">Batch 2023</span>
            <div class="stat-shimmer"></div>
        </div>
        <div class="stat-card" style="--delay:.19s;--card-top:linear-gradient(90deg,#7c3aed,#a78bfa);--card-orb:radial-gradient(circle,rgba(124,58,237,0.08),transparent 70%)">
            <div class="stat-top">
                <div class="stat-icon ic4"><i class="fa fa-layer-group"></i></div>
                <span class="stat-trend trend-up"><i class="fa fa-arrow-up"></i> 1</span>
            </div>
            <span class="stat-num" data-target="{{ $strandCount }}">0</span>
            <span class="stat-label">Active Strands</span>
            <div class="stat-shimmer"></div>
        </div>
        <div class="stat-card" style="--delay:.26s;--card-top:linear-gradient(90deg,#16a34a,#4ade80);--card-orb:radial-gradient(circle,rgba(22,163,74,0.08),transparent 70%)">
            <div class="stat-top">
                <div class="stat-icon" style="background:linear-gradient(135deg,rgba(22,163,74,.12),rgba(74,222,128,.06));color:#16a34a;border:1px solid rgba(22,163,74,.15);width:52px;height:52px;border-radius:14px;display:grid;place-items:center;font-size:20px;">
                    <i class="fa fa-circle-check"></i>
                </div>
                <span class="stat-trend trend-up"><i class="fa fa-arrow-up"></i> 3</span>
            </div>
            <span class="stat-num" data-target="{{ $verifiedCount }}">0</span>
            <span class="stat-label">Verified</span>
            <div class="stat-shimmer"></div>
        </div>
    </div>

    <div class="panel" style="--delay:.30s">
        <div class="alm-filters">
            <div class="alm-filter-group">
                <label class="alm-filter-label"><i class="fa fa-layer-group"></i> Filter by Strand</label>
                <select id="filterStrand" class="alm-select">
                    <option value="">All Strands</option>
                    <option value="STEM">STEM</option>
                    <option value="ABM">ABM</option>
                    <option value="HUMSS">HUMSS</option>
                    <option value="GAS">GAS</option>
                    <option value="TVL">TVL</option>
                </select>
            </div>
            <div class="alm-filter-group">
                <label class="alm-filter-label"><i class="fa fa-calendar"></i> Filter by Year</label>
                <select id="filterYear" class="alm-select">
                    <option value="">All Years</option>
                    @foreach(range(date('Y'), 2020) as $yr)
                        <option value="{{ $yr }}">{{ $yr }}</option>
                    @endforeach
                </select>
            </div>
            <div class="alm-filter-group" style="flex:1">
                <label class="alm-filter-label"><i class="fa fa-magnifying-glass"></i> Search by Name</label>
                <div class="alm-search-wrap">
                    <i class="fa fa-magnifying-glass alm-search-icon"></i>
                    <input type="text" id="nameSearch" class="alm-select alm-search-input" placeholder="Enter name…"/>
                </div>
            </div>
        </div>

        <div class="panel-header" style="border-top:1px solid var(--border)">
            <h2 class="panel-title"><i class="fa fa-users"></i> Alumni List</h2>
            <span class="panel-badge" id="tableCount">{{ $totalCount }} records</span>
        </div>

        <div class="table-wrap">
            <table class="data-table" id="alumniTable">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Strand</th>
                        <th>Year Graduated</th>
                        <th>Email</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody id="alumniBody">
                    @forelse($alumni as $a)
                    <tr data-strand="{{ $a['strand'] }}"
                        data-year="{{ $a['year'] }}"
                        data-name="{{ strtolower($a['name']) }}">
                        <td>
                            <div class="alm-name-cell">
                                <div class="alm-avatar">
                                    @if(!empty($a['photo_url']))
                                        <img src="{{ $a['photo_url'] }}" alt="{{ $a['name'] }}"/>
                                    @else
                                        {{ strtoupper(substr($a['name'], 0, 1)) }}
                                    @endif
                                </div>
                                <span class="alm-name-text">{{ $a['name'] }}</span>
                            </div>
                        </td>
                        <td>
                            <span class="alm-strand alm-strand-{{ strtolower($a['strand']) }}">
                                {{ $a['strand'] }}
                            </span>
                        </td>
                        <td>
                            <span style="display:flex;align-items:center;gap:6px;font-size:13px;color:var(--text2)">
                                <i class="fa fa-calendar-days" style="font-size:11px;color:var(--muted)"></i>
                                {{ $a['year'] }}
                            </span>
                        </td>
                        <td>
                            <span style="display:flex;align-items:center;gap:6px;font-size:13px;color:var(--text2)">
                                <i class="fa fa-envelope" style="font-size:11px;color:var(--muted)"></i>
                                {{ $a['email'] }}
                            </span>
                        </td>
                        <td>
                            <div class="alm-actions">
                                <button class="alm-btn alm-btn-view"
                                    onclick="openViewModal({{ $a['id'] }},'{{ addslashes($a['name']) }}','{{ $a['strand'] }}','{{ $a['year'] }}','{{ $a['email'] }}','{{ $a['photo_url'] ?? '' }}')"
                                    title="View">
                                    <i class="fa fa-eye"></i> View
                                </button>
                                <button class="alm-btn alm-btn-edit"
                                    onclick="openEditModal({{ $a['id'] }},'{{ addslashes($a['name']) }}','{{ $a['strand'] }}','{{ $a['year'] }}','{{ $a['email'] }}','{{ $a['photo_url'] ?? '' }}')"
                                    title="Edit">
                                    <i class="fa fa-pen-to-square"></i> Edit
                                </button>
                                <form method="POST" action="{{ route('alumni.destroy', $a['id']) }}"
                                    style="display:inline"
                                    onsubmit="return confirm('Delete {{ addslashes($a['name']) }}?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="alm-btn alm-btn-delete" title="Delete">
                                        <i class="fa fa-trash"></i> Delete
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="5" style="text-align:center;padding:40px;color:var(--muted)">
                            No alumni records found.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="pr-empty" id="emptyState" style="display:none;">
            <i class="fa fa-users"></i>
            <p>No alumni records found.</p>
        </div>
    </div>

    {{-- ADD / EDIT MODAL --}}
    <div class="pr-modal-overlay" id="modalOverlay" onclick="closeModal(event)">
        <div class="pr-modal" style="max-width:560px">
            <div class="pr-modal-header">
                <h3 class="pr-modal-title" id="modalTitle">
                    <i class="fa fa-user-plus"></i> Add Alumni
                </h3>
                <button class="pr-modal-close" onclick="closeModal(null)">
                    <i class="fa fa-xmark"></i>
                </button>
            </div>
            <form method="POST" id="alumniForm"
                  action="{{ route('alumni.store') }}"
                  data-store-url="{{ route('alumni.store') }}"
                  enctype="multipart/form-data">
                @csrf
                <input type="hidden" name="_method" id="formMethod" value="POST">
                <input type="hidden" name="alumni_id" id="alumniId">
                <div class="pr-modal-body" style="align-items:stretch;padding:24px;">
                    <div class="ann-form-group">
                        <label class="ann-form-label">
                            <span class="lbl-dot" style="background:#e53e3e"></span> Profile Photo
                        </label>
                        <div class="alm-photo-upload-wrap">
                            <div class="alm-photo-preview" id="photoPreview">
                                <i class="fa fa-user"></i>
                            </div>
                            <div class="alm-photo-actions">
                                <label class="alm-photo-btn" for="photoFileInput">
                                    <i class="fa fa-camera"></i> Choose Photo
                                    <input type="file" name="photo" id="photoFileInput"
                                           accept="image/jpeg,image/png,image/webp" style="display:none"/>
                                </label>
                                <button type="button" class="alm-photo-remove"
                                        id="photoRemoveBtn" style="display:none"
                                        onclick="removePhoto()">
                                    <i class="fa fa-trash"></i> Remove
                                </button>
                            </div>
                            <p class="alm-photo-hint">JPG, PNG or WebP · Max 2 MB</p>
                            <input type="hidden" name="remove_photo" id="removePhotoFlag" value="0"/>
                        </div>
                    </div>
                    <div class="alm-form-row">
                        <div class="ann-form-group">
                            <label class="ann-form-label">
                                <span class="lbl-dot" style="background:var(--primary)"></span> Full Name
                            </label>
                            <input type="text" name="name" id="fName" class="ann-form-input"
                                placeholder="e.g. Jamaica Mae Ventura" required/>
                        </div>
                        <div class="ann-form-group">
                            <label class="ann-form-label">
                                <span class="lbl-dot" style="background:var(--gold)"></span> Email
                            </label>
                            <input type="email" name="email" id="fEmail" class="ann-form-input"
                                placeholder="e.g. name@gmail.com" required/>
                        </div>
                    </div>
                    <div class="alm-form-row">
                        <div class="ann-form-group">
                            <label class="ann-form-label">
                                <span class="lbl-dot" style="background:#7c3aed"></span> Strand
                            </label>
                            <select name="strand" id="fStrand" class="ann-form-input">
                                <option value="STEM">STEM</option>
                                <option value="ABM">ABM</option>
                                <option value="HUMSS">HUMSS</option>
                                <option value="GAS">GAS</option>
                                <option value="TVL">TVL</option>
                            </select>
                        </div>
                        <div class="ann-form-group">
                            <label class="ann-form-label">
                                <span class="lbl-dot" style="background:#2563eb"></span> Year Graduated
                            </label>
                            <input type="number" name="year_graduated" id="fYear"
                                class="ann-form-input" placeholder="e.g. 2023"
                                min="1990" max="2099" required/>
                        </div>
                    </div>
                    <div class="ann-form-group">
                        <label class="ann-form-label">
                            <span class="lbl-dot" style="background:#16a34a"></span> Achievements / Remarks
                        </label>
                        <textarea name="achievements" id="fAchievements"
                            class="ann-form-input ann-form-textarea"
                            placeholder="e.g. With Honors, 1st Runner-up Math Olympics…"></textarea>
                    </div>
                </div>
                <div class="pr-modal-footer">
                    <button type="button" class="pr-btn pr-btn-view"
                        style="color:var(--text)" onclick="closeModal(null)">
                        <i class="fa fa-xmark"></i> Cancel
                    </button>
                    <button type="submit" class="alm-btn alm-btn-save">
                        <i class="fa fa-floppy-disk"></i>
                        <span id="saveBtnText">Save Alumni</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- VIEW MODAL --}}
    <div class="pr-modal-overlay" id="viewOverlay" onclick="closeView(event)">
        <div class="pr-modal" style="max-width:460px">
            <div class="pr-modal-header">
                <h3 class="pr-modal-title"><i class="fa fa-id-card"></i> Alumni Profile</h3>
                <button class="pr-modal-close" onclick="closeView(null)">
                    <i class="fa fa-xmark"></i>
                </button>
            </div>
            <div class="pr-modal-body">
                <div class="alm-view-avatar" id="vAvatar">J</div>
                <div class="pr-modal-grid">
                    <div class="pr-modal-field">
                        <span class="pr-modal-label">Full Name</span>
                        <span class="pr-modal-value" id="vName">—</span>
                    </div>
                    <div class="pr-modal-field">
                        <span class="pr-modal-label">Strand</span>
                        <span class="pr-modal-value" id="vStrand">—</span>
                    </div>
                    <div class="pr-modal-field">
                        <span class="pr-modal-label">Year Graduated</span>
                        <span class="pr-modal-value" id="vYear">—</span>
                    </div>
                    <div class="pr-modal-field">
                        <span class="pr-modal-label">Email</span>
                        <span class="pr-modal-value" id="vEmail">—</span>
                    </div>
                </div>
            </div>
            <div class="pr-modal-footer">
                <button class="pr-btn pr-btn-view" style="color:var(--text)" onclick="closeView(null)">
                    <i class="fa fa-xmark"></i> Close
                </button>
            </div>
        </div>
    </div>

    @push('styles')
        <link rel="stylesheet" href="{{ asset('css/admin/alumni.css') }}">
    @endpush

    @push('scripts')
        <script src="{{ asset('js/admin/alumni.js') }}"></script>
    @endpush
</div>