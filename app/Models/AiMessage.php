<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AiMessage extends Model
{
    protected $fillable = ['conversation_id', 'role', 'text', 'intent', 'knowledge_id', 'confidence', 'was_answered'];

    protected $casts = ['was_answered' => 'boolean', 'confidence' => 'float'];
}
