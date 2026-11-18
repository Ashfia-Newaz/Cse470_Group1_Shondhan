<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

// Shared area (thana) that other records belong to
class Area extends Model
{
    protected $fillable = ['area_name', 'thana', 'district'];

    public function communities(): HasMany
    {
        return $this->hasMany(Community::class);
    }

    public function searchDrives(): HasMany
    {
        return $this->hasMany(SearchDrive::class);
    }
}
