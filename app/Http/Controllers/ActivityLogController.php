<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use Illuminate\Http\Request;

/**
 * Activity Log: who published, deleted, approved or changed what, and when.
 * Read-only; entries are written by AuditLog::record() in each action.
 */
class ActivityLogController extends Controller
{
    public function index(Request $request)
    {
        $group = $request->query('group');
        $group = array_key_exists((string) $group, AuditLog::GROUPS) ? $group : null;
        $q     = mb_substr(trim((string) $request->query('q', '')), 0, 80);
        $from  = $request->date('from');
        $to    = $request->date('to');

        $logs = AuditLog::query()
            ->when($group, fn($w) => $w->where('action', 'like', $group . '.%'))
            ->when($q !== '', fn($w) => $w->where(fn($x) => $x
                ->where('description', 'like', "%{$q}%")
                ->orWhere('user_name', 'like', "%{$q}%")))
            ->when($from, fn($w) => $w->where('created_at', '>=', $from->startOfDay()))
            ->when($to, fn($w) => $w->where('created_at', '<=', $to->endOfDay()))
            ->orderByDesc('id')
            ->paginate(30)
            ->withQueryString();

        $counts = collect(AuditLog::GROUPS)->map(fn($g, $key) => AuditLog::where('action', 'like', $key . '.%')->count());

        return view('admin.activity', [
            'logs'   => $logs,
            'groups' => AuditLog::GROUPS,
            'counts' => $counts,
            'group'  => $group,
            'q'      => $q,
            'from'   => $from?->format('Y-m-d'),
            'to'     => $to?->format('Y-m-d'),
        ]);
    }
}
