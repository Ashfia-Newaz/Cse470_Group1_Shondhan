<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

// F10: Helper Points (class diagram: HelperPointTransaction)
// Every point a user earns is saved here, and the total is kept in users.helper_points.
class HelperPointTransaction extends Model
{
    public const SIGHTING_POINTS = 10; // a sighting confirmed in F9
    public const TIP_POINTS = 5;       // a tip marked useful in F17

    protected $fillable = ['user_id', 'sighting_id', 'tip_id', 'points', 'reason'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function sighting(): BelongsTo
    {
        return $this->belongsTo(Sighting::class);
    }

    public function tip(): BelongsTo
    {
        return $this->belongsTo(CaseTip::class, 'tip_id');
    }

    // Class diagram method: +awardPoints()
    // Gives points once per sighting or tip. Returns null if they were already given.
    public static function awardPoints(int $userId, int $points, string $reason, ?int $sightingId = null, ?int $tipId = null): ?self
    {
        $alreadyGiven = ($sightingId || $tipId) && self::where([
            'user_id'     => $userId,
            'sighting_id' => $sightingId,
            'tip_id'      => $tipId,
        ])->exists();

        if ($alreadyGiven) {
            return null;
        }

        return DB::transaction(function () use ($userId, $points, $reason, $sightingId, $tipId) {
            User::whereKey($userId)->increment('helper_points', $points);

            return self::create([
                'user_id'     => $userId,
                'sighting_id' => $sightingId,
                'tip_id'      => $tipId,
                'points'      => $points,
                'reason'      => $reason,
            ]);
        });
    }

    // Called by F9 when a sighting is confirmed
    public static function forConfirmedSighting(Sighting $sighting): ?self
    {
        // No points for a sighting on your own case (the family cannot reward itself)
        if ((int) $sighting->reporter_id === (int) $sighting->missingCase?->reporter_id) {
            return null;
        }

        $name = $sighting->missingCase->full_name ?? 'a missing person';

        return self::awardPoints($sighting->reporter_id, self::SIGHTING_POINTS, "Confirmed sighting of {$name}", $sighting->id);
    }

    // Called when a tip's status changes to "useful" (F17). Guests' tips have no user, so no points.
    public static function forUsefulTip(CaseTip $tip): ?self
    {
        if (! $tip->user_id) {
            return null;
        }

        return self::awardPoints($tip->user_id, self::TIP_POINTS, 'Useful tip on a case', null, $tip->id);
    }
}
