<?php

use Livewire\Component;
use App\Models\Conversation;

new class extends Component
{
    public function render()
    {
        $conversations = Conversation::with(['alumni', 'latestMessage'])
            ->orderByDesc('last_message_at')
            ->get()
            ->map(fn($c) => [
                'id'           => $c->id,
                'alumni_name'  => $c->alumni->name ?? 'Unknown',
                'alumni_id'    => $c->alumni_id,
                'status'       => $c->status,
                'last_message' => $c->latestMessage?->body ?? 'No messages yet',
                'last_time'    => $c->last_message_at?->diffForHumans() ?? '—',
                'unread'       => $c->unreadCount('admin'),
            ]);

        $totalUnread = $conversations->sum('unread');

        return view('components.admin.chat', compact('conversations', 'totalUnread'))
            ->layout('layouts.app', ['pageTitle' => 'Messages']);
    }
};
?>

<div>
    <div class="page-header">
        <div class="page-title-wrap">
            <h1 class="page-title">Messages</h1>
            <p class="page-subtitle">View and reply to alumni conversations.</p>
        </div>
        @if($totalUnread > 0)
            <span class="panel-badge" style="font-size:13px;padding:7px 16px">
                {{ $totalUnread }} unread
            </span>
        @endif
    </div>

    <div class="panel" style="--delay:.10s">
        <div class="panel-header">
            <h2 class="panel-title"><i class="fa fa-comments"></i> All Conversations</h2>
            <span class="panel-badge">{{ $conversations->count() }} total</span>
        </div>

        @forelse($conversations as $conv)
        <a href="{{ route('admin.chat.show', $conv['id']) }}"
           class="chat-conv-row {{ $conv['unread'] > 0 ? 'unread' : '' }}"
           style="text-decoration:none;">
            <div class="chat-conv-avatar">
                {{ strtoupper(substr($conv['alumni_name'], 0, 1)) }}
            </div>
            <div class="chat-conv-info">
                <div class="chat-conv-top">
                    <span class="chat-conv-name">{{ $conv['alumni_name'] }}</span>
                    <span class="chat-conv-time">{{ $conv['last_time'] }}</span>
                </div>
                <div class="chat-conv-bottom">
                    <span class="chat-conv-preview">
                        {{ Str::limit($conv['last_message'], 60) }}
                    </span>
                    <div style="display:flex;align-items:center;gap:6px">
                        @if($conv['status'] === 'closed')
                            <span class="chat-status-badge closed">Closed</span>
                        @else
                            <span class="chat-status-badge open">Open</span>
                        @endif
                        @if($conv['unread'] > 0)
                            <span class="chat-unread-dot">{{ $conv['unread'] }}</span>
                        @endif
                    </div>
                </div>
            </div>
        </a>
        @empty
        <div class="pr-empty">
            <i class="fa fa-comments"></i>
            <p>No conversations yet.</p>
        </div>
        @endforelse
    </div>

    @push('styles')
        <link rel="stylesheet" href="{{ asset('css/admin/chat.css') }}">
    @endpush
</div>