<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\AdminAiMessage;
use App\Services\YearbookNotifier;

class ChatController extends Controller
{
    public function adminIndex()
    {
        $conversations = Conversation::with(['alumni', 'latestMessage'])
            ->withCount([
                'messages as unread_count' => fn($q) => $q
                    ->where('sender_role', 'alumnus')
                    ->where('is_read', false),
            ])
            ->orderByDesc('last_message_at')
            ->get()
            ->map(fn($c) => [
                'id'           => $c->id,
                'name'         => $c->alumni?->name ?? 'Unknown',
                'alumni_id'    => $c->alumni_id,
                'initial'      => strtoupper(substr($c->alumni->name ?? 'U', 0, 1)),
                'status'       => $c->status,
                'last_message' => $c->latestMessage?->body ?? 'No messages yet',
                'last_time'    => $c->last_message_at?->diffForHumans() ?? '—',
                'unread'       => $c->unread_count ?? 0,
            ]);

        $totalUnread = $conversations->sum('unread');

        return view('admin.chat', compact('conversations', 'totalUnread'));
    }

    public function adminShow($id)
    {
        $conversation = Conversation::with(['alumni', 'messages'])->findOrFail($id);

        $conversation->messages()
            ->where('sender_role', 'alumnus')
            ->where('is_read', false)
            ->update(['is_read' => true]);

        $messages  = $conversation->messages->sortBy('created_at');
        $alumni    = $conversation->alumni;
        $yearbooks = \App\Models\Yearbook::orderByDesc('batch_year')->get();

        return view('admin.chat-show', compact('conversation', 'messages', 'alumni', 'yearbooks'));
    }

    public function adminSend(Request $request, $id)
    {
        $conversation = Conversation::findOrFail($id);

        if ($request->hasFile('attachment')) {
            $request->validate([
                'body'       => 'nullable|string|max:5000',
                'attachment' => 'file|max:20480',
            ]);
            $file = $request->file('attachment');
            $path = $file->store('chat_attachments', 'public');

            $msg = Message::create([
                'conversation_id' => $conversation->id,
                'sender_id'       => Auth::id(),
                'sender_role'     => 'admin',
                'body'            => $request->input('body', ''),
                'attachment_path' => $path,
                'attachment_name' => $file->getClientOriginalName(),
                'is_read'         => false,
            ]);

            $conversation->update(['last_message_at' => now()]);

            return response()->json([
                'id'              => $msg->id,
                'body'            => $msg->body,
                'sender_role'     => 'admin',
                'time'            => $msg->created_at->format('h:i A'),
                'sender_name'     => Auth::user()->name,
                'attachment_url'  => asset('storage/' . $path),
                'attachment_name' => $file->getClientOriginalName(),
            ]);
        }

        $request->validate(['body' => 'required|string|max:5000']);

        $yearbookId          = $request->input('yearbook_id');
        $yearbookDownloadUrl = null;

        if ($yearbookId) {
            $yb = \App\Models\Yearbook::find($yearbookId);
            if ($yb) {
                $yearbookDownloadUrl = route('yearbook.download', $yb->id);
            }
        }

        $msg = Message::create([
            'conversation_id' => $conversation->id,
            'sender_id'       => Auth::id(),
            'sender_role'     => 'admin',
            'body'            => $request->body,
            'is_read'         => false,
        ]);

        $conversation->update(['last_message_at' => now()]);

        return response()->json([
            'id'                    => $msg->id,
            'body'                  => $msg->body,
            'sender_role'           => 'admin',
            'time'                  => $msg->created_at->format('h:i A'),
            'sender_name'           => Auth::user()->name,
            'yearbook_id'           => $yearbookId,
            'yearbook_download_url' => $yearbookDownloadUrl,
        ]);
    }

