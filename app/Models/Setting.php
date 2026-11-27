<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $fillable = ['key', 'value'];
    public static function get(string $key, mixed $default = null): mixed
    {
        $setting = static::where('key', $key)->first();
        return $setting ? $setting->value : $default;
    }
    public static function set(string $key, mixed $value): void
    {
        static::updateOrCreate(['key' => $key], ['value' => $value]);
    }
    /** Whether the floating AI Assistant is shown for an admin (shown unless they turned it off). */
    public static function aiAssistantVisible(?int $userId): bool
    {
        return $userId === null || static::get("ai_assistant_visible.{$userId}", '1') !== '0';
    }

    public static function setAiAssistantVisible(int $userId, bool $visible): void
    {
        static::set("ai_assistant_visible.{$userId}", $visible ? '1' : '0');
    }

    /**
     * AI auto-replies in the alumni chat (messages go to Google Gemini, outside
     * the Philippines). The school can switch this off; replies then come from
     * the built-in answers and staff.
     */
    public static function alumniAiEnabled(): bool
    {
        try {
            return static::get('alumni_ai_enabled', '1') !== '0';
        } catch (\Throwable $e) {
            return true;
        }
    }

    /**
     * The scheduled maintenance notice, shown from 7 days before it starts until
     * it ends. Null when nothing is scheduled.
     *
     * @return array{message:string, starts:\Carbon\Carbon, ends:\Carbon\Carbon, now:bool}|null
     */
    public static function maintenanceNotice(): ?array
    {
        try {
            $all = static::whereIn('key', ['maintenance_starts_at', 'maintenance_ends_at', 'maintenance_message'])->pluck('value', 'key');
            if (empty($all['maintenance_starts_at']) || empty($all['maintenance_ends_at'])) return null;
            $starts = \Carbon\Carbon::parse($all['maintenance_starts_at']);
            $ends   = \Carbon\Carbon::parse($all['maintenance_ends_at']);
            if (now()->greaterThan($ends) || now()->lessThan($starts->copy()->subDays(7))) return null;
            return [
                'message' => trim((string) ($all['maintenance_message'] ?? '')),
                'starts'  => $starts,
                'ends'    => $ends,
                'now'     => now()->between($starts, $ends),
            ];
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * The batch years staff can open in the Yearbook Editor, newest first.
     * Administrators add and remove them in Settings → Batch years. Until the
     * list is saved the first time it holds the years already in use (alumni
     * records and yearbooks), so no batch disappears from the editor.
     *
     * @return int[]
     */
    public static function batchYears(): array
    {
        $saved = static::get('batch_years');
        $years = $saved !== null
            ? json_decode($saved, true) ?: []
            : array_merge(
                Alumni::whereNotNull('year_graduated')->distinct()->pluck('year_graduated')->all(),
                Yearbook::distinct()->pluck('batch_year')->all(),
            );

        $years = array_values(array_unique(array_map('intval', $years)));
        rsort($years);

        return $years;
    }

    /** @param int[] $years */
    public static function setBatchYears(array $years): void
    {
        $years = array_values(array_unique(array_map('intval', $years)));
        rsort($years);
        static::set('batch_years', json_encode($years));
    }

    /** The school's contact details for alumni (Settings → School Contact). */
    public static function contact(): array
    {
        try {
            $all = static::whereIn('key', ['admin_email', 'contact_number', 'school_address'])->pluck('value', 'key');
        } catch (\Throwable $e) {
            $all = collect();
        }

        return [
            'email'   => trim((string) ($all['admin_email'] ?? '')),
            'phone'   => trim((string) ($all['contact_number'] ?? '')),
            'address' => trim((string) ($all['school_address'] ?? '')),
        ];
    }

        public static function allAsArray(): array
    {
        return static::all()->pluck('value', 'key')->toArray();
    }
}