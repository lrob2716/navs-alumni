<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

/**
 * A record of a sensitive action: publishing, deleting, approving, resetting
 * a password, changing settings. Written with AuditLog::record().
 */
class AuditLog extends Model
{
    public $timestamps = false;

    protected $fillable = ['user_id', 'user_name', 'action', 'entity_type', 'entity_id', 'description', 'details', 'ip', 'created_at'];

    protected $casts = ['details' => 'array', 'created_at' => 'datetime'];

    /** Groups shown as filters on the Activity Log page. */
    public const GROUPS = [
        'yearbook'     => ['label' => 'Yearbooks',     'icon' => 'fa-book'],
        'event'        => ['label' => 'Events',        'icon' => 'fa-calendar-days'],
        'announcement' => ['label' => 'Announcements', 'icon' => 'fa-bullhorn'],
        'auth'         => ['label' => 'Sign-ins',      'icon' => 'fa-right-to-bracket'],
        'account'      => ['label' => 'Accounts',      'icon' => 'fa-user-check'],
        'alumni'       => ['label' => 'Alumni records', 'icon' => 'fa-users'],
        'request'      => ['label' => 'Yearbook requests', 'icon' => 'fa-inbox'],
        'strand'       => ['label' => 'Strands',       'icon' => 'fa-graduation-cap'],
        'settings'     => ['label' => 'Settings',      'icon' => 'fa-gear'],
        'system'       => ['label' => 'System & backups', 'icon' => 'fa-server'],
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Record an action. Never breaks the action itself if logging fails.
     *
     * @param string      $action      group.verb, e.g. "yearbook.unpublished"
     * @param string      $description one plain sentence, e.g. "Unpublished Yearbook 2024"
     * @param Model|null  $entity      the record it concerns
     */
    public static function record(string $action, string $description, ?Model $entity = null, array $details = []): void
    {
        try {
            $user = Auth::user();
            static::create([
                'user_id'     => $user?->id,
                'user_name'   => $user?->name,
                'action'      => $action,
                'entity_type' => $entity ? class_basename($entity) : null,
                'entity_id'   => $entity?->getKey(),
                'description' => mb_substr($description, 0, 500),
                'details'     => $details ?: null,
                'ip'          => request()?->ip(),
                'created_at'  => now(),
            ]);
        } catch (\Throwable $e) {
            Log::warning('Audit log write failed: ' . $e->getMessage());
        }
    }

    public function getGroupAttribute(): string
    {
        return explode('.', $this->action)[0];
    }

    /** Colour of the action badge. */
    public function getToneAttribute(): string
    {
        return match (true) {
            str_contains($this->action, 'delete'), str_contains($this->action, 'reject'), str_contains($this->action, 'unpublish'),
            str_contains($this->action, 'failed'), str_contains($this->action, 'lockout') => 'danger',
            str_contains($this->action, 'publish'), str_contains($this->action, 'approve')  => 'success',
            str_contains($this->action, 'password')                                          => 'warn',
            default                                                                          => 'info',
        };
    }
}
