<?php

namespace App\Models;

use App\Models\Concerns\HasMediaUrls;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Project extends Model
{
    use HasMediaUrls;

    public const STATUSES = ['completed', 'in_progress', 'coming_soon', 'maintenance'];

    protected $fillable = [
        'client_id', 'name', 'slug', 'logo_path', 'cover_path', 'short_description', 'description',
        'category', 'technologies', 'features', 'role', 'project_url', 'github_url', 'domain',
        'started_at', 'completed_at', 'status', 'is_featured', 'sort_order', 'is_published',
    ];

    protected $casts = [
        'technologies' => 'array',
        'features' => 'array',
        'is_featured' => 'boolean',
        'is_published' => 'boolean',
        'sort_order' => 'integer',
        'client_id' => 'integer',
        'started_at' => 'date:Y-m-d',
        'completed_at' => 'date:Y-m-d',
    ];

    protected array $mediaFields = ['logo_path', 'cover_path'];

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProjectImage::class)->orderBy('sort_order')->orderBy('id');
    }
}
