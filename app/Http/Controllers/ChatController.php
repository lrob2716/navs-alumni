<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\Alumni;

class ChatController extends Controller
{
    /* ══════════════════════════
       ADMIN SIDE
    ══════════════════════════ */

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

    public function adminShow($id)
    {
        $conversation = Conversation::with(['alumni', 'messages.sender'])
            ->findOrFail($id);

        $conversation->messages()
            ->where('sender_role', 'alumnus')
            ->where('is_read', false)
            ->update(['is_read' => true]);

        $messages = $conversation->messages;
        $alumni   = $conversation->alumni;

        return view('admin.chat-show', compact('conversation', 'messages', 'alumni'));
    }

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

        Message::where('conversation_id', $id)
            ->where('sender_role', 'alumnus')
            ->where('is_read', false)
            ->update(['is_read' => true]);

        return response()->json($messages);
    }

    public function adminToggleStatus($id)
    {
        $conversation = Conversation::findOrFail($id);
        $conversation->update([
            'status' => $conversation->status === 'open' ? 'closed' : 'open'
        ]);
        return back()->with('success', 'Conversation status updated.');
    }

    /* ══════════════════════════
       ALUMNUS SIDE — AI CHATBOT
    ══════════════════════════ */

    /**
     * Get or create conversation + load messages.
     */
    public function alumnusGet()
    {
        $alumni = Auth::user()->alumni;
        if (!$alumni) return response()->json(['error' => 'No alumni record found.'], 404);

        $conversation = Conversation::firstOrCreate(
            ['alumni_id' => $alumni->id],
            ['status' => 'open', 'last_message_at' => now()]
        );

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

    /**
     * Send message + get AI reply using OpenAI.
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
            return response()->json(['error' => 'This conversation has been closed.'], 403);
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

        // Build AI reply
        $aiReply = $this->getAIReply($request->body, $alumni, $conversation);

        // Save AI reply as admin message
        $aiMessage = Message::create([
            'conversation_id' => $conversation->id,
            'sender_id'       => 1, // admin user id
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
        ]);
    }

    /**
     * Get AI reply from OpenAI GPT.
     */
    private function getAIReply(string $userMessage, $alumni, $conversation): string
    {
        $apiKey = config('services.openai.key');

        // Fallback if no API key configured
        if (!$apiKey) {
            return $this->fallbackReply($userMessage, $alumni);
        }

        // Build conversation history (last 10 messages for context)
        $history = $conversation->messages()
            ->orderBy('created_at')
            ->take(10)
            ->get()
            ->map(fn($m) => [
                'role'    => $m->sender_role === 'alumnus' ? 'user' : 'assistant',
                'content' => $m->body,
            ])->toArray();

        $systemPrompt = "You are NAVS AI Assistant, a helpful chatbot for the Northern Antique Vocational School (NAVS) Alumni Portal. 
You are talking to an alumnus named {$alumni->name} who graduated from the {$alumni->strand} strand in {$alumni->year_graduated}.
Your job is to:
- Help alumni with questions about their profile, yearbooks, announcements, and the portal
- Answer questions about NAVS school programs and alumni activities
- Be friendly, professional, and concise
- If asked about specific school records or admin matters, advise them to contact the admin directly
- Keep responses short and clear (2-4 sentences max unless more detail is needed)
Always respond in a helpful, warm, and professional tone.";

        try {
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $apiKey,
                'Content-Type'  => 'application/json',
            ])->timeout(15)->post('https://api.openai.com/v1/chat/completions', [
                'model'       => 'gpt-4o-mini', // cheap + fast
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
                    ?? $this->fallbackReply($userMessage, $alumni);
            }
        } catch (\Exception $e) {
            \Log::error('OpenAI error: ' . $e->getMessage());
        }

        return $this->fallbackReply($userMessage, $alumni);
    }

    /**
     * Fallback replies when OpenAI is not configured.
     */
    private function fallbackReply(string $message, $alumni): string
    {
        $m = strtolower($message);
        $name = explode(' ', $alumni->name)[0];

        if (str_contains($m, 'yearbook'))
            return "Hi {$name}! 📚 Your yearbook for batch {$alumni->year_graduated} will appear in the 'My Yearbooks' tab once it's been uploaded. Check back soon!";
        if (str_contains($m, 'download'))
            return "To download your yearbook, go to the 'My Yearbooks' tab on your dashboard and click the Download button next to your batch year.";
        if (str_contains($m, 'profile') || str_contains($m, 'update'))
            return "You can update your profile anytime in the 'My Profile' tab. Fill in your details and click Save Changes!";
        if (str_contains($m, 'password'))
            return "To change your password, go to the 'Security' tab in your profile. Enter your current and new password, then save.";
        if (str_contains($m, 'announcement') || str_contains($m, 'news') || str_contains($m, 'event'))
            return "Check the 'Announcements' tab for the latest news and events from NAVS! 📢";
        if (str_contains($m, 'hello') || str_contains($m, 'hi') || str_contains($m, 'hey'))
            return "Hello {$name}! 👋 I'm NAVS AI Assistant. How can I help you today? You can ask me about your yearbook, profile, announcements, or anything about the alumni portal!";
        if (str_contains($m, 'thank'))
            return "You're welcome, {$name}! 😊 Feel free to ask if you need anything else.";
        if (str_contains($m, 'strand') || str_contains($m, 'course'))
            return "You graduated from the {$alumni->strand} strand in {$alumni->year_graduated}. If you need to update this info, go to My Profile → Education Details.";

        return "Hi {$name}! 🎓 I'm here to help with any questions about the NAVS Alumni Portal — yearbooks, your profile, announcements, and more. What would you like to know?";
    }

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

        return response()->json($messages);
    }

    public function alumnusUnread()
    {
        $alumni = Auth::user()->alumni;
        if (!$alumni) return response()->json(['count' => 0]);

        $conversation = Conversation::where('alumni_id', $alumni->id)->first();
        $count = $conversation ? $conversation->unreadCount('alumnus') : 0;

        return response()->json(['count' => $count]);
    }
    
    public function adminAiChat(Request $request)
    {
        $request->validate([
            'message' => 'required|string|max:2000',
            'history' => 'nullable|array',
        ]);

        $apiKey = config('services.openai.key');

        // Pull live stats for context
        $totalAlumni  = \App\Models\Alumni::count();
        $pendingCount = \App\Models\AlumniRequest::where('status', 'pending')->count();
        $totalYearbooks = \App\Models\Yearbook::count();
        $totalStrands = \App\Models\Strand::count();

        $systemPrompt = "You are NAVS AI Assistant, a smart admin assistant for the Northern Antique Vocational School (NAVS) Alumni Management System.

    Current system stats:
    - Total Alumni: {$totalAlumni}
    - Pending Requests: {$pendingCount}
    - Yearbook Files: {$totalYearbooks}
    - Active Strands: {$totalStrands}

    You help the admin with:
    1. Drafting announcements, notices, and newsletters
    2. Writing yearbook descriptions and batch summaries
    3. Composing messages to send to alumni
    4. Answering questions about the alumni system
    5. Generating content for school events and activities
    6. Providing statistics and insights about the alumni database

    Be professional, concise, and helpful. When drafting content, make it ready to copy-paste.
    Format responses clearly. Use bullet points and line breaks for readability.";

        // Fallback if no OpenAI key
        if (!$apiKey) {
            $reply = $this->adminFallbackReply($request->message, $totalAlumni, $pendingCount);
            return response()->json(['reply' => $reply]);
        }

        // Build message history
        $history = collect($request->history ?? [])->map(fn($h) => [
            'role'    => in_array($h['role'], ['user','assistant']) ? $h['role'] : 'user',
            'content' => substr($h['content'], 0, 1000), // trim for token safety
        ])->take(10)->toArray();

        try {
            $response = \Illuminate\Support\Facades\Http::withHeaders([
                'Authorization' => 'Bearer ' . $apiKey,
                'Content-Type'  => 'application/json',
            ])->timeout(20)->post('https://api.openai.com/v1/chat/completions', [
                'model'       => 'gpt-4o-mini',
                'max_tokens'  => 600,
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
            \Log::error('Admin AI error: ' . $e->getMessage());
        }

        return response()->json([
            'reply' => $this->adminFallbackReply($request->message, $totalAlumni, $pendingCount)
        ]);
    }

    private function adminFallbackReply(string $message, int $totalAlumni, int $pendingCount): string
    {
        $m = strtolower($message);

        if (str_contains($m, 'alumni') && (str_contains($m, 'how many') || str_contains($m, 'count') || str_contains($m, 'stat')))
            return "📊 Current Alumni Statistics:\n• Total Registered Alumni: {$totalAlumni}\n• Pending Approval Requests: {$pendingCount}\n\nYou can view detailed records in the Alumni Records section.";

        if (str_contains($m, 'pending'))
            return "⏳ There are currently {$pendingCount} pending alumni requests waiting for review.\n\nGo to Pending Requests in the sidebar to approve or reject them.";

        if (str_contains($m, 'announcement') || str_contains($m, 'draft') || str_contains($m, 'write') || str_contains($m, 'post'))
            return "📢 Here's a draft announcement template:\n\n**[Event/Activity Name]**\n\nDear NAVS Alumni,\n\nWe are pleased to announce [event details]. This will take place on [date] at [location/online].\n\nFor more information, please contact the admin or visit the alumni portal.\n\nBest regards,\nNAVS Alumni Office";

        if (str_contains($m, 'yearbook'))
            return "📚 Yearbook Content Template:\n\n**NAVS Yearbook [Year]**\nNorthern Antique Vocational School\n\nThis yearbook celebrates the achievements of our [strand] graduates from the batch of [year]. Each graduate has shown dedication, perseverance, and excellence throughout their academic journey.\n\nYou can upload yearbook PDFs in the Yearbook Files section.";

        if (str_contains($m, 'message') || str_contains($m, 'send') || str_contains($m, 'email'))
            return "✉️ Message Template:\n\nDear [Alumni Name],\n\nWe hope this message finds you well. We are reaching out to inform you about [topic].\n\n[Main content here]\n\nShould you have any questions, please don't hesitate to reach out through the alumni portal.\n\nWarm regards,\nNAVS Alumni Administration";

        if (str_contains($m, 'hello') || str_contains($m, 'hi') || str_contains($m, 'hey'))
            return "👋 Hello Admin! I'm your NAVS AI Assistant. I can help you:\n\n• 📊 Check alumni stats ({$totalAlumni} total, {$pendingCount} pending)\n• 📢 Draft announcements\n• 📚 Create yearbook content\n• ✉️ Compose messages to alumni\n\nWhat would you like to do?";

        return "I'm here to help! I can assist with drafting announcements, yearbook content, alumni messages, or checking system stats. Currently you have {$totalAlumni} alumni registered. What would you like to work on?";
    }
}