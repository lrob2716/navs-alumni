<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Message extends Model
{
    protected $fillable = [
        'conversation_id',
        'sender_id',
        'sender_role',
        'sender_type',
        'body',
        'attachment_path',
        'attachment_name',
        'is_read',
    ];

    protected $casts = [
        'is_read' => 'boolean',
    ];

    public function conversation()
    {
        return $this->belongsTo(Conversation::class);
    }

    /** Who wrote it on the school's side: 'ai', 'system' or null (a real admin). */
    public function isAutomatic(): bool
    {
        return in_array($this->sender_type, ['ai', 'system'], true);
    }

    public function sender()
    {
        return $this->belongsTo(User::class, 'sender_id');
    }
}