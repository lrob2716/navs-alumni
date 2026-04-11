<?php
// ── app/Livewire/Admin/Strands.php ─────────────────────────
namespace App\Livewire\Admin;

use Livewire\Component;
use App\Models\Strand as StrandModel;

class Strands extends Component
{
    public function render()
    {
        $strands = StrandModel::orderBy('graduates', 'desc')->get()->map(fn($s) => [
            'id'        => $s->id,
            'code'      => $s->code,
            'name'      => $s->name,
            'graduates' => $s->graduates,
            'icon'      => $s->icon,
            'color'     => strtolower($s->code),
        ])->toArray();

        $totalStrands   = count($strands);
        $totalGraduates = collect($strands)->sum('graduates');
        $topStrand      = collect($strands)->sortByDesc('graduates')->first();
        $avgGraduates   = $totalStrands > 0 ? round($totalGraduates / $totalStrands) : 0;
        $maxGraduates   = $topStrand['graduates'] ?? 1;

        return view('components.admin.strands', compact(
            'strands', 'totalStrands', 'totalGraduates',
            'topStrand', 'avgGraduates', 'maxGraduates'
        ))->layout('layouts.app', ['pageTitle' => 'Academic Strands']);
    }
}
