<?php

namespace App\Models;

use App\Support\MediaUrl;
use Illuminate\Database\Eloquent\Model;

class Media extends Model
{
    protected $table = 'media';

    protected $fillable = [
        'filename', 'original_name', 'path', 'thumbnail_path', 'mime_type', 'size',
        'width', 'height', 'category', 'alt_text', 'uploaded_by',
    ];

    protected $casts = ['size' => 'integer', 'width' => 'integer', 'height' => 'integer'];

    protected $appends = ['url', 'thumbnail_url'];

    public function getUrlAttribute(): ?string
    {
        return MediaUrl::make($this->path);
    }

    public function getThumbnailUrlAttribute(): ?string
    {
        return MediaUrl::make($this->thumbnail_path ?: $this->path);
    }
}
