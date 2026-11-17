<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// F15: one named zone of a search drive (e.g. "Block C, Road 1-5")
class SearchZone extends Model
{
    protected $fillable = ['search_drive_id', 'name', 'assigned_to', 'is_covered', 'covered_at'];

    protected function casts(): array
    {
        return ['is_covered' => 'boolean', 'covered_at' => 'datetime'];
    }

    public function drive(): BelongsTo
    {
        return $this->belongsTo(SearchDrive::class, 'search_drive_id');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    // Only the organizer or the volunteer assigned to this zone can mark it
    public function canBeMarkedBy(?User $user): bool
    {
        return $user !== null
            && ($this->drive->isOrganizer($user) || (int) $this->assigned_to === $user->id);
    }

    public function toggleCovered(): void
    {
        $this->is_covered = ! $this->is_covered;
        $this->covered_at = $this->is_covered ? now() : null;
        $this->save();

        $this->drive->refreshStatus();
    }
}
