<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\Alumni;

class ChatController extends Controller
{
    /* ══════════════════════════════════════
       ADMIN — index (conversation list)
    ══════════════════════════════════════ */

    public function adminIndex()
    {
        // Return a Collection (NOT ->toArray()) so blade can use ->count()
        $conversations = Conversation::with(['alumni', 'latestMessage'])
            ->orderByDesc('last_message_at')
            ->get()
            ->map(fn($c) => (object) [
                'id'           => $c->id,
                'alumni_name'  => $c->alumni->name ?? 'Unknown',
                'alumni_id'    => $c->alumni_id,
                'initial'      => strtoupper(substr($c->alumni->name ?? 'U', 0, 1)),
                'status'       => $c->status,
                'last_message' => $c->latestMessage?->body ?? 'No messages yet',
                'last_time'    => $c->last_message_at?->diffForHumans() ?? '—',
                'unread'       => $c->messages()
                                    ->where('sender_role', 'alumnus')
                                    ->where('is_read', false)
                                    ->count(),
            ]);

        $totalUnread = $conversations->sum('unread');

        return view('admin.chat', compact('conversations', 'totalUnread'));
    }

    /* ══════════════════════════════════════
       ADMIN — show single conversation
    ══════════════════════════════════════ */

    public function adminShow($id)
    {
        $conversation = Conversation::with(['alumni', 'messages'])
            ->findOrFail($id);

        // Mark alumnus messages as read
        $conversation->messages()
            ->where('sender_role', 'alumnus')
            ->where('is_read', false)
            ->update(['is_read' => true]);

        $messages = $conversation->messages->sortBy('created_at');
        $alumni   = $conversation->alumni;

        return view('admin.chat-show', compact('conversation', 'messages', 'alumni'));
    }

    /* ══════════════════════════════════════
       ADMIN — send message
    ══════════════════════════════════════ */

    public function adminSend(Request $request, $id)
    {
        $request->validate(['body' => 'required|string|max:2000']);

        $conversation = Conversation::findOrFail($id);

        $msg = Message::create([
            'conversation_id' => $conversation->id,
            'sender_id'       => Auth::id(),
            'sender_role'     => 'admin',
            'body'            => $request->body,
            'is_read'         => false,
        ]);

        $conversation->update(['last_message_at' => now()]);

        return response()->json([
            'id'          => $msg->id,
            'body'        => $msg->body,
            'sender_role' => 'admin',
            'time'        => $msg->created_at->format('h:i A'),
            'time_full'   => $msg->created_at->format('M d, Y h:i A'),
        ]);
    }

