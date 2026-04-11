<?php
// ═══════════════════════════════════════
// app/Livewire/Admin/Chat.php
// ═══════════════════════════════════════
namespace App\Livewire\Admin;

use Livewire\Component;
use App\Models\Conversation;
use App\Models\Message;

class Chat extends Component
{
    public function render()
    {
        $conversations = Conversation::with(['alumni', 'latestMessage'])
            ->orderByDesc('last_message_at')
            ->get()
            ->map(fn($c) => [
                'id'          => $c->id,
                'alumni_name' => $c->alumni->name ?? 'Unknown',
                'alumni_id'   => $c->alumni_id,
                'status'      => $c->status,
                'last_message'=> $c->latestMessage?->body ?? 'No messages yet',
                'last_time'   => $c->last_message_at?->diffForHumans() ?? '—',
                'unread'      => $c->unreadCount('admin'),
            ]);

        $totalUnread = $conversations->sum('unread');

        return view('livewire.admin.chat', compact('conversations', 'totalUnread'))
            ->layout('layouts.app', ['pageTitle' => 'Messages']);
    }
} 