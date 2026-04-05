<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Auth;
use App\Models\AlumniRequest;
use App\Models\Conversation;
use App\Models\Message;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        if (config('app.env') === 'production') {
            URL::forceScheme('https');
        }

        // Share live counts to ALL admin blade views
        View::composer('admin.*', function ($view) {
            $view->with('pendingCount', AlumniRequest::where('status', 'pending')->count());
            $view->with('chatUnread',   Message::where('sender_role', 'alumnus')->where('is_read', false)->count());
        });
    }
}