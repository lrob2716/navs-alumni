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
        }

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
            } catch (\Exception $e) {
                $view->with('pendingCount', 0);
                $view->with('chatUnread', 0);
            }
        });
    }
}