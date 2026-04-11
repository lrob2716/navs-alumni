<?php
// ═══════════════════════════════════════
// app/Livewire/Admin/Alumni.php
// ═══════════════════════════════════════
namespace App\Livewire\Admin;

use Livewire\Component;
use App\Models\Alumni as AlumniModel;

class Alumni extends Component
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

        return view('livewire.admin.alumni', compact(
            'alumni', 'totalCount', 'verifiedCount',
            'strandCount', 'batch2023Count'
        ))->layout('layouts.app', ['pageTitle' => 'Alumni Records']);
    }
}