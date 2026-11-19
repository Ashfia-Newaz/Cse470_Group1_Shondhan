<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// F7: FoundPerson (class diagram: FoundPerson)
class FoundPerson extends Model
{
    protected $table = 'found_persons';

    protected $fillable = [
        'reporter_id', 'area_id', 'estimated_age', 'gender', 'identifying_marks', 'photo',
        'description', 'found_location', 'found_at', 'current_location', 'status',
    ];

    protected $casts = [
        'found_at'      => 'datetime',
        'estimated_age' => 'integer',
    ];

    // Class diagram: User 1 -- reports -- 0..* FoundPerson
    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reporter_id');
    }

    // Class diagram: Area 1 -- reported in -- 0..* FoundPerson
    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class);
    }

    // Class diagram method: +createPost()
    public static function createPost(array $data, int $reporterId): self
    {
        return self::create(array_merge($data, [
            'reporter_id' => $reporterId,
            'status'      => 'open',
        ]));
    }

    // Class diagram method: +updatePost()
    public function updatePost(array $data): bool
    {
        return $this->update($data);
    }

    public function isReporter(?User $user): bool
    {
        return $user !== null && $user->id === $this->reporter_id;
    }

    public function ageLabel(): string
    {
        return $this->estimated_age !== null ? 'About ' . $this->estimated_age : 'Unknown';
    }

    public function photoUrl(): string
    {
        return asset('storage/' . $this->photo);
    }
}
