<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\Alumni;

class ChatController extends Controller
{
    /* ══════════════════════════
       ADMIN SIDE
    ══════════════════════════ */

    /**
     * Admin: list all conversations.
     */
    public function adminIndex()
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

        return view('admin.chat', compact('conversations', 'totalUnread'));
    }

    /**
     * Admin: view and reply to a specific conversation.
     */
    public function adminShow($id)
    {
        $conversation = Conversation::with(['alumni', 'messages.sender'])
            ->findOrFail($id);

        // Mark all alumnus messages as read
        $conversation->messages()
            ->where('sender_role', 'alumnus')
            ->where('is_read', false)
            ->update(['is_read' => true]);

        $messages = $conversation->messages;
        $alumni   = $conversation->alumni;

        return view('admin.chat-show', compact('conversation', 'messages', 'alumni'));
    }

    /**
     * Admin: send a reply.
     */
    public function adminSend(Request $request, $id)
    {
        $request->validate(['body' => 'required|string|max:2000']);

        $conversation = Conversation::findOrFail($id);

        Message::create([
            'conversation_id' => $conversation->id,
            'sender_id'       => Auth::id(),
            'sender_role'     => 'admin',
            'body'            => $request->body,
            'is_read'         => false,
        ]);

        $conversation->update(['last_message_at' => now()]);

        return response()->json(['status' => 'sent']);
    }

    /**
     * Admin: poll for new messages (returns JSON for JS polling).
     */
    public function adminPoll($id, Request $request)
    {
        $after = $request->query('after', 0);

        $messages = Message::where('conversation_id', $id)
            ->where('id', '>', $after)
            ->orderBy('created_at')
            ->get()
            ->map(fn($m) => [
                'id'          => $m->id,
                'body'        => $m->body,
                'sender_role' => $m->sender_role,
                'sender_name' => $m->sender->name ?? '—',
                'time'        => $m->created_at->format('h:i A'),
                'time_full'   => $m->created_at->format('M d, Y h:i A'),
            ]);

        // Mark alumnus messages as read
        Message::where('conversation_id', $id)
            ->where('sender_role', 'alumnus')
            ->where('is_read', false)
            ->update(['is_read' => true]);

        return response()->json($messages);
    }

    /**
     * Admin: close or reopen a conversation.
     */
    public function adminToggleStatus($id)
    {
        $conversation = Conversation::findOrFail($id);
        $conversation->update([
            'status' => $conversation->status === 'open' ? 'closed' : 'open'
        ]);
        return back()->with('success', 'Conversation status updated.');
    }

    /* ══════════════════════════
       ALUMNUS SIDE
    ══════════════════════════ */

    /**
     * Alumnus: get or create their conversation, return messages as JSON.
     */
    public function alumnusGet()
    {
        $alumni = Auth::user()->alumni;
        if (!$alumni) return response()->json(['error' => 'No alumni record found.'], 404);

        $conversation = Conversation::firstOrCreate(
            ['alumni_id' => $alumni->id],
            ['status' => 'open', 'last_message_at' => now()]
        );

        // Mark admin messages as read
        $conversation->messages()
            ->where('sender_role', 'admin')
            ->where('is_read', false)
            ->update(['is_read' => true]);

        $messages = $conversation->messages()
            ->orderBy('created_at')
            ->get()
            ->map(fn($m) => [
                'id'          => $m->id,
                'body'        => $m->body,
                'sender_role' => $m->sender_role,
                'time'        => $m->created_at->format('h:i A'),
            ]);

        return response()->json([
            'conversation_id' => $conversation->id,
            'status'          => $conversation->status,
            'messages'        => $messages,
        ]);
    }

    /**
     * Alumnus: send a message.
     */
    public function alumnus_send(Request $request)
    {
        $request->validate(['body' => 'required|string|max:2000']);

        $alumni = Auth::user()->alumni;
        if (!$alumni) return response()->json(['error' => 'No alumni record.'], 403);

        $conversation = Conversation::firstOrCreate(
            ['alumni_id' => $alumni->id],
            ['status' => 'open', 'last_message_at' => now()]
        );

        if ($conversation->status === 'closed') {
            return response()->json(['error' => 'This conversation has been closed by admin.'], 403);
        }

        $message = Message::create([
            'conversation_id' => $conversation->id,
            'sender_id'       => Auth::id(),
            'sender_role'     => 'alumnus',
            'body'            => $request->body,
            'is_read'         => false,
        ]);

        $conversation->update(['last_message_at' => now()]);

        return response()->json([
            'id'          => $message->id,
            'body'        => $message->body,
            'sender_role' => 'alumnus',
            'time'        => $message->created_at->format('h:i A'),
        ]);
    }

    /**
     * Alumnus: poll for new messages.
     */
    public function alumnus_poll(Request $request)
    {
        $alumni = Auth::user()->alumni;
        if (!$alumni) return response()->json([]);

        $conversation = Conversation::where('alumni_id', $alumni->id)->first();
        if (!$conversation) return response()->json([]);

        $after = $request->query('after', 0);

        $messages = Message::where('conversation_id', $conversation->id)
            ->where('id', '>', $after)
            ->orderBy('created_at')
            ->get()
            ->map(fn($m) => [
                'id'          => $m->id,
                'body'        => $m->body,
                'sender_role' => $m->sender_role,
                'time'        => $m->created_at->format('h:i A'),
            ]);

        // Mark admin messages as read
        Message::where('conversation_id', $conversation->id)
            ->where('sender_role', 'admin')
            ->where('is_read', false)
            ->update(['is_read' => true]);

        return response()->json($messages);
    }

    /**
     * Alumnus: get unread count for badge.
     */
    public function alumnusUnread()
    {
        $alumni = Auth::user()->alumni;
        if (!$alumni) return response()->json(['count' => 0]);

        $conversation = Conversation::where('alumni_id', $alumni->id)->first();
        $count = $conversation ? $conversation->unreadCount('alumnus') : 0;

        return response()->json(['count' => $count]);
    }
}