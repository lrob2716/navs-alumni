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