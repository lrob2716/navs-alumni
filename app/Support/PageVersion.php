<?php

namespace App\Support;

use App\Models\Alumni;
use App\Models\Announcement;
use App\Models\User;
use App\Models\Yearbook;
use App\Models\YearbookEvent;
use App\Models\YearbookEventPhoto;
use App\Models\YearbookRequest;

/**
 * A short fingerprint of the data a page shows, so an open page can tell that
 * something changed since it was loaded and offer "Refresh" (public/js/live-refresh.js).
 *
 * Each part is "how many rows, newest change, newest id" of a table the page
 * reads: adding, editing, approving or deleting a row changes it. Only counts
 * and dates are compared; nothing personal leaves the server.
 */
class PageVersion
{
    /** Scopes a staff page may ask for, and whether only administrators may. */
    private const STAFF = [
        'dashboard'     => false,
        'announcements' => false,
        'events'        => false,
        'pending'       => true,
        'alumni'        => true,
    ];

    private const ALUMNUS = ['alumnus-dashboard', 'alumnus-yearbooks', 'alumnus-announcements'];

    public static function allowed(string $scope, User $user): bool
    {
        if ($user->role === 'alumnus') {
            return in_array($scope, self::ALUMNUS, true);
        }
        if (!array_key_exists($scope, self::STAFF) || !$user->isStaff()) {
            return false;
        }
        return !self::STAFF[$scope] || $user->isAdmin();
    }

    public static function compute(string $scope, User $user): string
    {
        if (!self::allowed($scope, $user)) {
            return '';
        }

        $parts = match ($scope) {
            'dashboard' => [
                self::stamp(Alumni::query()),
                self::stamp(YearbookRequest::query()),
                self::stamp(User::where('role', 'alumnus')),
                self::stamp(Yearbook::query()),
                self::stamp(YearbookEvent::query()),
                self::stamp(Announcement::query()),
            ],
            'pending' => [
                self::stamp(YearbookRequest::query()),
                self::stamp(User::where('role', 'alumnus')->whereIn('status', ['pending', 'rejected'])),
                self::stamp(Yearbook::query()),   // decides "Yearbook ready" on each row
            ],
            'alumni' => [
                self::stamp(Alumni::query()),
                self::stamp(User::where('role', 'alumnus')),   // portal account status column
            ],
            'announcements' => [self::stamp(Announcement::query())],
            'events' => [
                self::stamp(YearbookEvent::query()),
                self::stamp(YearbookEventPhoto::query()),
            ],
            default => self::alumnusParts($scope, $user),
        };

        return substr(sha1(implode('#', $parts)), 0, 16);
    }

    private static function alumnusParts(string $scope, User $user): array
    {
        $alumni = $user->alumni;
        if (!$alumni) {
            return ['no-record'];
        }
        $year = $alumni->year_graduated;

        $announcements = self::stamp(Announcement::where('status', 'published'));
        $yearbooks     = self::stamp(Yearbook::visibleTo($alumni));
        $events        = self::stamp(YearbookEvent::where('batch_year', $year)->published());
        $photos        = self::stamp(YearbookEventPhoto::whereHas('event', fn($q) => $q->where('batch_year', $year)->published()));

        return match ($scope) {
            'alumnus-announcements' => [$announcements],
            'alumnus-dashboard'     => [$yearbooks, $events, $photos, $announcements,
                                        (string) Alumni::where('year_graduated', $year)->count()],
            'alumnus-yearbooks'     => [$yearbooks, $events, $photos,
                                        self::stamp(YearbookRequest::where('alumni_id', $alumni->id)),
                                        self::stamp(Alumni::where('year_graduated', $year))],   // the batch list on that page
            default                 => [],
        };
    }

    /** "rows|newest change|newest id" of a query. */
    private static function stamp($query): string
    {
        $table = $query->getModel()->getTable();
        $row   = $query->toBase()->selectRaw("COUNT(*) AS c, MAX({$table}.updated_at) AS u, MAX({$table}.id) AS i")->first();

        return ($row->c ?? 0) . '|' . ($row->u ?? '') . '|' . ($row->i ?? '');
    }
}
