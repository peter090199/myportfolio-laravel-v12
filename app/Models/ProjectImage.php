<?php

namespace App\Models;

use App\Models\Concerns\HasMediaUrls;
use Illuminate\Database\Eloquent\Model;

class ProjectImage extends Model
{
    use HasMediaUrls;

    protected $fillable = ['project_id', 'path', 'caption', 'sort_order'];

    protected $casts = ['sort_order' => 'integer'];

    protected array $mediaFields = ['path'];
}
