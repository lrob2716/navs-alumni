<?php

namespace App\Http\Controllers;

abstract class Controller
{
    /**
     * Publishing, unpublishing and deleting official content needs permission:
     * administrators always, editors only when an admin allowed it (Staff page).
     */
    protected function requirePublishPermission(): void
    {
        abort_unless(\Illuminate\Support\Facades\Gate::allows('publish'), 403,
            'Publishing needs permission. Your work is saved as a draft; ask an administrator to publish it or to turn on "Can publish" for you.');
    }

    //
}
