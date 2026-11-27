<?php

namespace App\Services;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use App\Models\Alumni;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;
use App\Models\Yearbook;
use App\Models\YearbookRequest;

/**
 * Sends system messages to alumni through the support chat.
 */
class YearbookNotifier
{
    /**
     * The user a system message is sent as: the admin performing the action,
     * otherwise the first admin account.
     */
    public static function senderId(): int
    {
        if (self::$senderOverride) {
            return self::$senderOverride;
        }
        $user = Auth::user();
        if ($user && $user->isStaff()) {
            return $user->id;
        }

        return User::where('role', 'admin')->orderBy('id')->value('id')
            ?? ($user->id ?? 1);
    }

    /**
     * Post a message into an alumnus's conversation, creating or reopening it as needed.
     */
    public static function message(int $alumniId, string $body, bool $read = false, ?string $type = 'system'): Message
    {
        $conversation = Conversation::firstOrCreate(
            ['alumni_id' => $alumniId],
            ['status' => 'open', 'last_message_at' => now()]
        );

        $message = Message::create([
            'conversation_id' => $conversation->id,
            'sender_id'       => self::senderId(),
            'sender_role'     => 'admin',
            'sender_type'     => $type,
            'body'            => $body,
            'is_read'         => $read,
        ]);

        $conversation->update(['status' => 'open', 'last_message_at' => now()]);

        return $message;
    }

    /**
     * Tell a batch its yearbook is available. Pending requests for the batch are
     * approved; everyone else in the batch gets a plain announcement, because the
     * yearbook is one batch-wide document that all of them can already download.
     * A strand edition only concerns the alumni of that strand.
     *
     * When an existing yearbook is merely republished, only alumni with a pending
     * request are contacted so the batch isn't messaged again for every revision.
     *
     * $approvedSince: the yearbook was hidden from that moment. Requests approved
     * since then were told "you'll get a message when it's published", so they
     * get that message now.
     *
     * @return array{requesters:int, others:int}
     */
    public static function announce(int $batchYear, Yearbook $yearbook, bool $isUpdate = false, ?\DateTimeInterface $approvedSince = null): array
    {
        $downloadUrl  = route('alumnus.yearbook.download', $yearbook->id);
        $requesterIds = [];
        $requesters   = 0;

        if (Schema::hasTable('yearbook_requests')) {
            // Read before the pending ones below are approved, so nobody is counted twice.
            $waiting = self::approvedWhileHidden($batchYear, $yearbook, $approvedSince)->get();
            $pending = self::pendingFor($batchYear, $yearbook)->get();

            foreach ($waiting as $request) {
                self::message(
                    $request->alumni_id,
                    "Good news! The Yearbook for Batch {$batchYear} you asked for is now available. "
                    . "You can download it from the My Yearbooks tab, or here: {$downloadUrl}"
                );
                $requesters++;
            }

            foreach ($pending as $request) {
                $request->update(['status' => 'approved']);
                self::message(
                    $request->alumni_id,
                    "Good news! Your requested Yearbook for Batch {$batchYear} has just been published. "
                    . "You can download it now from the My Yearbooks tab, or here: {$downloadUrl}"
                );
                $requesters++;
            }

            $requesterIds = $pending->pluck('alumni_id')->merge($waiting->pluck('alumni_id'))->all();
        }

        $others = 0;
        if (!$isUpdate) {
            $rest = Alumni::where('year_graduated', $batchYear)
                ->when($yearbook->strand, fn($q, $strand) => $q->where('strand', $strand))
                ->whereNotIn('id', $requesterIds)->pluck('id');
            foreach ($rest as $alumniId) {
                self::message(
                    $alumniId,
                    "Your Batch {$batchYear} yearbook" . ($yearbook->strand ? " ({$yearbook->strand})" : '') . " is now ready! You can view or download it from the My Yearbooks tab, or here: {$downloadUrl}"
                );
                $others++;
            }
        }

        return ['requesters' => $requesters, 'others' => $others];
    }

    /**
     * Same as announce(), but the messages are written after the response has
     * been sent, so publishing returns quickly even for a large batch (a
     * background job that needs no queue worker). Returns how many alumni
     * will be messaged, for the confirmation text.
     */
    public static function announceAfterResponse(int $batchYear, Yearbook $yearbook, bool $isUpdate = false, ?\DateTimeInterface $approvedSince = null): array
    {
        $requesterIds = Schema::hasTable('yearbook_requests')
            ? self::pendingFor($batchYear, $yearbook)->pluck('alumni_id')
                ->merge(self::approvedWhileHidden($batchYear, $yearbook, $approvedSince)->pluck('alumni_id'))->all()
            : [];
        $others = $isUpdate ? 0 : Alumni::where('year_graduated', $batchYear)
            ->when($yearbook->strand, fn($q, $strand) => $q->where('strand', $strand))
            ->whereNotIn('id', $requesterIds)->count();

        $yearbookId = $yearbook->id;
        $senderId   = self::senderId();
        dispatch(function () use ($batchYear, $yearbookId, $isUpdate, $senderId, $approvedSince) {
            $yb = Yearbook::find($yearbookId);
            if ($yb) {
                self::$senderOverride = $senderId;
                self::announce($batchYear, $yb, $isUpdate, $approvedSince);
                self::$senderOverride = null;
            }
        })->afterResponse();

        return ['requesters' => count($requesterIds), 'others' => $others];
    }

    /** Pending requests this yearbook answers (a strand edition only answers its strand). */
    private static function pendingFor(int $batchYear, Yearbook $yearbook)
    {
        return YearbookRequest::where('batch_year', $batchYear)->where('status', 'pending')
            ->when($yearbook->strand, fn($q, $strand) => $q->whereHas('alumni', fn($a) => $a->where('strand', $strand)));
    }

    /** Requests approved while this yearbook was hidden (none when it was not hidden). */
    private static function approvedWhileHidden(int $batchYear, Yearbook $yearbook, ?\DateTimeInterface $since)
    {
        return YearbookRequest::where('batch_year', $batchYear)->where('status', 'approved')
            ->when($since === null, fn($q) => $q->whereRaw('1 = 0'))
            ->when($since, fn($q) => $q->where('updated_at', '>=', $since))
            ->when($yearbook->strand, fn($q, $strand) => $q->whereHas('alumni', fn($a) => $a->where('strand', $strand)));
    }

    /** Sender for messages written after the response (no request user then). */
    private static ?int $senderOverride = null;

    public static function summary(array $counts): string
    {
        $total = $counts['requesters'] + $counts['others'];
        if ($total === 0) {
            return '';
        }

        return " {$total} " . ($total === 1 ? 'alumnus gets' : 'alumni get') . ' a message about it in the portal.';
    }
}
