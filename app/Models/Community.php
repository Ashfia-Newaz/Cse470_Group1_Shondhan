<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

// F14: an area-based community that users can join and discuss in
class Community extends Model
{
    protected $fillable = ['name', 'area_id', 'description', 'created_by'];

    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'community_members')->withTimestamps();
    }

    public function discussions(): HasMany
    {
        return $this->hasMany(Discussion::class)->latest();
    }

    public function hasMember(?User $user): bool
    {
        return $user !== null && $this->members()->where('user_id', $user->id)->exists();
    }

    public function isCreator(?User $user): bool
    {
        return $user !== null && (int) $this->created_by === $user->id;
    }

    // Filters used on the communities list page: ?area=<area id>&q=Mirpur
    public function scopeFilter(Builder $query, ?string $area, ?string $search): Builder
    {
        return $query
            ->when($area, fn ($q) => $q->where('area_id', $area))
            ->when($search, fn ($q) => $q->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhereHas('area', fn ($a) => $a->where('area_name', 'like', "%{$search}%"));
            }));
    }
}
