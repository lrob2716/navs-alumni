<?php
// ═══════════════════════════════════════
// app/Livewire/Admin/Settings.php
// ═══════════════════════════════════════
namespace App\Livewire\Admin;

use Livewire\Component;
use App\Models\Setting;

class Settings extends Component
{
    public function render()
    {
        $settings = Setting::allAsArray();

        return view('livewire.admin.settings', compact('settings'))
            ->layout('layouts.app', ['pageTitle' => 'System Settings']);
    }
}
