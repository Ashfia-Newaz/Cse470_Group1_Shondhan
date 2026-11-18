<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// F17: a private tip about a case, visible only to the case owner, officials and admin
class CaseTip extends Model
{
    public const STATUSES = ['new', 'reviewed', 'useful', 'dismissed'];

    protected $fillable = ['case_id', 'user_id', 'body', 'location', 'contact', 'is_anonymous', 'status'];

    protected function casts(): array
    {
        return ['is_anonymous' => 'boolean'];
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function senderName(?User $viewer): string
    {
        if ($this->is_anonymous || ! $this->sender) {
            return ($viewer && $viewer->role === 'admin' && $this->sender)
                ? 'Anonymous ('.$this->sender->name.')'
                : 'Anonymous';
        }

        return $this->sender->name;
    }
}
