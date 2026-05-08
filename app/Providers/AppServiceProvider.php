<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\URL;
use App\Models\YearbookRequest;
use App\Models\Message;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        if (config('app.env') === 'production') {
            URL::forceScheme('https');
        }

        View::composer('admin.*', function ($view) {
            try {
                // pendingCount now = pending yearbook requests
                $view->with('pendingCount',
                    YearbookRequest::where('status', 'pending')->count()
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