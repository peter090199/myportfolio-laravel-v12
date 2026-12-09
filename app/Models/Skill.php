<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Skill extends Model
{
    protected $fillable = ['name', 'category', 'level', 'icon', 'sort_order', 'is_published'];

    protected $casts = ['level' => 'integer', 'sort_order' => 'integer', 'is_published' => 'boolean'];
}
