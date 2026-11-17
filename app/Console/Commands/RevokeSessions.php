<?php

namespace App\Console\Commands;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Incident response: sign everyone (or one person) out immediately.
 *
 *   php artisan sessions:revoke --all
 *   php artisan sessions:revoke --user=someone@example.com
 *
 * Deletes their sessions (database driver) and replaces every "remember me"
 * token, so old cookies stop working too.
 */
class RevokeSessions extends Command
{
    protected $signature = 'sessions:revoke {--all : Everyone} {--user= : One account, by email}';

    protected $description = 'Sign out every session (or one user\'s sessions) right away';

    public function handle(): int
    {
        $table = config('session.table', 'sessions');

        if ($email = $this->option('user')) {
            $user = User::where('email', strtolower($email))->first();
            if (!$user) {
                $this->error("No account with email {$email}.");
                return self::FAILURE;
            }
            $user->signOutOtherSessions();
            AuditLog::record('account.sessions_revoked', "All sessions of {$user->name} were ended from the command line", $user);
            $this->info("{$user->email} is signed out everywhere.");
            return self::SUCCESS;
        }

        if (!$this->option('all')) {
            $this->error('Use --all or --user=email.');
            return self::FAILURE;
        }

        $count = DB::table($table)->count();
        DB::table($table)->delete();
        User::query()->each(fn($u) => $u->forceFill(['remember_token' => Str::random(60)])->saveQuietly());
        AuditLog::record('account.sessions_revoked', "All sessions ({$count}) were ended from the command line");
        $this->info("Ended {$count} session(s). Everyone must sign in again.");
        return self::SUCCESS;
    }
}
