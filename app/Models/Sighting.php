<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// F6: Sighting (class diagram: Sighting)
class Sighting extends Model
{
    protected $fillable = [
        'case_id', 'reporter_id', 'description', 'photo',
        'latitude', 'longitude', 'sighting_time',
        'area_id', 'location_text', 'status',
    ];

    protected $casts = [
        'sighting_time' => 'datetime',
        'latitude'      => 'float',
        'longitude'     => 'float',
    ];

    // Class diagram: MissingCase 1 -- receives -- 0..* Sighting
    public function missingCase(): BelongsTo
    {
        return $this->belongsTo(MissingCase::class, 'case_id');
    }

    // Class diagram: User 1 -- submits -- 0..* Sighting
    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reporter_id');
    }

    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class);
    }

    // Class diagram method: +submitSighting()
    public static function submitSighting(array $data, int $reporterId): self
    {
        return self::create(array_merge($data, [
            'reporter_id' => $reporterId,
            'status'      => 'pending',
        ]));
    }

    // Class diagram method: +updateSighting()
    public function updateSighting(array $data): bool
    {
        return $this->update($data);
    }

    // The reporter can edit only while nobody has reviewed it yet
    public function canBeEditedBy(?User $user): bool
    {
        return $user !== null && $user->id === $this->reporter_id && $this->status === 'pending';
    }

    public function photoUrl(): ?string
    {
        return $this->photo ? asset('storage/' . $this->photo) : null;
    }
}
