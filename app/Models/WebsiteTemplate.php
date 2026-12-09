<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

class WebsiteTemplate extends Model
{
    protected $fillable = ['key', 'name', 'description', 'defaults', 'is_available'];

    protected $casts = ['defaults' => 'array', 'is_available' => 'boolean'];

    public function draft(): HasOne
    {
        return $this->hasOne(TemplateSetting::class);
    }
}
