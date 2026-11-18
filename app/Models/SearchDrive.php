<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

// F15: a physical search drive split into named zones
class SearchDrive extends Model
{
    public const STATUSES = ['planned', 'ongoing', 'completed'];

    protected $fillable = [
        'title', 'area_id', 'description', 'drive_date', 'meeting_point', 'status', 'organizer_id',
    ];

    protected function casts(): array
    {
        return ['drive_date' => 'date'];
    }

    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class);
    }

    public function organizer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'organizer_id');
    }

    public function volunteers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'search_drive_volunteers')->withTimestamps();
    }

    public function zones(): HasMany
    {
        return $this->hasMany(SearchZone::class);
    }

    public function isOrganizer(?User $user): bool
    {
        return $user !== null && (int) $this->organizer_id === $user->id;
    }

    public function hasVolunteer(?User $user): bool
    {
        return $user !== null && $this->volunteers()->where('user_id', $user->id)->exists();
    }

    // Percentage of zones marked covered (0-100)
    public function progressPercent(): int
    {
        $total = $this->zones()->count();
        if ($total === 0) {
            return 0;
        }

        return (int) round($this->zones()->where('is_covered', true)->count() * 100 / $total);
    }

    // Business rule: status follows zone coverage automatically
    //   no zone covered   -> planned
    //   some zones covered -> ongoing
    //   all zones covered  -> completed
    public function refreshStatus(): void
    {
        $progress = $this->progressPercent();

        $this->status = match (true) {
            $progress === 100 => 'completed',
            $progress > 0 => 'ongoing',
            default => 'planned',
        };
        $this->save();
    }

    public function scopeFilter(Builder $query, ?string $area, ?string $status): Builder
    {
        return $query
            ->when($area, fn ($q) => $q->where('area_id', $area))
            ->when($status, fn ($q) => $q->where('status', $status));
    }
}
