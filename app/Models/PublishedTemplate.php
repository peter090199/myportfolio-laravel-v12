<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PublishedTemplate extends Model
{
    protected $table = 'published_template';

    protected $fillable = ['website_template_id', 'config', 'is_current', 'note', 'published_by', 'published_at'];

    protected $casts = ['config' => 'array', 'is_current' => 'boolean', 'published_at' => 'datetime'];

    public function template(): BelongsTo
    {
        return $this->belongsTo(WebsiteTemplate::class, 'website_template_id');
    }

    public function publisher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'published_by');
    }
}
