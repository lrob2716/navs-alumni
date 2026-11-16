<?php

namespace App\Console\Commands;

use App\Models\AuditLog;
use App\Models\Conversation;
use App\Models\Message;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

/**
 * Data retention (Privacy Notice §6): support-chat messages and security log
 * entries older than DATA_RETENTION_YEARS (default 5) are deleted, with their
 * attachments. Yearbooks and the event archive are kept permanently.
 */
class PrunePersonalData extends Command
{
    protected $signature = 'privacy:prune {--dry-run : Only count what would be deleted}';

    protected $description = 'Delete chat messages and log entries older than the retention period';

    public function handle(): int
    {
        $years  = max(1, (int) config('app.retention_years', 5));
        $cutoff = now()->subYears($years);

        $messages = Message::where('created_at', '<', $cutoff);
        $logs     = AuditLog::where('created_at', '<', $cutoff);
        $counts   = ['messages' => (clone $messages)->count(), 'log entries' => (clone $logs)->count()];

        if ($this->option('dry-run')) {
            $this->info("Older than {$years} years: {$counts['messages']} messages, {$counts['log entries']} log entries (nothing deleted).");
            return self::SUCCESS;
        }

        foreach ((clone $messages)->whereNotNull('attachment_path')->pluck('attachment_path') as $path) {
            Storage::disk('local')->delete($path);
            Storage::disk('public')->delete($path);
        }
        $messages->delete();
        $logs->delete();
        Conversation::doesntHave('messages')->where('updated_at', '<', $cutoff)->delete();

        $this->info("Deleted {$counts['messages']} messages and {$counts['log entries']} log entries older than {$years} years.");
        Log::channel('daily')->info('Retention prune', $counts);
        if (array_sum($counts) > 0) {
            AuditLog::record('settings.retention', "Retention clean-up removed {$counts['messages']} old messages and {$counts['log entries']} old log entries");
        }
        return self::SUCCESS;
    }
}
