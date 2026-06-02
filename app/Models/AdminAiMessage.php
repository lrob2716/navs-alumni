<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AdminAiMessage extends Model
{
    protected $table    = 'admin_ai_messages';
    protected $fillable = ['user_id', 'role', 'content'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}