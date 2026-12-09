<?php

namespace App\Models;

use App\Models\Concerns\HasMediaUrls;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Client extends Model
{
    use HasMediaUrls;

    protected $fillable = [
        'name', 'slug', 'logo_path', 'cover_path', 'description', 'industry', 'location',
        'website_url', 'domain', 'testimonial', 'testimonial_author', 'testimonial_approved',
        'sort_order', 'is_published',
    ];

    protected $casts = [
        'testimonial_approved' => 'boolean',
        'is_published' => 'boolean',
        'sort_order' => 'integer',
    ];

    protected array $mediaFields = ['logo_path', 'cover_path'];

    public function projects(): HasMany
    {
        return $this->hasMany(Project::class);
    }
}
