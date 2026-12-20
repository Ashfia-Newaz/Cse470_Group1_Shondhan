<?php

namespace App\Models;

use App\Services\ImageUploader;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\DB;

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

    // F1: the reporter can edit the case while it has one of these statuses
    public const EDITABLE_STATUSES = ['pending', 'active', 'sighting'];

    // F1: these cases are not public
    public const PRIVATE_STATUSES = ['pending', 'rejected'];

    // F4: cases with these statuses can have a poster
    public const POSTER_STATUSES = ['active', 'sighting'];

    // F5: an open case is urgent if any of these is true
    public const URGENT_CHILD_AGE = 12;   // this age or younger
    public const URGENT_ELDERLY_AGE = 60; // this age or older
    public const URGENT_DAYS = 7;         // went missing in the last 7 days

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

    // F1: everyone can see verified cases. Pending and rejected ones are private.
    public function canBeViewedBy(?User $user): bool
    {
        return ! in_array($this->status, self::PRIVATE_STATUSES, true) || $this->canBeUpdatedBy($user);
    }

    // F1: only the reporter can edit, and only while the case is open
    public function canBeEditedBy(?User $user): bool
    {
        return $this->isReporter($user) && in_array($this->status, self::EDITABLE_STATUSES, true);
    }

    // F1: the reporter can delete a pending or rejected case. An admin can delete any case.
    public function canBeDeletedBy(?User $user): bool
    {
        return $user !== null
            && ($user->isAdmin()
                || ($this->isReporter($user) && in_array($this->status, self::PRIVATE_STATUSES, true)));
    }

    // F4: a poster is only for verified cases where the person is still missing
    public function canHavePoster(): bool
    {
        return in_array($this->status, self::POSTER_STATUSES, true);
    }

    // F5: one reunion story per case
    public function reunionStory(): HasOne
    {
        return $this->hasOne(ReunionStory::class, 'case_id');
    }

    // F5: the reporter can write a story after the person is found.
    // An approved story cannot be edited, so nothing changes without a new check.
    public function canHaveStoryBy(?User $user): bool
    {
        return $this->isReporter($user)
            && in_array($this->status, ['found', 'closed'], true)
            && $this->reunionStory?->status !== 'approved';
    }

    // F5: open cases of children, elderly people or anyone who went missing recently
    public function scopeUrgent(Builder $query): Builder
    {
        return $query->whereIn('status', ['active', 'sighting'])
            ->where(fn (Builder $q) => $q->where('age', '<=', self::URGENT_CHILD_AGE)
                ->orWhere('age', '>=', self::URGENT_ELDERLY_AGE)
                ->orWhere('last_seen_at', '>=', now()->subDays(self::URGENT_DAYS)));
    }

    // F5: the labels on the front page that say why a case is urgent
    public function urgentReasons(): array
    {
        return array_keys(array_filter([
            'Child'            => $this->age <= self::URGENT_CHILD_AGE,
            'Elderly'          => $this->age >= self::URGENT_ELDERLY_AGE,
            'Recently missing' => $this->last_seen_at->gte(now()->subDays(self::URGENT_DAYS)),
        ]));
    }

    // F1: class diagram method +updateCase()
    public function updateCase(array $data): bool
    {
        return $this->update($data);
    }

    // F1: delete the case and everything that belongs to it
    public function deleteCase(): void
    {
        $photos = Sighting::where('case_id', $this->id)->pluck('photo')->push($this->photo);

        DB::transaction(function () {
            // These two tables have no foreign key, so we clean them here.
            // Sightings and the timeline are deleted by the database.
            CaseComment::where('case_id', $this->id)->delete();
            CaseTip::where('case_id', $this->id)->delete();
            $this->delete();
        });

        $photos->each(fn ($photo) => ImageUploader::delete($photo));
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
