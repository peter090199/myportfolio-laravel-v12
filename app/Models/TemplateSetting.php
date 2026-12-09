<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TemplateSetting extends Model
{
    protected $fillable = ['website_template_id', 'draft_config', 'updated_by'];

    protected $casts = ['draft_config' => 'array'];
}