    /* ══════════════════════════════════════
       ADMIN — poll messages
    ══════════════════════════════════════ */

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
                'time'        => $m->created_at->format('h:i A'),
                'time_full'   => $m->created_at->format('M d, Y h:i A'),
            ]);

        // Mark as read
        Message::where('conversation_id', $id)
            ->where('sender_role', 'alumnus')
            ->where('is_read', false)
            ->update(['is_read' => true]);

        return response()->json($messages);
    }

    /* ══════════════════════════════════════
       ADMIN — toggle conversation status
    ══════════════════════════════════════ */

    public function adminToggleStatus($id)
    {
        $conversation = Conversation::findOrFail($id);
        $conversation->update([
            'status' => $conversation->status === 'open' ? 'closed' : 'open',
        ]);
        return back()->with('success', 'Conversation status updated.');
    }

    /* ══════════════════════════════════════
       ADMIN — unread count for badge
    ══════════════════════════════════════ */

    public function alumnusUnread()
    {
        $alumni = Auth::user()?->alumni;
        $conv   = $alumni
            ? Conversation::where('alumni_id', $alumni->id)->first()
            : null;

        $count = $conv
            ? $conv->messages()->where('sender_role', 'admin')->where('is_read', false)->count()
            : 0;

        return response()->json(['count' => $count]);
    }

    /* ══════════════════════════════════════
       ADMIN — AI chat assistant
    ══════════════════════════════════════ */

    public function adminAiChat(Request $request)
    {
        $request->validate([
            'message' => 'required|string|max:2000',
            'history' => 'nullable|array',
        ]);

        $apiKey = config('services.openai.key');

        $totalAlumni  = Alumni::count();
        $pendingCount = Schema::hasTable('yearbook_requests')
            ? \App\Models\YearbookRequest::where('status', 'pending')->count()
            : 0;
        $totalYearbooks = Schema::hasTable('yearbooks')
            ? \App\Models\Yearbook::count()
            : 0;
        $totalStrands = \App\Models\Strand::count();

        $systemPrompt = "You are NAVS AI Assistant, a smart admin assistant for the Northern Antique Vocational School (NAVS) Alumni Management System.

Current system stats:
- Total Alumni: {$totalAlumni}
- Pending Yearbook Requests: {$pendingCount}
- Yearbook Files: {$totalYearbooks}
- Active Strands: {$totalStrands}

You help the admin with:
1. Drafting announcements, notices, and newsletters
2. Generating yearbook content for any year/strand (forewords, batch summaries, graduate profiles, dedications, class will)
3. Writing captions, dedications, and farewell messages for yearbooks
4. Composing messages to send to alumni
5. Answering questions about the alumni system
6. Providing statistics and insights
7. Suggesting yearbook themes and content ideas

Be professional, concise, and helpful. Format responses clearly with line breaks for readability.";

        if (!$apiKey) {
            return response()->json([
                'reply' => $this->adminFallbackReply($request->message, $totalAlumni, $pendingCount),
            ]);
        }

        $history = collect($request->history ?? [])
            ->filter(fn($h) => in_array($h['role'] ?? '', ['user', 'assistant']))
            ->map(fn($h) => [
                'role'    => $h['role'],
                'content' => substr($h['content'] ?? '', 0, 1000),
            ])
            ->take(10)
            ->values()
            ->toArray();

        try {
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $apiKey,
                'Content-Type'  => 'application/json',
            ])->timeout(20)->post('https://api.openai.com/v1/chat/completions', [
                'model'       => 'gpt-4o-mini',
                'max_tokens'  => 800,
                'temperature' => 0.7,
                'messages'    => array_merge(
                    [['role' => 'system', 'content' => $systemPrompt]],
                    $history,
                    [['role' => 'user', 'content' => $request->message]]
                ),
            ]);

            if ($response->successful()) {
                $reply = $response->json('choices.0.message.content')
                    ?? $this->adminFallbackReply($request->message, $totalAlumni, $pendingCount);
                return response()->json(['reply' => $reply]);
            }
        } catch (\Exception $e) {
            Log::error('Admin AI error: ' . $e->getMessage());
        }

        return response()->json([
            'reply' => $this->adminFallbackReply($request->message, $totalAlumni, $pendingCount),
        ]);
    }

    /* ══════════════════════════════════════
       ALUMNUS — get conversation & messages
    ══════════════════════════════════════ */

    public function alumnusGet()
    {
        $alumni = Auth::user()->alumni;
        if (!$alumni) {
            return response()->json(['error' => 'No alumni record found.'], 404);
        }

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
                'date'        => $m->created_at->format('M d, Y'),
            ]);

        return response()->json([
            'conversation_id' => $conversation->id,
            'status'          => $conversation->status,
            'messages'        => $messages,
        ]);
    }

    /* ══════════════════════════════════════
       ALUMNUS — send message + AI reply
    ══════════════════════════════════════ */

    public function alumnus_send(Request $request)
    {
        $request->validate(['body' => 'required|string|max:2000']);

        $alumni = Auth::user()->alumni;
        if (!$alumni) {
            return response()->json(['error' => 'No alumni record.'], 403);
        }

        $conversation = Conversation::firstOrCreate(
            ['alumni_id' => $alumni->id],
            ['status' => 'open', 'last_message_at' => now()]
        );

        if ($conversation->status === 'closed') {
            return response()->json(['error' => 'This conversation has been closed.'], 403);
        }

        // Detect yearbook request
        $yearbookDetected = $this->detectYearbookRequest($request->body);

        if ($yearbookDetected && Schema::hasTable('yearbook_requests')) {
            $batchYear = $alumni->year_graduated ?? date('Y');
            \App\Models\YearbookRequest::firstOrCreate(
                ['alumni_id' => $alumni->id, 'batch_year' => $batchYear, 'status' => 'pending'],
                ['note' => $request->body]
            );
        }

        // Save user message
        $userMessage = Message::create([
            'conversation_id' => $conversation->id,
            'sender_id'       => Auth::id(),
            'sender_role'     => 'alumnus',
            'body'            => $request->body,
            'is_read'         => false,
        ]);

        $conversation->update(['last_message_at' => now()]);

        // AI reply
        $aiReply = $this->getAIReply($request->body, $alumni, $conversation, $yearbookDetected);

        $aiMessage = Message::create([
            'conversation_id' => $conversation->id,
            'sender_id'       => 1,
            'sender_role'     => 'admin',
            'body'            => $aiReply,
            'is_read'         => true,
        ]);

        $conversation->update(['last_message_at' => now()]);

        return response()->json([
            'user_message' => [
                'id'          => $userMessage->id,
                'body'        => $userMessage->body,
                'sender_role' => 'alumnus',
                'time'        => $userMessage->created_at->format('h:i A'),
            ],
            'ai_message' => [
                'id'          => $aiMessage->id,
                'body'        => $aiMessage->body,
                'sender_role' => 'admin',
                'time'        => $aiMessage->created_at->format('h:i A'),
            ],
            'yearbook_requested' => $yearbookDetected,
        ]);
    }

    /* ══════════════════════════════════════
       ALUMNUS — request yearbook via button
    ══════════════════════════════════════ */

    public function alumnusRequestYearbook(Request $request)
    {
        $alumni = Auth::user()->alumni;
        if (!$alumni) {
            return response()->json(['error' => 'No alumni record.'], 403);
        }

        $batchYear = $request->input('batch_year', $alumni->year_graduated ?? date('Y'));

        if (Schema::hasTable('yearbook_requests')) {
            $existing = \App\Models\YearbookRequest::where('alumni_id', $alumni->id)
                ->where('batch_year', $batchYear)
                ->where('status', 'pending')
                ->first();

            if ($existing) {
                return response()->json([
                    'message'        => 'You already have a pending request for this batch.',
                    'already_exists' => true,
                ]);
            }

            \App\Models\YearbookRequest::create([
                'alumni_id'  => $alumni->id,
                'batch_year' => $batchYear,
                'note'       => $request->input('note', 'Requested via portal button'),
                'status'     => 'pending',
            ]);
        }

        $conversation = Conversation::firstOrCreate(
            ['alumni_id' => $alumni->id],
            ['status' => 'open', 'last_message_at' => now()]
        );

        Message::create([
            'conversation_id' => $conversation->id,
            'sender_id'       => Auth::id(),
            'sender_role'     => 'alumnus',
            'body'            => "📚 I would like to request the Yearbook for Batch {$batchYear}.",
            'is_read'         => false,
        ]);

        $aiMsg = Message::create([
            'conversation_id' => $conversation->id,
            'sender_id'       => 1,
            'sender_role'     => 'admin',
            'body'            => "✅ Your yearbook request for Batch {$batchYear} has been submitted! The admin will review it shortly. You'll be notified once it's approved. 📚",
            'is_read'         => true,
        ]);

        $conversation->update(['last_message_at' => now()]);

        return response()->json([
            'message'  => 'Yearbook request submitted!',
            'ai_reply' => $aiMsg->body,
        ]);
    }

    /* ══════════════════════════════════════
       ALUMNUS — poll for new messages
    ══════════════════════════════════════ */

    public function alumnus_poll()
    {
        $alumni = Auth::user()->alumni;
        if (!$alumni) return response()->json([]);

        $conv = Conversation::where('alumni_id', $alumni->id)->first();
        if (!$conv) return response()->json([]);

        $messages = $conv->messages()
            ->orderBy('created_at')
            ->get()
            ->map(fn($m) => [
                'id'          => $m->id,
                'body'        => $m->body,
                'sender_role' => $m->sender_role,
                'time'        => $m->created_at->format('h:i A'),
                'date'        => $m->created_at->format('M d, Y'),
            ]);

        $conv->messages()
            ->where('sender_role', 'admin')
            ->where('is_read', false)
            ->update(['is_read' => true]);

        return response()->json($messages);
    }

    /* ══════════════════════════════════════
       PRIVATE HELPERS
    ══════════════════════════════════════ */

    private function detectYearbookRequest(string $message): bool
    {
        $m = mb_strtolower($message);
        $keywords = [
            'yearbook','year book','request yearbook','i want yearbook',
            'i need yearbook','send yearbook','get yearbook','my yearbook',
            'yearbook ko','gusto ko ng yearbook','kailangan ko ng yearbook',
            'pakibigay ng yearbook','ibigay mo yearbook','makuha ng yearbook',
            'gusto ko yearbook','palihug yearbook','hatagi ko yearbook',
            'gusto ko sang yearbook','yearbook ko man','haw-a ang yearbook',
            'want my yearbook','need my yearbook','can i get yearbook',
            'where is my yearbook','kuning yearbook','request ng yearbook',
        ];
        foreach ($keywords as $kw) {
            if (str_contains($m, $kw)) return true;
        }
        return false;
    }

    private function getAIReply(string $userMessage, $alumni, $conversation, bool $yearbookDetected = false): string
    {
        $apiKey = config('services.openai.key');

        if (!$apiKey) {
            return $this->fallbackReply($userMessage, $alumni, $yearbookDetected);
        }

        $history = $conversation->messages()
            ->orderBy('created_at')
            ->take(10)
            ->get()
            ->map(fn($m) => [
                'role'    => $m->sender_role === 'alumnus' ? 'user' : 'assistant',
                'content' => $m->body,
            ])->toArray();

        $yearbookNote = $yearbookDetected
            ? "\n\nIMPORTANT: The alumnus is requesting a yearbook. Acknowledge that the request has been submitted for admin review."
            : '';

        $systemPrompt = "You are NAVS AI Assistant, a helpful support chatbot for the Northern Antique Vocational School (NAVS) Alumni Portal. You are talking to an alumnus named {$alumni->name} who graduated from the {$alumni->strand} strand in {$alumni->year_graduated}. Keep responses short (2–4 sentences). Understand Filipino, Bisaya, Ilonggo, and Antique dialects.{$yearbookNote}";

        try {
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $apiKey,
                'Content-Type'  => 'application/json',
            ])->timeout(15)->post('https://api.openai.com/v1/chat/completions', [
                'model'       => 'gpt-4o-mini',
                'max_tokens'  => 300,
                'temperature' => 0.7,
                'messages'    => array_merge(
                    [['role' => 'system', 'content' => $systemPrompt]],
                    $history,
                    [['role' => 'user', 'content' => $userMessage]]
                ),
            ]);

            if ($response->successful()) {
                return $response->json('choices.0.message.content')
                    ?? $this->fallbackReply($userMessage, $alumni, $yearbookDetected);
            }
        } catch (\Exception $e) {
            Log::error('OpenAI error: ' . $e->getMessage());
        }

        return $this->fallbackReply($userMessage, $alumni, $yearbookDetected);
    }

    private function fallbackReply(string $message, $alumni, bool $yearbookDetected = false): string
    {
        $name = explode(' ', $alumni->name)[0];
        $year = $alumni->year_graduated;

        if ($yearbookDetected) {
            return "✅ Hi {$name}! Your yearbook request for Batch {$year} has been submitted to the admin for review. You'll be notified once it's processed. Salamat! 📚";
        }

        $m = mb_strtolower($message);

        if (str_contains($m, 'yearbook'))
            return "Hi {$name}! 📚 Your yearbook for Batch {$year} will appear in the 'My Yearbooks' tab once uploaded by admin. You can also use the 'Request Yearbook' button to request it!";
        if (str_contains($m, 'download'))
            return "To download your yearbook, go to the 'My Yearbooks' tab and click the Download button next to your batch year.";
        if (str_contains($m, 'profile') || str_contains($m, 'update'))
            return "You can update your profile anytime in the 'My Profile' tab. Add a photo, fill in your details, and click Save!";
        if (str_contains($m, 'password'))
            return "To change your password, go to the 'Security' tab in your dashboard and enter your current and new password.";
        if (str_contains($m, 'announcement'))
            return "Check the 'Announcements' tab on your dashboard for the latest news and updates from NAVS!";
        if (str_contains($m, 'hello') || str_contains($m, 'hi') || str_contains($m, 'kumusta') || str_contains($m, 'kamusta'))
            return "👋 Hello {$name}! Welcome to NAVS Alumni Support. How can I help you today? You can ask about yearbooks, announcements, your profile, or anything about the portal!";

        return "Hi {$name}! I'm here to help. 😊 Ask me about yearbooks, announcements, your profile, or other portal features. If you need to speak with the admin directly, they'll reply here soon!";
    }

    private function adminFallbackReply(string $message, int $totalAlumni, int $pendingCount): string
    {
        $m = strtolower($message);

        if (str_contains($m, 'yearbook') && (str_contains($m, 'generate') || str_contains($m, 'create') || str_contains($m, 'draft') || str_contains($m, 'write')))
            return "📚 Here's a yearbook content template:\n\n**NAVS Yearbook [Year]**\nNorthern Antique Vocational School\n\n**Foreword:**\nThis yearbook celebrates the remarkable journey of our [Strand] graduates from the Class of [Year]. Each page captures memories, milestones, and the spirit of excellence that defines every NAVS graduate.\n\n**Graduate Profile Template:**\n• Name: [Full Name]\n• Strand: [Strand]\n• Motto: \"[Personal motto]\"\n• Ambition: [Future goal]\n\nYou can upload completed yearbook PDFs in the Yearbook Files section.";

        if (str_contains($m, 'stat') || str_contains($m, 'how many') || str_contains($m, 'count'))
            return "📊 Current Stats:\n• Total Alumni: {$totalAlumni}\n• Pending Yearbook Requests: {$pendingCount}\n\nView detailed records in Alumni Records.";

        if (str_contains($m, 'pending'))
            return "⏳ There are currently {$pendingCount} pending yearbook requests.\n\nGo to Pending Requests in the sidebar to approve or reject them.";

        if (str_contains($m, 'announcement') || str_contains($m, 'draft') || str_contains($m, 'write') || str_contains($m, 'post'))
            return "📢 Announcement Template:\n\n**[Event Name]**\n\nDear NAVS Alumni,\n\nWe are pleased to announce [details]. This will take place on [date] at [location].\n\nBest regards,\nNAVS Alumni Office";

        if (str_contains($m, 'hello') || str_contains($m, 'hi') || str_contains($m, 'hey'))
            return "👋 Hello Admin! I'm your NAVS AI Assistant. I can help you:\n\n• 📊 Check stats ({$totalAlumni} alumni, {$pendingCount} pending)\n• 📢 Draft announcements\n• 📚 Generate yearbook content for any batch & strand\n• ✉️ Compose alumni messages\n\nWhat would you like to do?";

        return "I'm here to help! I can assist with drafting announcements, generating yearbook content for any year and strand, composing alumni messages, or checking system stats. What do you need?";
    }
}