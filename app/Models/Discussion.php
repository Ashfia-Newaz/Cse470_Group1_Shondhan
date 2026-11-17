<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

// F14: a discussion thread inside a community
class Discussion extends Model
{
    protected $fillable = ['community_id', 'user_id', 'title', 'body'];

    public function community(): BelongsTo
    {
        return $this->belongsTo(Community::class);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function replies(): HasMany
    {
        return $this->hasMany(DiscussionReply::class)->oldest();
    }

    // The author or the community creator (moderator) may delete a thread
    public function canBeDeletedBy(?User $user): bool
    {
        return $user !== null
            && ((int) $this->user_id === $user->id || $this->community->isCreator($user));
    }
}
