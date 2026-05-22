<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ActivityLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'subject_type',
        'subject_id',
        'action',
        'ip_address',
        'user_agent',
        'payload'
    ];

    protected $casts = [
        'subject_id' => 'integer',
        'payload' => 'array'
    ];
}
