<?php

namespace App\Models;

use App\Models\Concerns\HasMediaUrls;
use Illuminate\Database\Eloquent\Model;

class Service extends Model
{
    use HasMediaUrls;

    protected $fillable = [
        'title', 'slug', 'icon', 'image_path', 'short_description', 'description', 'sort_order', 'is_published',
    ];

    protected $casts = ['sort_order' => 'integer', 'is_published' => 'boolean'];

    protected array $mediaFields = ['image_path'];
}
