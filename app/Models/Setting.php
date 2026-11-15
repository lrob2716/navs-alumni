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