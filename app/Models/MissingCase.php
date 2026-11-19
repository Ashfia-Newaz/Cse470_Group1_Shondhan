<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MissingCase extends Model
{
    protected $fillable = [
        'reporter_id',
        'full_name',
        'age',
        'gender',
        'description',
        'identifying_marks',
        'photo',
        'area_id',
        'last_seen_location',
        'last_seen_at',
        'gd_number',
        'status',
        'rejection_reason',
        'verified_at',
        'verified_by',
    ];

    protected $casts = [
        'last_seen_at' => 'datetime',
        'verified_at' => 'datetime',
    ];

    // F3: which status can move to which (Pending → Active → Sighting → Found → Closed)
    public const NEXT_STATUSES = [
        'pending'  => ['active', 'rejected'],
        'active'   => ['sighting', 'found', 'closed'],
        'sighting' => ['found', 'closed'],
        'found'    => ['closed'],
        'rejected' => [],
        'closed'   => [],
    ];

    // Statuses the reporter (family) can set from the case page
    public const OWNER_STATUSES = ['sighting', 'found', 'closed'];

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reporter_id');
    }

    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class);
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(CaseStatusHistory::class, 'case_id')->orderBy('changed_at');
    }

    public function isReporter(?User $user): bool
    {
        return $user !== null && $user->id === $this->reporter_id;
    }

    // F3: reporter, officials and admins can move a case forward
    public function canBeUpdatedBy(?User $user): bool
    {
        return $user !== null
            && ($this->isReporter($user) || $user->isOfficial() || $user->isAdmin());
    }

    // F1: full link to the case photo (null if no photo)
    public function photoUrl(): ?string
    {
        return $this->photo ? asset('storage/'.$this->photo) : null;
    }

    // F3: called when someone posts a sighting (F6). Only an active case moves to "sighting".
    public function markSightingReported(?int $userId): bool
    {
        return $this->status === 'active' && $this->changeStatus('sighting', $userId);
    }

    public function canMoveTo(string $newStatus): bool
    {
        return in_array($newStatus, self::NEXT_STATUSES[$this->status] ?? [], true);
    }

    // Next statuses the reporter is allowed to pick right now
    public function ownerNextStatuses(): array
    {
        return array_values(array_intersect(self::NEXT_STATUSES[$this->status] ?? [], self::OWNER_STATUSES));
    }

    // F3: the one place where status changes. Every change is saved in the timeline.
    public function changeStatus(string $newStatus, ?int $userId, array $extra = []): bool
    {
        if (! $this->canMoveTo($newStatus)) {
            return false;
        }

        $oldStatus = $this->status;
        $this->update(array_merge($extra, ['status' => $newStatus]));
        CaseStatusHistory::recordChange($this, $oldStatus, $newStatus, $userId);

        return true;
    }

    public function approveCase(?int $verifierId): bool
    {
        return $this->changeStatus('active', $verifierId, [
            'verified_at' => now(),
            'verified_by' => $verifierId,
        ]);
    }

    public function rejectCase(?int $verifierId, string $reason): bool
    {
        return $this->changeStatus('rejected', $verifierId, [
            'rejection_reason' => $reason,
            'verified_at' => now(),
            'verified_by' => $verifierId,
        ]);
    }

    public function closeCase(?int $userId): bool
    {
        return $this->changeStatus('closed', $userId);
    }
}
