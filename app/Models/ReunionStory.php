<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// F5: Reunion Story (class diagram: ReunionStory)
// The family writes it after the person is found. It is public only after an admin approves it.
class ReunionStory extends Model
{
    protected $fillable = [
        'case_id', 'submitted_by', 'approved_by', 'title', 'content',
        'status', 'rejection_reason', 'approved_at',
    ];

    protected $casts = ['approved_at' => 'datetime'];

    public function missingCase(): BelongsTo
    {
        return $this->belongsTo(MissingCase::class, 'case_id');
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    // Approved stories, newest first (front page and stories page)
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', 'approved')->latest('approved_at');
    }

    // Class diagram method: +submitStory()
    // A pending or rejected story is updated, so each case keeps one story. It always waits for approval.
    public static function submitStory(MissingCase $case, User $user, array $data): self
    {
        return self::updateOrCreate(['case_id' => $case->id], [
            'submitted_by'     => $user->id,
            'title'            => $data['title'],
            'content'          => $data['content'],
            'status'           => 'pending',
            'approved_by'      => null,
            'approved_at'      => null,
            'rejection_reason' => null,
        ]);
    }

    // Class diagram method: +approveStory()
    public function approveStory(User $admin): bool
    {
        return $this->update([
            'status'      => 'approved',
            'approved_by' => $admin->id,
            'approved_at' => now(),
        ]);
    }

    public function rejectStory(string $reason): bool
    {
        return $this->update(['status' => 'rejected', 'rejection_reason' => $reason]);
    }

    // Everyone can read approved stories. Others are only for the writer and admins.
    public function canBeViewedBy(?User $user): bool
    {
        return $this->status === 'approved' || $this->canBeDeletedBy($user);
    }

    // The writer can take their story down at any time. Admins can too.
    public function canBeDeletedBy(?User $user): bool
    {
        return $user !== null && ($user->isAdmin() || $user->id === $this->submitted_by);
    }
}
