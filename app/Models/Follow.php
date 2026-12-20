<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// F13: a user follows a case, an area or a verified account
class Follow extends Model
{
    // target_type => the model it points to
    public const TARGETS = [
        'case' => MissingCase::class,
        'area' => Area::class,
        'user' => User::class,
    ];

    protected $fillable = ['user_id', 'target_type', 'target_id'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // The followed case, area or user
    public function target(): ?Model
    {
        $class = self::TARGETS[$this->target_type] ?? null;

        return $class ? $class::find($this->target_id) : null;
    }

    // Class diagram method: +followTarget()
    public static function followTarget(User $user, string $type, int $id): self
    {
        return self::firstOrCreate(['user_id' => $user->id, 'target_type' => $type, 'target_id' => $id]);
    }

    // Class diagram method: +unfollowTarget()
    public static function unfollowTarget(User $user, string $type, int $id): void
    {
        self::where(['user_id' => $user->id, 'target_type' => $type, 'target_id' => $id])->delete();
    }

    public static function isFollowing(?User $user, string $type, int $id): bool
    {
        return $user !== null
            && self::where(['user_id' => $user->id, 'target_type' => $type, 'target_id' => $id])->exists();
    }

    // For F20 Notifications: everyone who follows this case, area or user.
    // Example: Notification::send(Follow::followersOf('case', $case->id), new CaseUpdated($case));
    public static function followersOf(string $type, int $id): Collection
    {
        return User::whereIn('id', self::where(['target_type' => $type, 'target_id' => $id])->select('user_id'))->get();
    }
}