    public function adminPoll(Request $request, $id)
    {
        $conversation = Conversation::findOrFail($id);
        $after        = $request->query('after', 0);

        $messages = $conversation->messages()
            ->where('id', '>', $after)
            ->orderBy('created_at')
            ->get()
            ->map(fn($m) => [
                'id'              => $m->id,
                'body'            => $m->body,
                'sender_role'     => $m->sender_role,
                'sender_name'     => $m->sender_role === 'admin' ? 'Admin' : ($m->sender->name ?? 'Alumni'),
                'attachment_url'  => $m->attachment_path ? asset('storage/' . $m->attachment_path) : null,
                'attachment_name' => $m->attachment_name,
                'time'            => $m->created_at->format('h:i A'),
            ]);

        return response()->json($messages);
    }

    public function adminToggleStatus($id)
    {
        $conversation = Conversation::findOrFail($id);
        $conversation->update([
            'status' => $conversation->status === 'open' ? 'closed' : 'open',
        ]);
        return back()->with('success', 'Conversation status updated.');
    }

    public function adminAiChat(Request $request)
    {
        $request->validate(['message' => 'required|string|max:2000']);

        $apiKey       = config('services.groq.key');
        $totalAlumni  = \App\Models\Alumni::count();
        $pendingCount = Schema::hasTable('yearbook_requests')
            ? \App\Models\YearbookRequest::where('status', 'pending')->count()
            : 0;

        $systemPrompt = $this->buildAdminSystemPrompt($totalAlumni, $pendingCount);

        AdminAiMessage::create([
            'user_id' => Auth::id(),
            'role'    => 'user',
            'content' => $request->message,
        ]);

        if (!$apiKey) {
            $fallback = $this->adminFallbackReply($request->message);
            AdminAiMessage::create(['user_id' => Auth::id(), 'role' => 'assistant', 'content' => $fallback]);
            return response()->json([
                'reply' => $fallback,
                'used_fallback' => true,
                'debug' => ['reason' => 'GROQ_API_KEY is empty/not configured'],
            ]);
        }

        $history = AdminAiMessage::where('user_id', Auth::id())
            ->orderByDesc('id')->take(20)->get()
            ->reverse()->values()
            ->map(fn($m) => ['role' => $m->role, 'content' => $m->content])
            ->toArray();

        try {
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $apiKey,
                'Content-Type'  => 'application/json',
            ])->timeout(20)->post('https://api.groq.com/openai/v1/chat/completions', [
                'model'       => 'openai/gpt-oss-120b',
                'max_tokens'  => 800,
                'temperature' => 0.7,
                'messages'    => array_merge(
                    [['role' => 'system', 'content' => $systemPrompt]],
                    $history
                ),
            ]);

            if ($response->successful()) {
                $aiReply    = $response->json('choices.0.message.content');
                $usedFallback = !$aiReply;
                $reply      = $aiReply ?? $this->adminFallbackReply($request->message);
                AdminAiMessage::create(['user_id' => Auth::id(), 'role' => 'assistant', 'content' => $reply]);
                return response()->json([
                    'reply' => $reply,
                    'used_fallback' => $usedFallback,
                    'debug' => $usedFallback ? ['reason' => 'Groq responded 200 but choices.0.message.content was empty', 'raw' => $response->json()] : null,
                ]);
            }

