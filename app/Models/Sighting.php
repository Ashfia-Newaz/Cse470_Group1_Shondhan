<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Sighting extends Model
{
    protected $fillable = [
        'missing_case_id', 'user_id', 'area_id', 'photo',
        'latitude', 'longitude', 'location_text', 'seen_at',
        'description', 'status',
    ];

    protected $casts = [
        'seen_at'   => 'datetime',
        'latitude'  => 'float',
        'longitude' => 'float',
    ];

    public function missingCase(): BelongsTo
    {
        return $this->belongsTo(MissingCase::class);
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class);
    }

    public function photoUrl(): ?string
    {
        return $this->photo ? asset('storage/' . $this->photo) : null;
    }

    /** Used by Member 3's Map View (F11). */
    public function scopeWithLocation($query)
    {
        return $query->whereNotNull('latitude')->whereNotNull('longitude');
    }
}
