<?php

namespace App\Http\Controllers;

use App\Support\PageVersion;
use Illuminate\Http\Request;

/** The current fingerprint of a page's data (see App\Support\PageVersion). */
class PageVersionController extends Controller
{
    public function show(Request $request, string $scope)
    {
        abort_unless(PageVersion::allowed($scope, $request->user()), 404);

        return response()
            ->json(['version' => PageVersion::compute($scope, $request->user())])
            ->header('Cache-Control', 'no-store');
    }
}
