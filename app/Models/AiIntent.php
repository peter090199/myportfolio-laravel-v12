<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AiIntent extends Model
{
    protected $fillable = ['name', 'label', 'keywords', 'default_response', 'link_label', 'link_route', 'is_active'];

    protected $casts = ['keywords' => 'array', 'is_active' => 'boolean'];

    public function knowledge(): HasMany
    {
        return $this->hasMany(AiKnowledge::class, 'intent_id');
    }
}
