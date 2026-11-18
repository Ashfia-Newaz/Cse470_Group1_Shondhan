<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

// F17: a public comment (or reply) under a missing-person case
class CaseComment extends Model
{
    protected $fillable = ['case_id', 'user_id', 'parent_id', 'body', 'is_anonymous'];

    protected function casts(): array
    {
        return ['is_anonymous' => 'boolean'];
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function replies(): HasMany
    {
        return $this->hasMany(CaseComment::class, 'parent_id')->oldest();
    }

    // Anonymous comments hide the name from everyone except the admin
    public function displayName(?User $viewer): string
    {
        if (! $this->is_anonymous) {
            return $this->author->name;
        }

        return ($viewer && $viewer->role === 'admin')
            ? 'Anonymous ('.$this->author->name.')'
            : 'Anonymous';
    }

    public function canBeDeletedBy(?User $user): bool
    {
        return $user !== null && ((int) $this->user_id === $user->id || $user->role === 'admin');
    }
}
