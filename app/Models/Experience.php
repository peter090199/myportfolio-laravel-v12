<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Experience extends Model
{
    protected $fillable = [
        'title', 'company', 'location', 'employment_type', 'start_date', 'end_date', 'is_current',
        'description', 'technologies', 'icon', 'sort_order', 'is_published',
    ];

    protected $casts = [
        'technologies' => 'array',
        'is_current' => 'boolean',
        'is_published' => 'boolean',
        'sort_order' => 'integer',
        'start_date' => 'date:Y-m-d',
        'end_date' => 'date:Y-m-d',
    ];
}
