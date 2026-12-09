<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiKnowledge extends Model
{
    protected $table = 'ai_knowledge';

    protected $fillable = [
        'intent_id', 'question', 'answer', 'keywords', 'is_faq', 'is_suggested',
        'link_label', 'link_route', 'priority', 'is_active',
    ];

    protected $casts = [
        'keywords' => 'array',
        'is_faq' => 'boolean',
        'is_suggested' => 'boolean',
        'is_active' => 'boolean',
        'priority' => 'integer',
        'hits' => 'integer',
        'intent_id' => 'integer',
    ];

    public function intent(): BelongsTo
    {
        return $this->belongsTo(AiIntent::class, 'intent_id');
    }
}
