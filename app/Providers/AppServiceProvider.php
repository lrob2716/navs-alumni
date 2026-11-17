<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\URL;
use App\Models\YearbookRequest;
use App\Models\Message;
use App\Models\Strand;
use App\Models\User;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        if (config('app.env') === 'production') {
            URL::forceScheme('https');
            // Links in messages and PDFs always use APP_URL, never the request's Host header.
            URL::forceRootUrl(config('app.url'));
        }

        // Every signed-in action (page or background request): 300 per minute per person.
        \Illuminate\Support\Facades\RateLimiter::for('actions', fn(\Illuminate\Http\Request $request) =>
            \Illuminate\Cache\RateLimiting\Limit::perMinute(300)->by($request->user()?->id ?: $request->ip()));
        // Uploads (photos, attachments, spreadsheets): 120 per minute per person.
        \Illuminate\Support\Facades\RateLimiter::for('uploads', fn(\Illuminate\Http\Request $request) =>
            \Illuminate\Cache\RateLimiting\Limit::perMinute(120)->by($request->user()?->id ?: $request->ip()));
        // Public pages and search: 60 per minute per address.
        \Illuminate\Support\Facades\RateLimiter::for('public', fn(\Illuminate\Http\Request $request) =>
            \Illuminate\Cache\RateLimiting\Limit::perMinute(60)->by($request->ip()));

        // Authorization rules as Gates (used by controllers and Blade @can).
        \Illuminate\Support\Facades\Gate::define('publish', fn(\App\Models\User $user) => $user->canPublish());
        \Illuminate\Support\Facades\Gate::define('administer', fn(\App\Models\User $user) => $user->isAdmin() && $user->isActive());
        \Illuminate\Support\Facades\Gate::define('open-yearbook', fn(\App\Models\User $user, \App\Models\Yearbook $yearbook) =>
            $user->isStaff() || $yearbook->isVisibleTo($user->alumni));
        \Illuminate\Support\Facades\Gate::define('open-attachment', function (\App\Models\User $user, \App\Models\Message $message) {
            $own = $user->alumni && $message->conversation && $message->conversation->alumni_id === $user->alumni->id;
            return $message->attachment_path && ($user->isAdmin() || $own);
        });

        // One password rule everywhere: 12–128 characters, any characters allowed
        // (OWASP ASVS 2.1.1–2.1.9), plus the breached-password check in production.
        \Illuminate\Validation\Rules\Password::defaults(function () {
            $rule = \Illuminate\Validation\Rules\Password::min(12)->max(128);
            return config('app.check_breached_passwords') ? $rule->uncompromised() : $rule;
        });

        // AI chat: each person may send 20 messages a minute (protects the
        // Gemini quota and stops a stuck script from flooding the chat).
        \Illuminate\Support\Facades\RateLimiter::for('ai', fn(\Illuminate\Http\Request $request) =>
            \Illuminate\Cache\RateLimiting\Limit::perMinute(20)->by($request->user()?->id ?: $request->ip())
                ->response(fn() => response()->json(['error' => 'You are sending messages too quickly. Please wait a minute.', 'reply' => 'You are sending messages too quickly. Please wait a minute and try again.'], 429)));

        // Development: log database queries slower than LOG_SLOW_QUERIES_MS.
        if ($ms = (int) config('app.slow_query_ms', 0)) {
            \Illuminate\Support\Facades\DB::listen(function ($q) use ($ms) {
                if ($q->time >= $ms) {
                    \Illuminate\Support\Facades\Log::channel('daily')->warning("Slow query ({$q->time} ms): {$q->sql}");
                }
            });
        }

        // Strands are managed on the Strands page; every strand picker reads them from here.
        View::composer(['register', 'admin.alumni', 'admin.settings'], function ($view) {
            try {
                $view->with('strandCodes', Strand::orderBy('code')->pluck('code')->all());
            } catch (\Exception $e) {
                $view->with('strandCodes', []);
            }
        });

        View::composer('admin.*', function ($view) {
            try {
                // Waiting yearbook requests + new accounts waiting for approval.
                $view->with('pendingCount',
                    YearbookRequest::where('status', 'pending')->count()
                    + User::where('role', 'alumnus')->where('status', 'pending')->count()
                );
                $view->with('chatUnread',
                    Message::where('sender_role', 'alumnus')->where('is_read', false)->count()
                );
                // Security alert for administrators: many failed sign-ins or a lockout in the last hour.
                $since = now()->subHour();
                $failed = \App\Models\AuditLog::where('action', 'auth.login_failed')->where('created_at', '>=', $since)->count();
                $locks  = \App\Models\AuditLog::whereIn('action', ['auth.lockout', 'auth.two_factor_failed'])->where('created_at', '>=', $since)->count();
                $view->with('securityAlert', ($failed >= 10 || $locks > 0) ? ['failed' => $failed, 'locks' => $locks] : null);
            } catch (\Exception $e) {
                $view->with('pendingCount', 0);
                $view->with('chatUnread', 0);
            }
        });
    }
}