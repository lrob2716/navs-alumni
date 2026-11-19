<?php

namespace App\Support;

use App\Models\AuditLog;
use App\Models\Message;
use App\Models\User;
use App\Models\YearbookRequest;

/**
 * The numbers behind the admin badges and bell: shown on every admin page and
 * refreshed in the background (GET /admin/live-counts, dashboard.js).
 */
class AdminCounts
{
    public static function compute(): array
    {
        $since  = now()->subHour();
        $failed = AuditLog::where('action', 'auth.login_failed')->where('created_at', '>=', $since)->count();
        $locks  = AuditLog::whereIn('action', ['auth.lockout', 'auth.two_factor_failed'])->where('created_at', '>=', $since)->count();

        return [
            // Waiting yearbook requests + new accounts waiting for approval.
            'pending'  => YearbookRequest::where('status', 'pending')->count()
                        + User::where('role', 'alumnus')->where('status', 'pending')->count(),
            'chat'     => Message::where('sender_role', 'alumnus')->where('is_read', false)->count(),
            // Many failed sign-ins or a lockout in the last hour.
            'security' => ($failed >= 10 || $locks > 0) ? ['failed' => $failed, 'locks' => $locks] : null,
            // Failed off-site backups or unexpected file changes in the last day.
            'system'   => AuditLog::whereIn('action', ['system.backup_offsite_failed', 'system.files_changed'])
                ->where('created_at', '>=', now()->subDay())->latest()->value('description'),
        ];
    }
}