            Log::error('Admin AI HTTP error: ' . $response->status() . ' ' . $response->body());
            $fallback = $this->adminFallbackReply($request->message);
            AdminAiMessage::create(['user_id' => Auth::id(), 'role' => 'assistant', 'content' => $fallback]);
            return response()->json([
                'reply' => $fallback,
                'used_fallback' => true,
                'debug' => ['status' => $response->status(), 'body' => $response->body()],
            ]);
        } catch (\Exception $e) {
            Log::error('Admin AI error: ' . $e->getMessage());
            $fallback = $this->adminFallbackReply($request->message);
            AdminAiMessage::create(['user_id' => Auth::id(), 'role' => 'assistant', 'content' => $fallback]);
            return response()->json([
                'reply' => $fallback,
                'used_fallback' => true,
                'debug' => ['exception' => $e->getMessage()],
            ]);
        }
    }

    public function adminAiHistory()
    {
        $messages = AdminAiMessage::where('user_id', Auth::id())
            ->orderBy('id')->take(40)->get()
            ->map(fn($m) => ['role' => $m->role, 'content' => $m->content]);
        return response()->json(['messages' => $messages]);
    }

    public function adminAiDeleteMessage($id)
    {
        AdminAiMessage::where('user_id', Auth::id())->findOrFail($id)->delete();
        return response()->json(['success' => true]);
    }

    public function adminAiClearHistory()
    {
        AdminAiMessage::where('user_id', Auth::id())->delete();
        return response()->json(['success' => true]);
    }

    public function alumnusGet()
    {
        $alumni = Auth::user()->alumni;
        if (!$alumni) return response()->json(['error' => 'No alumni record.'], 403);

        $conversation = Conversation::where('alumni_id', $alumni->id)->first();
        if (!$conversation) {
            return response()->json(['messages' => [], 'status' => 'open']);
        }

        $messages = $conversation->messages()
            ->orderBy('created_at')
            ->get()
            ->map(fn($m) => [
                'id'              => $m->id,
                'body'            => $m->body,
                'sender_role'     => $m->sender_role,
                'attachment_url'  => $m->attachment_path ? asset('storage/' . $m->attachment_path) : null,
                'attachment_name' => $m->attachment_name,
                'time'            => $m->created_at->format('h:i A'),
            ]);

        return response()->json([
            'messages' => $messages,
            'status'   => $conversation->status,
        ]);
    }

    public function alumnus_send(Request $request)
    {
        $alumni = Auth::user()->alumni;
        if (!$alumni) return response()->json(['error' => 'No alumni record.'], 403);

        $conversation = Conversation::firstOrCreate(
            ['alumni_id' => $alumni->id],
            ['status' => 'open', 'last_message_at' => now()]
        );

        if ($conversation->status === 'closed') {
            return response()->json(['error' => 'This conversation has been closed.'], 403);
        }

        if ($request->hasFile('attachment')) {
            $request->validate([
                'body'       => 'nullable|string|max:5000',
                'attachment' => 'file|image|max:10240',
            ]);

            $file = $request->file('attachment');
            $path = $file->store('chat_attachments', 'public');
            $caption = $request->input('body', '');

            $userMessage = Message::create([
                'conversation_id' => $conversation->id,
                'sender_id'       => Auth::id(),
                'sender_role'     => 'alumnus',
                'body'            => $caption,
                'attachment_path' => $path,
                'attachment_name' => $file->getClientOriginalName(),
                'is_read'         => false,
            ]);

            $conversation->update(['last_message_at' => now()]);

            $aiPrompt = $caption !== ''
                ? $caption . ' [Alumnus also attached a photo/file for the admin to review.]'
                : '[Alumnus sent a photo/file attachment without a message.]';
            $aiReply = $this->getAIReply($aiPrompt, $alumni, $conversation, false);

            $aiMessage = Message::create([
                'conversation_id' => $conversation->id,
                'sender_id'       => YearbookNotifier::senderId(),
                'sender_role'     => 'admin',
                'body'            => $aiReply,
                'is_read'         => true,
            ]);

            $conversation->update(['last_message_at' => now()]);

            return response()->json([
                'user_message' => [
                    'id'              => $userMessage->id,
                    'body'            => $userMessage->body,
                    'sender_role'     => 'alumnus',
                    'time'            => $userMessage->created_at->format('h:i A'),
                    'attachment_url'  => asset('storage/' . $path),
                    'attachment_name' => $file->getClientOriginalName(),
                ],
                'ai_message' => [
                    'id'          => $aiMessage->id,
                    'body'        => $aiMessage->body,
                    'sender_role' => 'admin',
                    'time'        => $aiMessage->created_at->format('h:i A'),
                ],
                'yearbook_requested' => false,
            ]);
        }

        $request->validate(['body' => 'required|string|max:5000']);

        $yearbookDetected = $this->detectYearbookRequest($request->body);

        if ($yearbookDetected && Schema::hasTable('yearbook_requests')) {
            $batchYear = $alumni->year_graduated ?? date('Y');
            $existing  = \App\Models\YearbookRequest::where('alumni_id', $alumni->id)
                ->where('batch_year', $batchYear)
                ->whereIn('status', ['pending', 'approved'])
                ->first();

            if (!$existing) {
                \App\Models\YearbookRequest::create([
                    'alumni_id'  => $alumni->id,
                    'batch_year' => $batchYear,
                    'note'       => $request->body,
                    'status'     => 'pending',
                ]);
            }
        }

        $userMessage = Message::create([
            'conversation_id' => $conversation->id,
            'sender_id'       => Auth::id(),
            'sender_role'     => 'alumnus',
            'body'            => $request->body,
            'is_read'         => false,
        ]);

        $conversation->update(['last_message_at' => now()]);

        $aiReply = $this->getAIReply($request->body, $alumni, $conversation, $yearbookDetected);

        $aiMessage = Message::create([
            'conversation_id' => $conversation->id,
            'sender_id'       => YearbookNotifier::senderId(),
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

    public function alumnusRequestYearbook(Request $request)
    {
        $alumni = Auth::user()->alumni;
        if (!$alumni) return response()->json(['error' => 'No alumni record.'], 403);

        $batchYear = $request->input('batch_year', $alumni->year_graduated ?? date('Y'));

        if (Schema::hasTable('yearbook_requests')) {
            $existing = \App\Models\YearbookRequest::where('alumni_id', $alumni->id)
                ->where('batch_year', $batchYear)
                ->whereIn('status', ['pending', 'approved'])
                ->first();

            if ($existing) {
                $statusMsg = $existing->status === 'approved'
                    ? 'Your yearbook request for Batch ' . $batchYear . ' has already been approved! The admin will send it to you via Messages.'
                    : 'You already have a pending request for Batch ' . $batchYear . '. The admin will review it shortly.';

                return response()->json([
                    'message'        => $statusMsg,
                    'already_exists' => true,
                    'status'         => $existing->status,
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
            'body'            => "I would like to request the Yearbook for Batch {$batchYear}.",
            'is_read'         => false,
        ]);

        $aiMsg = Message::create([
            'conversation_id' => $conversation->id,
            'sender_id'       => YearbookNotifier::senderId(),
            'sender_role'     => 'admin',
            'body'            => "Your yearbook request for Batch {$batchYear} has been submitted. The admin will review it shortly. You will be notified once it is approved.",
            'is_read'         => true,
        ]);

        $conversation->update(['last_message_at' => now()]);

        return response()->json([
            'message'  => 'Yearbook request submitted.',
            'ai_reply' => $aiMsg->body,
        ]);
    }

    public function alumnus_poll(Request $request)
    {
        $alumni = Auth::user()->alumni;
        if (!$alumni) return response()->json([]);

        $conversation = Conversation::where('alumni_id', $alumni->id)->first();
        if (!$conversation) return response()->json([]);

        $after    = $request->query('after', 0);
        $messages = $conversation->messages()
            ->where('id', '>', $after)
            ->orderBy('created_at')
            ->get()
            ->map(fn($m) => [
                'id'              => $m->id,
                'body'            => $m->body,
                'sender_role'     => $m->sender_role,
                'attachment_url'  => $m->attachment_path ? asset('storage/' . $m->attachment_path) : null,
                'attachment_name' => $m->attachment_name,
                'time'            => $m->created_at->format('h:i A'),
            ]);

        return response()->json($messages);
    }

    public function alumnusUnread()
    {
        $alumni = Auth::user()->alumni;
        if (!$alumni) return response()->json(['count' => 0]);

        $conversation = Conversation::where('alumni_id', $alumni->id)->first();
        if (!$conversation) return response()->json(['count' => 0]);

        $count = $conversation->messages()
            ->where('sender_role', 'admin')
            ->where('is_read', false)
            ->count();

        return response()->json(['count' => $count]);
    }

    private function buildAdminSystemPrompt(int $totalAlumni, int $pendingCount): string
    {
        $strandBreakdown = \App\Models\Alumni::selectRaw('strand, count(*) as total')
            ->groupBy('strand')->get()
            ->map(fn($r) => "{$r->strand}: {$r->total}")->implode(', ');

        $yearBreakdown = \App\Models\Alumni::selectRaw('year_graduated, count(*) as total')
            ->groupBy('year_graduated')->orderByDesc('year_graduated')->take(5)->get()
            ->map(fn($r) => "Batch {$r->year_graduated}: {$r->total}")->implode(', ');

        $recentAlumni = \App\Models\Alumni::latest()->take(5)->get()
            ->map(fn($a) => "{$a->name} ({$a->strand}, {$a->year_graduated})")->implode('; ');

        $strandList   = \App\Models\Alumni::distinct()->pluck('strand')->filter()->implode(', ');
        $totalStrands = \App\Models\Alumni::distinct('strand')->count('strand');

        $approvedCount = Schema::hasTable('yearbook_requests')
            ? \App\Models\YearbookRequest::where('status', 'approved')->count() : 0;
        $rejectedCount = Schema::hasTable('yearbook_requests')
            ? \App\Models\YearbookRequest::where('status', 'rejected')->count() : 0;

        $requestsByStrand = Schema::hasTable('yearbook_requests')
            ? \App\Models\YearbookRequest::join('alumni', 'alumni.id', '=', 'yearbook_requests.alumni_id')
                ->selectRaw('alumni.strand, count(*) as total')
                ->groupBy('alumni.strand')->get()
                ->map(fn($r) => "{$r->strand}: {$r->total}")->implode(', ')
            : 'None';

        $totalYearbooks = Schema::hasTable('yearbooks') ? \App\Models\Yearbook::count() : 0;
        $yearbookList   = Schema::hasTable('yearbooks')
            ? \App\Models\Yearbook::orderByDesc('batch_year')->take(5)->get()
                ->map(fn($y) => "Batch {$y->batch_year}: {$y->title}")->implode('; ')
            : 'None';

        $totalAnnouncements     = \App\Models\Announcement::count();
        $publishedAnnouncements = \App\Models\Announcement::where('status', 'published')->count();
        $recentAnnouncements    = \App\Models\Announcement::where('status', 'published')->latest()->take(3)->get()
            ->map(fn($a) => "[{$a->category}] {$a->title}")->implode('; ');

        $openConversations   = Conversation::where('status', 'open')->count();
        $closedConversations = Conversation::where('status', 'closed')->count();
        $totalMessages       = Message::count();

        return "You are NAVS AI Assistant — the intelligent admin assistant for the Northern Antique Vocational School (NAVS) Alumni Portal.

You have full knowledge of the system's pages, features, and live data.

=== SYSTEM OVERVIEW ===
The NAVS Alumni Portal is a Laravel-based web app with two roles:
1. ADMIN — manages all data, approves requests, sends announcements, uploads yearbooks, chats with alumni
2. ALUMNUS — views their profile, downloads yearbooks, requests yearbooks, reads announcements, chats with support

=== LIVE SYSTEM DATA (right now) ===
- Total Alumni: {$totalAlumni}
- Alumni by Strand: {$strandBreakdown}
- Recent Batches: {$yearBreakdown}
- 5 Most Recent Alumni: {$recentAlumni}
- Active Strands ({$totalStrands}): {$strandList}
- Yearbook Requests — Pending: {$pendingCount}, Approved: {$approvedCount}, Rejected: {$rejectedCount}
- Yearbook Requests by Strand: {$requestsByStrand}
- Yearbook Files ({$totalYearbooks}): {$yearbookList}
- Announcements — Total: {$totalAnnouncements}, Published: {$publishedAnnouncements}
- Recent Announcements: {$recentAnnouncements}
- Conversations — Open: {$openConversations}, Closed: {$closedConversations}, Total Messages: {$totalMessages}

=== BEHAVIOR RULES ===
- Always reference live data when answering questions about stats or records
- When generating yearbook content, always tailor it to the specific strand and year if mentioned
- Be professional, warm, and concise
- Format responses with line breaks for readability — use bullet points when listing
- If the admin asks what you can do or help, show a full capability summary with current stats
- Never make up alumni names or data — only use what is provided above
- Never use emojis in your responses. Use plain text only.";
    }

    private function detectYearbookRequest(string $message): bool
    {
        $m        = mb_strtolower($message);
        $keywords = [
            'yearbook', 'year book', 'request yearbook', 'i want yearbook',
            'i need yearbook', 'send yearbook', 'get yearbook', 'my yearbook',
            'yearbook ko', 'gusto ko ng yearbook', 'kailangan ko ng yearbook',
            'pakibigay ng yearbook', 'ibigay mo yearbook', 'makuha ng yearbook',
            'gusto ko yearbook', 'palihug yearbook', 'hatagi ko yearbook',
            'gusto ko sang yearbook', 'yearbook ko man', 'haw-a ang yearbook',
            'want my yearbook', 'need my yearbook', 'can i get yearbook',
            'where is my yearbook', 'kuning yearbook', 'request ng yearbook',
        ];
        foreach ($keywords as $kw) {
            if (str_contains($m, $kw)) return true;
        }
        return false;
    }

    private function getAIReply(string $userMessage, $alumni, Conversation $conversation, bool $yearbookDetected = false): string
    {
        $apiKey = config('services.groq.key');
        if (!$apiKey) return $this->fallbackReply($userMessage, $alumni, $yearbookDetected);

        $availableYearbooks = Schema::hasTable('yearbooks')
            ? \App\Models\Yearbook::orderByDesc('batch_year')->get(['title', 'batch_year'])
                ->map(fn($y) => "Batch {$y->batch_year} - {$y->title}")->implode(', ')
            : 'None yet';

        $alumniYearbookRequest = Schema::hasTable('yearbook_requests')
            ? \App\Models\YearbookRequest::where('alumni_id', $alumni->id)->latest()->first()
            : null;
        $requestStatus = $alumniYearbookRequest
            ? "Last request: Batch {$alumniYearbookRequest->batch_year}, status: {$alumniYearbookRequest->status}"
            : 'No yearbook requests yet';

        $latestAnnouncements = Schema::hasTable('announcements')
            ? \App\Models\Announcement::where('status', 'published')->latest()->take(3)->get(['title', 'category'])
                ->map(fn($a) => "[{$a->category}] {$a->title}")->implode('; ')
            : 'None';

        $yearbookNote = $yearbookDetected
            ? "\n\nIMPORTANT: The alumnus is requesting a yearbook. Acknowledge that the request has been submitted for admin review."
            : '';

        $systemPrompt = "You are NAVS AI Assistant — a helpful, friendly support chatbot for the Northern Antique Vocational School (NAVS) Alumni Portal.

=== ALUMNUS PROFILE ===
- Name: {$alumni->name}
- Strand: {$alumni->strand}
- Batch Year: {$alumni->year_graduated}
- Student ID: " . ($alumni->student_id ?? 'Not set') . "
- Email: {$alumni->email}
- Yearbook Request Status: {$requestStatus}

=== PORTAL FEATURES ===
- My Profile tab: Update name, photo, strand, year graduated, student ID
- My Yearbooks tab: View and download yearbooks for their batch. Click Request Yearbook if their batch is not available.
- Announcements tab: Read published school news and events
- Security tab: Change their password
- Chat (this window): Talk to admin or AI support.

=== LIVE DATA ===
- Available Yearbooks: {$availableYearbooks}
- Latest Announcements: {$latestAnnouncements}

=== BEHAVIOR RULES ===
- Address the alumnus by their first name warmly
- Keep responses short and helpful (2 to 4 sentences usually enough)
- If they ask about their yearbook, check if Batch {$alumni->year_graduated} is in the available list above
- If they ask about announcements, mention the latest ones above
- Understand and respond naturally to Filipino, Bisaya, Ilonggo, and Antique dialects
- Never make up information — only reference what is provided
- Never use emojis in your responses. Use plain text only.{$yearbookNote}";

        $history = $conversation->messages()
            ->orderBy('created_at')->take(10)->get()
            ->map(fn($m) => [
                'role'    => $m->sender_role === 'alumnus' ? 'user' : 'assistant',
                'content' => $m->body,
            ])->toArray();

        try {
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $apiKey,
                'Content-Type'  => 'application/json',
            ])->timeout(15)->post('https://api.groq.com/openai/v1/chat/completions', [
                'model'       => 'openai/gpt-oss-120b',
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

            Log::error('Groq Alumnus AI HTTP error: ' . $response->status() . ' ' . $response->body());
        } catch (\Exception $e) {
            Log::error('Groq Alumnus AI error: ' . $e->getMessage());
        }

        return $this->fallbackReply($userMessage, $alumni, $yearbookDetected);
    }

    private function adminFallbackReply(string $message): string
    {
        $m = mb_strtolower($message);

        $wantsCount     = str_contains($m, 'how many') || str_contains($m, 'count') || str_contains($m, 'total') || str_contains($m, 'number of');
        $mentionsReq    = str_contains($m, 'request');
        $mentionsYB     = str_contains($m, 'yearbook') || str_contains($m, 'year book');
        $mentionsAlum   = str_contains($m, 'alumni') || str_contains($m, 'alumnus') || str_contains($m, 'alumnae') || str_contains($m, 'graduate');
        $mentionsPend   = str_contains($m, 'pending');
        $mentionsApp    = str_contains($m, 'approved') || str_contains($m, 'approval');
        $mentionsRej    = str_contains($m, 'rejected') || str_contains($m, 'denied') || str_contains($m, 'decline');
        $mentionsAnn    = str_contains($m, 'announce');
        $mentionsStrand = str_contains($m, 'strand');
        $mentionsBatch  = str_contains($m, 'batch') || str_contains($m, 'graduating year') || str_contains($m, 'year graduated');
        $mentionsMsg    = str_contains($m, 'message') || str_contains($m, 'conversation') || str_contains($m, 'chat');

        $hasYBRequests = Schema::hasTable('yearbook_requests');
        $totalYBReqs   = $hasYBRequests ? \App\Models\YearbookRequest::count() : 0;
        $pendingCount  = $hasYBRequests ? \App\Models\YearbookRequest::where('status', 'pending')->count()  : 0;
        $approvedCount = $hasYBRequests ? \App\Models\YearbookRequest::where('status', 'approved')->count() : 0;
        $rejectedCount = $hasYBRequests ? \App\Models\YearbookRequest::where('status', 'rejected')->count() : 0;

        if ($mentionsYB && $mentionsReq && ($wantsCount || $mentionsAlum)) {
            return "A total of {$totalYBReqs} alumni have submitted a yearbook request — "
                . "{$pendingCount} pending, {$approvedCount} approved, {$rejectedCount} rejected.";
        }

        if ($mentionsPend && $mentionsYB) {
            $word = $pendingCount === 1 ? 'request is' : 'requests are';
            return "There {$word} {$pendingCount} pending yearbook {$word} awaiting review.";
        }

        if ($mentionsApp && $mentionsYB) {
            $word = $approvedCount === 1 ? 'request has' : 'requests have';
            return "{$approvedCount} yearbook {$word} been approved so far.";
        }

        if ($mentionsRej && $mentionsYB) {
            $word = $rejectedCount === 1 ? 'request has' : 'requests have';
            return "{$rejectedCount} yearbook {$word} been rejected.";
        }

        if ($mentionsStrand && $wantsCount) {
            $breakdown = \App\Models\Alumni::selectRaw('strand, count(*) as total')
                ->groupBy('strand')->get()
                ->map(fn($r) => "{$r->strand}: {$r->total}")->implode(', ');
            return $breakdown !== '' ? "Alumni by strand — {$breakdown}." : "No strand data recorded yet.";
        }

        if ($mentionsBatch && $wantsCount) {
            $breakdown = \App\Models\Alumni::selectRaw('year_graduated, count(*) as total')
                ->groupBy('year_graduated')->orderByDesc('year_graduated')->take(5)->get()
                ->map(fn($r) => "Batch {$r->year_graduated}: {$r->total}")->implode(', ');
            return $breakdown !== '' ? "Recent batches — {$breakdown}." : "No batch data recorded yet.";
        }

        if ($mentionsAlum && $wantsCount) {
            $total = \App\Models\Alumni::count();
            return "There are currently {$total} alumni registered in the system.";
        }

        if ($mentionsPend) {
            return "There are {$pendingCount} pending yearbook requests awaiting review.";
        }

        if ($mentionsYB) {
            $totalYearbooks = Schema::hasTable('yearbooks') ? \App\Models\Yearbook::count() : 0;
            $word = $totalYearbooks === 1 ? 'file' : 'files';
            return "There are {$totalYearbooks} yearbook {$word} uploaded. You can manage them from the Yearbook Files page.";
        }

        if ($mentionsAnn) {
            $total     = \App\Models\Announcement::count();
            $published = \App\Models\Announcement::where('status', 'published')->count();
            return "There are {$total} announcements total, {$published} of which are published.";
        }

        if ($mentionsMsg) {
            $open   = Conversation::where('status', 'open')->count();
            $closed = Conversation::where('status', 'closed')->count();
            $word   = $open === 1 ? 'conversation' : 'conversations';
            return "You have {$open} open {$word} and {$closed} closed. Check the Messages page to reply.";
        }

        $totalAlumni = \App\Models\Alumni::count();
        return "I am your NAVS AI assistant. I can help with alumni statistics, yearbook requests, announcements, and messages. "
            . "Right now there are {$totalAlumni} alumni and {$pendingCount} pending yearbook requests. What do you need?";
    }

    private function fallbackReply(string $message, $alumni, bool $yearbookDetected = false): string
    {
        $name = explode(' ', $alumni->name)[0];
        $year = $alumni->year_graduated;

        if ($yearbookDetected) {
            return "Hi {$name}, your yearbook request for Batch {$year} has been submitted to the admin for review. You will be notified once it is processed.";
        }

        $m = mb_strtolower($message);

        if (str_contains($m, 'yearbook'))
            return "Hi {$name}, your yearbook for Batch {$year} will appear in the My Yearbooks tab once uploaded by admin. You can also use the Request Yearbook button to request it.";
        if (str_contains($m, 'download'))
            return "To download your yearbook, go to the My Yearbooks tab and click the Download button next to your batch year.";
        if (str_contains($m, 'profile') || str_contains($m, 'update'))
            return "You can update your profile anytime in the My Profile tab. Add a photo, fill in your details, and click Save.";
        if (str_contains($m, 'password'))
            return "To change your password, go to the Security tab in your dashboard and enter your current and new password.";
        if (str_contains($m, 'announcement'))
            return "Check the Announcements tab on your dashboard for the latest news and updates from NAVS.";

        return "Hi {$name}, I am here to help you with your yearbook, profile, announcements, and other portal features. What do you need?";
    }
}