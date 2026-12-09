<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ContactMessage extends Model
{
    public const STATUSES = ['new', 'in_progress', 'replied', 'archived', 'spam'];

    protected $fillable = ['name', 'email', 'subject', 'message', 'status', 'is_read', 'ip_hash', 'user_agent'];

    protected $hidden = ['ip_hash'];

    protected $casts = ['is_read' => 'boolean'];
}
