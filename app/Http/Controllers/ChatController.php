<?php

namespace App\Http\Controllers;

use App\Services\GeminiClient;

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
    /**
     * The conversation list on the left of every Messages screen (the AI
     * Assistant pinned first, then the alumni chats, newest first).
     */
    private function conversationList(): array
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

        $aiLast = AdminAiMessage::where('user_id', Auth::id())->latest('id')->first();
        $assistant = [
            'count'        => AdminAiMessage::where('user_id', Auth::id())->count(),
            'last_message' => $aiLast ? \Illuminate\Support\Str::limit($aiLast->content, 60) : 'Ask about alumni, announcements or yearbook writing.',
            'last_time'    => $aiLast?->created_at?->diffForHumans() ?? '',
        ];

        return [
            'conversations' => $conversations,
            'totalUnread'   => $conversations->sum('unread'),
            'assistant'     => $assistant,
        ];
    }

    public function adminIndex()
    {
        return view('admin.chat', $this->conversationList() + ['activeChat' => null]);
    }

    public function adminShow($id)
    {
        $conversation = Conversation::with(['alumni', 'messages.sender'])->findOrFail($id);

        $conversation->messages()
            ->where('sender_role', 'alumnus')
            ->where('is_read', false)
            ->update(['is_read' => true]);

        $alumni   = $conversation->alumni;
        $messages = $conversation->messages->sortBy('id')
            ->map(fn($m) => $this->messagePayload($m, $alumni, true) + ['date' => $m->created_at->format('M d, Y')]);

        // Only yearbooks this alumnus is able to open can be sent to them.
        $yearbooks = $alumni
            ? \App\Models\Yearbook::visibleTo($alumni)->orderByDesc('updated_at')->get(['id', 'title', 'batch_year'])
            : collect();

        $aiPaused = $this->adminIsActive($conversation);

        // Read first, so the list on the left no longer counts these as unread.
        return view('admin.chat-show', compact('conversation', 'messages', 'alumni', 'yearbooks', 'aiPaused')
            + $this->conversationList() + ['activeChat' => $conversation->id]);
    }

    public function adminSend(Request $request, $id)
    {
        $conversation = Conversation::findOrFail($id);

        if ($request->hasFile('attachment')) {
            $request->validate([
                'body'       => 'nullable|string|max:5000',
                // Photos and common documents only; no HTML, SVG or scripts.
                'attachment' => 'file|mimes:jpg,jpeg,png,webp,pdf,doc,docx,xls,xlsx|max:20480',
            ]);
            $file = $request->file('attachment');
            $path = $file->store('chat_attachments', 'local');   // private: served by attachment()
            if (str_starts_with((string) $file->getMimeType(), 'image/')) {
                \App\Support\YearbookPhotos::optimise(\Illuminate\Support\Facades\Storage::disk('local')->path($path));
            }

            $msg = Message::create([
                'conversation_id' => $conversation->id,
                'sender_id'       => Auth::id(),
                'sender_role'     => 'admin',
                'body'            => (string) $request->input('body', ''),   // the column is NOT NULL
                'attachment_path' => $path,
                'attachment_name' => $file->getClientOriginalName(),
                'is_read'         => false,
            ]);

            $conversation->update(['last_message_at' => now()]);

            return response()->json($this->messagePayload($msg, $conversation->alumni, true));
        }

        $request->validate([
            'body'        => 'required_without:yearbook_id|nullable|string|max:5000',
            'yearbook_id' => 'nullable|integer',
        ]);

        $body = (string) $request->body;

        // Sending a yearbook: it must be one this alumnus can open, and the
        // message text is built here so both sides can turn it into a link.
        if ($yearbookId = $request->input('yearbook_id')) {
            $yb = \App\Models\Yearbook::find($yearbookId);
            if (!$yb || !$yb->isVisibleTo($conversation->alumni)) {
                return response()->json(['error' => 'This alumnus cannot open that yearbook (different batch or strand).'], 422);
            }
            $body = '📚 Yearbook sent: ' . $yb->title;
        }

        $msg = Message::create([
            'conversation_id' => $conversation->id,
            'sender_id'       => Auth::id(),
            'sender_role'     => 'admin',
            'body'            => $body,
            'is_read'         => false,
        ]);

        $conversation->update(['last_message_at' => now()]);

        return response()->json($this->messagePayload($msg, $conversation->alumni, true));
    }

    public function adminPoll(Request $request, $id)
    {
        $conversation = Conversation::with('alumni')->findOrFail($id);
        $after        = (int) $request->query('after', 0);

        $messages = $conversation->messages()->with('sender')
            ->where('id', '>', $after)
            ->orderBy('id')
            ->get();

        // The admin has this conversation open, so new alumnus messages are read.
        $conversation->messages()->where('sender_role', 'alumnus')->where('is_read', false)->update(['is_read' => true]);

        return response()->json($messages->map(fn($m) => $this->messagePayload($m, $conversation->alumni, true))->values());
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

        $gemini       = app(GeminiClient::class);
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

        if (!$gemini->configured()) {
            $fallback = $this->adminFallbackReply($request->message);
            AdminAiMessage::create(['user_id' => Auth::id(), 'role' => 'assistant', 'content' => $fallback]);
            return response()->json([
                'reply' => $fallback,
                'used_fallback' => true,
                'debug' => ['reason' => 'GEMINI_API_KEY is empty/not configured'],
            ]);
        }

        $history = AdminAiMessage::where('user_id', Auth::id())
            ->orderByDesc('id')->take(20)->get()
            ->reverse()->values()
            ->map(fn($m) => ['role' => $m->role, 'content' => $m->content])
            ->toArray();

        $aiReply = $gemini->chat($systemPrompt, $history, ['max_tokens' => 800, 'temperature' => 0.7, 'timeout' => 25]);
        $reply   = $aiReply ?? $this->adminFallbackReply($request->message);
        AdminAiMessage::create(['user_id' => Auth::id(), 'role' => 'assistant', 'content' => $reply]);

        return response()->json([
            'reply'         => $reply,
            'used_fallback' => $aiReply === null,
            'debug'         => $aiReply === null ? ['reason' => 'Gemini did not answer; see storage/logs/laravel.log'] : null,
        ]);
    }

    /** The AI Assistant conversation, shown on the Messages page next to the alumni chats. */
    public function adminAssistant()
    {
        $messages = AdminAiMessage::where('user_id', Auth::id())->orderBy('id')->get();

        return view('admin.chat-assistant', [
            'messages'  => $messages,
            'aiVisible' => \App\Models\Setting::aiAssistantVisible(Auth::id()),
        ] + $this->conversationList() + ['activeChat' => 'assistant']);
    }

    /** Show or hide the floating AI Assistant button for the signed-in admin. */
    public function adminAiVisibility(Request $request)
    {
        $data = $request->validate(['visible' => 'required|boolean']);
        \App\Models\Setting::setAiAssistantVisible(Auth::id(), (bool) $data['visible']);

        $message = $data['visible']
            ? 'The AI Assistant button is shown again.'
            : 'The AI Assistant button is hidden. Turn it back on in Settings → AI Assistant, or chat with it under Messages.';

        return $request->expectsJson()
            ? response()->json(['success' => true, 'visible' => (bool) $data['visible'], 'message' => $message])
            : back()->with('success', $message);
    }

    public function adminAiHistory()
    {
        $messages = AdminAiMessage::where('user_id', Auth::id())
            ->orderByDesc('id')->take(40)->get()->reverse()->values()
            ->map(fn($m) => ['id' => $m->id, 'role' => $m->role, 'content' => $m->content, 'time' => $m->created_at?->format('M d, g:i A')]);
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

    // ─── Shared message shape ────────────────────────────────────────────────
    // One place decides how a message is labelled, so the alumnus widget and the
    // admin screens always agree on who wrote what.

    /** Minutes after a real admin reply during which the AI stays quiet. */
    private const HUMAN_TAKEOVER_MINUTES = 15;

    private function messagePayload(Message $m, $alumni = null, bool $forAdmin = false): array
    {
        $type = $m->sender_role === 'alumnus' ? 'alumnus' : ($m->sender_type ?: 'person');

        $name = match ($type) {
            'alumnus' => $alumni->name ?? ($m->sender->name ?? 'Alumnus'),
            'ai'      => 'NAVS AI Assistant',
            'system'  => 'NAVS Alumni Office',
            default   => $m->sender->name ?? 'School Admin',
        };

        // "📚 Yearbook sent: <title>" becomes a download link the reader may open.
        $yearbookUrl = null;
        if ($m->body && preg_match('/^📚 Yearbook sent: (.+)$/u', $m->body, $match)) {
            $yb = \App\Models\Yearbook::where('title', trim($match[1]))->latest('id')->first();
            if ($yb && $forAdmin) {
                $yearbookUrl = route('yearbook.download', $yb->id);
            } elseif ($yb && $yb->isVisibleTo($alumni)) {
                $yearbookUrl = route('alumnus.yearbook.download', $yb->id);
            }
        }

        return [
            'id'              => $m->id,
            'body'            => $m->body,
            'sender_role'     => $m->sender_role,
            'sender_type'     => $type,
            'sender_name'     => $name,
            'attachment_url'  => $m->attachment_path ? route('chat.attachment', $m->id) : null,
            'attachment_name' => $m->attachment_name,
            'attachment_is_image' => $m->attachment_path ? (bool) preg_match('/\.(jpe?g|png|webp)$/i', $m->attachment_path) : false,
            'yearbook_url'    => $yearbookUrl,
            'time'            => $m->created_at->format('h:i A'),
        ];
    }

    /**
     * A chat attachment, only for the alumnus of that conversation and for
     * administrators. New files are private; older ones may still be public.
     */
    public function attachment($id)
    {
        $m = Message::with('conversation')->findOrFail($id);
        abort_unless(\Illuminate\Support\Facades\Gate::allows('open-attachment', $m), 403);

        foreach (['local', 'public'] as $disk) {
            $store = \Illuminate\Support\Facades\Storage::disk($disk);
            if ($store->exists($m->attachment_path)) {
                $mime  = (string) $store->mimeType($m->attachment_path);
                $image = in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true);
                $name  = preg_replace('/[^\w.\- ]+/u', '_', $m->attachment_name ?: 'attachment');
                // Only real images are shown in the browser; anything else downloads,
                // so an uploaded file can never run as a page on this site.
                return response()->file($store->path($m->attachment_path), [
                    'Content-Type'           => $image ? $mime : 'application/octet-stream',
                    'Content-Disposition'    => ($image ? 'inline' : 'attachment') . '; filename="' . $name . '"',
                    'X-Content-Type-Options' => 'nosniff',
                    'Content-Security-Policy' => "default-src 'none'; img-src 'self'; style-src 'unsafe-inline'; sandbox",
                    'Cache-Control'          => 'private, no-store',
                ]);
            }
        }
        abort(404);
    }

    /** True while a real admin is talking in this conversation. */
    private function adminIsActive(Conversation $conversation): bool
    {
        return $conversation->messages()
            ->where('sender_role', 'admin')
            ->whereNull('sender_type')
            ->where('created_at', '>=', now()->subMinutes(self::HUMAN_TAKEOVER_MINUTES))
            ->exists();
    }

    /** The newest yearbook this alumnus can already open, if any. */
    private function availableYearbook($alumni): ?\App\Models\Yearbook
    {
        return Schema::hasTable('yearbooks')
            ? \App\Models\Yearbook::visibleTo($alumni)->latest('updated_at')->first()
            : null;
    }

    /** The alumnus has seen the school's messages once the chat is open. */
    private function markSchoolMessagesRead(Conversation $conversation): void
    {
        $conversation->messages()
            ->where('sender_role', 'admin')
            ->where('is_read', false)
            ->update(['is_read' => true]);
    }

    public function alumnusGet()
    {
        $alumni = Auth::user()->alumni;
        if (!$alumni) return response()->json(['error' => 'Your alumni record could not be found. Please contact the school office.'], 403);

        $conversation = Conversation::where('alumni_id', $alumni->id)->first();
        if (!$conversation) {
            return response()->json(['messages' => [], 'status' => 'open']);
        }

        $this->markSchoolMessagesRead($conversation);

        $messages = $conversation->messages()->with('sender')
            ->orderBy('created_at')->orderBy('id')
            ->get()
            ->map(fn($m) => $this->messagePayload($m, $alumni));

        return response()->json([
            'messages' => $messages,
            'status'   => $conversation->status,
        ]);
    }

    public function alumnus_send(Request $request)
    {
        $alumni = Auth::user()->alumni;
        if (!$alumni) return response()->json(['error' => 'Your alumni record could not be found. Please contact the school office.'], 403);

        $conversation = Conversation::firstOrCreate(
            ['alumni_id' => $alumni->id],
            ['status' => 'open', 'last_message_at' => now()]
        );

        if ($conversation->status === 'closed') {
            return response()->json(['error' => 'This conversation has been closed.'], 403);
        }

        $requestCreated = false;
        $yearbookReady  = null;

        if ($request->hasFile('attachment')) {
            $request->validate([
                'body'       => 'nullable|string|max:5000',
                'attachment' => 'file|image|mimes:jpg,jpeg,png,webp|max:10240|dimensions:max_width=8000,max_height=8000',
            ]);

            $file    = $request->file('attachment');
            $path    = $file->store('chat_attachments', 'local');   // private: served by attachment()
            \App\Support\YearbookPhotos::optimise(\Illuminate\Support\Facades\Storage::disk('local')->path($path));   // drops GPS/EXIF
            $caption = (string) $request->input('body', '');

            $userMessage = Message::create([
                'conversation_id' => $conversation->id,
                'sender_id'       => Auth::id(),
                'sender_role'     => 'alumnus',
                'body'            => $caption,
                'attachment_path' => $path,
                'attachment_name' => $file->getClientOriginalName(),
                'is_read'         => false,
            ]);

            $aiPrompt = $caption !== ''
                ? $caption . ' [Alumnus also attached a photo/file for the admin to review.]'
                : '[Alumnus sent a photo/file attachment without a message.]';
        } else {
            $request->validate(['body' => 'required|string|max:5000']);

            // Asking about the yearbook files a request only when there is no
            // yearbook to open yet; otherwise the reply points to My Yearbooks.
            if ($this->detectYearbookRequest($request->body) && Schema::hasTable('yearbook_requests')) {
                $yearbookReady = $this->availableYearbook($alumni);
                if (!$yearbookReady) {
                    $requestCreated = $this->fileYearbookRequest($alumni, $request->body);
                }
            }

            $userMessage = Message::create([
                'conversation_id' => $conversation->id,
                'sender_id'       => Auth::id(),
                'sender_role'     => 'alumnus',
                'body'            => $request->body,
                'is_read'         => false,
            ]);

            $aiPrompt = $request->body;
        }

        $conversation->update(['last_message_at' => now()]);

        // While a real admin is answering, the AI does not talk over them.
        $aiMessage = null;
        if (!$this->adminIsActive($conversation)) {
            $aiReply = $this->getAIReply($aiPrompt, $alumni, $conversation, $userMessage->id, $requestCreated, $yearbookReady);

            $aiMessage = Message::create([
                'conversation_id' => $conversation->id,
                'sender_id'       => YearbookNotifier::senderId(),
                'sender_role'     => 'admin',
                'sender_type'     => 'ai',
                'body'            => $aiReply,
                'is_read'         => true,
            ]);

            $conversation->update(['last_message_at' => now()]);
        }

        return response()->json([
            'user_message'       => $this->messagePayload($userMessage, $alumni),
            'ai_message'         => $aiMessage ? $this->messagePayload($aiMessage, $alumni) : null,
            'yearbook_requested' => $requestCreated,
        ]);
    }

    /**
     * File a yearbook request for the alumnus's own batch, unless one is already
     * open. Returns true when a new request was created.
     */
    private function fileYearbookRequest($alumni, string $note): bool
    {
        $batchYear = $alumni->year_graduated ?? date('Y');

        $exists = \App\Models\YearbookRequest::where('alumni_id', $alumni->id)
            ->where('batch_year', $batchYear)
            ->whereIn('status', ['pending', 'approved'])
            ->exists();

        if ($exists) return false;

        \App\Models\YearbookRequest::create([
            'alumni_id'  => $alumni->id,
            'batch_year' => $batchYear,
            'note'       => $note,
            'status'     => 'pending',
        ]);

        return true;
    }

    public function alumnusRequestYearbook(Request $request)
    {
        $alumni = Auth::user()->alumni;
        if (!$alumni) return response()->json(['error' => 'Your alumni record could not be found. Please contact the school office.'], 403);
        $request->validate(['note' => 'nullable|string|max:1000']);

        // Always the alumnus's own batch: they can only open their own yearbook.
        $batchYear = $alumni->year_graduated ?? date('Y');

        // Nothing to request when the yearbook can already be opened.
        if ($this->availableYearbook($alumni)) {
            return response()->json([
                'message'        => "Your Batch {$batchYear} yearbook is already available. Open it from the My Yearbooks tab.",
                'already_exists' => true,
                'status'         => 'available',
            ]);
        }

        if (Schema::hasTable('yearbook_requests')) {
            $existing = \App\Models\YearbookRequest::where('alumni_id', $alumni->id)
                ->where('batch_year', $batchYear)
                ->whereIn('status', ['pending', 'approved'])
                ->first();

            if ($existing) {
                $statusMsg = $existing->status === 'approved'
                    ? "Your request for the Batch {$batchYear} yearbook was approved. It will appear in My Yearbooks, and you'll get a message here, as soon as it is published."
                    : "You already have a pending request for Batch {$batchYear}. The admin will review it shortly.";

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

        $ack = Message::create([
            'conversation_id' => $conversation->id,
            'sender_id'       => YearbookNotifier::senderId(),
            'sender_role'     => 'admin',
            'sender_type'     => 'system',
            'body'            => "Your yearbook request for Batch {$batchYear} has been submitted. The admin will review it shortly. You will be notified here once it is approved.",
            'is_read'         => true,
        ]);

        $conversation->update(['last_message_at' => now()]);

        return response()->json([
            'message'  => 'Yearbook request submitted.',
            'ai_reply' => $ack->body,
        ]);
    }

    public function alumnus_poll(Request $request)
    {
        $alumni = Auth::user()->alumni;
        if (!$alumni) return response()->json([]);

        $conversation = Conversation::where('alumni_id', $alumni->id)->first();
        if (!$conversation) return response()->json([]);

        $after    = (int) $request->query('after', 0);
        $messages = $conversation->messages()->with('sender')
            ->where('id', '>', $after)
            ->orderBy('created_at')->orderBy('id')
            ->get();

        // The panel is open while it polls, so new replies are being read.
        $this->markSchoolMessagesRead($conversation);

        return response()->json($messages->map(fn($m) => $this->messagePayload($m, $alumni))->values());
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

        // Privacy: no names or contact details are sent to the AI provider,
        // only counts (see the Privacy Notice, section 4).
        $recentAlumni = \App\Models\Alumni::latest()->take(5)->get()
            ->map(fn($a) => "one {$a->strand} graduate of {$a->year_graduated}")->implode('; ');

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

    private function getAIReply(string $userMessage, $alumni, Conversation $conversation, ?int $currentMessageId = null, bool $requestCreated = false, $yearbookReady = null): string
    {
        $gemini = app(GeminiClient::class);
        // Switched off in Settings, or no key: built-in answers, nothing leaves the server.
        if (!$gemini->configured() || !\App\Models\Setting::alumniAiEnabled()) {
            return $this->fallbackReply($userMessage, $alumni, $requestCreated, $yearbookReady);
        }

        $myYearbook     = $this->availableYearbook($alumni);
        $myYearbookLine = $myYearbook
            ? "AVAILABLE NOW in the My Yearbooks tab ({$myYearbook->title})"
            : 'Not published yet';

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

        $yearbookNote = '';
        if ($requestCreated) {
            $yearbookNote = "\n\nIMPORTANT: A yearbook request for Batch {$alumni->year_graduated} has just been filed for this alumnus. Tell them it was submitted for admin review and that they will get a message here once it is published.";
        } elseif ($yearbookReady) {
            $yearbookNote = "\n\nIMPORTANT: The alumnus asked about their yearbook. It is already available: tell them to open the My Yearbooks tab and press View or Download. No request is needed.";
        }

        $systemPrompt = "You are NAVS AI Assistant — a helpful, friendly support chatbot for the Northern Antique Vocational School (NAVS) Alumni Portal.

=== ALUMNUS PROFILE (minimal on purpose: no email, ID or contact details) ===
- First name: " . explode(' ', trim((string) $alumni->name))[0] . "
- Strand: {$alumni->strand}
- Batch Year: {$alumni->year_graduated}
- Their yearbook: {$myYearbookLine}
- Yearbook Request Status: {$requestStatus}

=== PORTAL FEATURES ===
- My Profile tab: update name, photo, section, contact and career details. Strand, graduation year and email are locked; if one is wrong, the alumnus should say so in this chat so the admin can correct it.
- My Yearbooks tab: view and download the yearbook of their own batch, and the events album of their year. The Request Yearbook button in this chat asks the admin to publish it when it is not available yet.
- News tab: read published school announcements and events
- Security tab: change their password. A forgotten password is reset by the admin.
- Chat (this window): you are the automatic AI assistant; a school admin may also reply here personally.

=== LIVE DATA ===
- Latest Announcements: {$latestAnnouncements}

=== BEHAVIOR RULES ===
- Address the alumnus by their first name warmly
- Keep responses short and helpful (2 to 4 sentences usually enough)
- For yearbook questions use only the 'Their yearbook' line above; alumni can only open their own batch's yearbook
- If they ask about announcements, mention the latest ones above
- Understand and respond naturally to Filipino, Bisaya, Ilonggo, and Antique dialects
- Never make up information — only reference what is provided
- Never use emojis in your responses. Use plain text only.{$yearbookNote}";

        // The latest ten messages before this one, oldest first.
        $history = $conversation->messages()
            ->when($currentMessageId, fn($q, $id) => $q->where('id', '<', $id))
            ->orderByDesc('id')->take(10)->get()->reverse()->values()
            ->map(fn($m) => [
                'role'    => $m->sender_role === 'alumnus' ? 'user' : 'assistant',
                'content' => $m->body,
            ])->toArray();

        $reply = $gemini->chat(
            $systemPrompt,
            array_merge($history, [['role' => 'user', 'content' => $userMessage]]),
            ['max_tokens' => 400, 'temperature' => 0.7, 'timeout' => 20]
        );

        return $reply ?? $this->fallbackReply($userMessage, $alumni, $requestCreated, $yearbookReady);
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
            return "There " . ($totalYBReqs === 1 ? 'is 1 yearbook request' : "are {$totalYBReqs} yearbook requests") . " in total — "
                . "{$pendingCount} pending, {$approvedCount} approved, {$rejectedCount} rejected.";
        }

        if ($mentionsPend && $mentionsYB) {
            return $this->pendingSentence($pendingCount);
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
            return $this->pendingSentence($pendingCount);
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

    private function pendingSentence(int $count): string
    {
        return $count === 1
            ? 'There is 1 pending yearbook request awaiting review.'
            : "There are {$count} pending yearbook requests awaiting review.";
    }

    private function fallbackReply(string $message, $alumni, bool $requestCreated = false, $yearbookReady = null): string
    {
        $name = explode(' ', $alumni->name)[0];
        $year = $alumni->year_graduated;

        if ($requestCreated) {
            return "Hi {$name}, your yearbook request for Batch {$year} has been submitted to the admin for review. You will get a message here once it is published.";
        }

        $m = mb_strtolower($message);
        $asksYearbook = str_contains($m, 'yearbook') || str_contains($m, 'year book') || str_contains($m, 'download');

        if ($yearbookReady || ($asksYearbook && $this->availableYearbook($alumni)))
            return "Hi {$name}, your Batch {$year} yearbook is already available. Open the My Yearbooks tab and press View or Download.";
        if ($asksYearbook)
            return "Hi {$name}, your Batch {$year} yearbook is not published yet. It will appear in the My Yearbooks tab once the admin publishes it, and you will get a message here.";
        if (str_contains($m, 'strand') || str_contains($m, 'graduat') || str_contains($m, 'wrong'))
            return "Your strand, graduation year and email are locked on your profile. Tell us here what needs correcting and the admin will update it for you.";
        if (str_contains($m, 'forgot'))
            return "If you forget your password, the admin can reset it for you. While you are signed in, you can change it any time in the Security tab.";
        if (str_contains($m, 'profile') || str_contains($m, 'update'))
            return "You can update your profile anytime in the My Profile tab. Add a photo, fill in your details, and click Save.";
        if (str_contains($m, 'password'))
            return "To change your password, go to the Security tab in your dashboard and enter your current and new password.";
        if (str_contains($m, 'announcement'))
            return "Check the Announcements tab on your dashboard for the latest news and updates from NAVS.";

        return "Hi {$name}, I am here to help you with your yearbook, profile, announcements, and other portal features. What do you need?";
    }
}