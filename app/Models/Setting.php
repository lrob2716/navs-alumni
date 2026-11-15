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

    public static function allAsArray(): array
    {
        return static::all()->pluck('value', 'key')->toArray();
    }
}