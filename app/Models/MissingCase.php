<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MissingCase extends Model
{
    protected $fillable = [
        'full_name',
        'age',
        'gender',
        'description',
        'identifying_marks',
        'photo',
        'last_seen_area',
        'last_seen_location',
        'last_seen_at',
        'gd_number',
        'status',
        'rejection_reason',
        'verified_at',
    ];

    protected $casts = [
        'last_seen_at' => 'datetime',
        'verified_at' => 'datetime',
    ];
}