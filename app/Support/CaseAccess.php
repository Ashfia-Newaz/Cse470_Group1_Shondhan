<?php

namespace App\Support;

use App\Models\User;

// Helper for F17. It works before AND after Member 1 builds App\Models\MissingCase.
// If MissingCase exists it must have an "id" and a "user_id" (the reporter) column.
class CaseAccess
{
    private const CASE_MODEL = 'App\\Models\\MissingCase';

    public static function exists(int $caseId): bool
    {
        $model = self::CASE_MODEL;

        return ! class_exists($model) || $model::whereKey($caseId)->exists();
    }

    public static function isOwner(?User $user, int $caseId): bool
    {
        $model = self::CASE_MODEL;
        if (! $user || ! class_exists($model)) {
            return false;
        }

        $case = $model::find($caseId);

        
        return $case && (int) ($case->reporter_id ?? $case->user_id ?? 0) === $user->id;
    }

    // Tips are private: owner of the case, verified officials and admins only
    public static function canViewTips(?User $user, int $caseId): bool
    {
        return $user !== null
            && (in_array($user->role, ['admin', 'official'], true) || self::isOwner($user, $caseId));
    }
}
