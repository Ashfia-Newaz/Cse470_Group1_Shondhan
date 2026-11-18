<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// F3: one step in a case's timeline
class CaseStatusHistory extends Model
{
    public $timestamps = false; // we use changed_at instead

    protected $fillable = ['case_id', 'changed_by', 'previous_status', 'new_status', 'changed_at'];

    protected $casts = ['changed_at' => 'datetime'];

    public function missingCase(): BelongsTo
    {
        return $this->belongsTo(MissingCase::class, 'case_id');
    }

    public function changer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }

    // Saves one timeline row
    public static function recordChange(MissingCase $case, ?string $from, string $to, ?int $userId): self
    {
        return self::create([
            'case_id' => $case->id,
            'changed_by' => $userId,
            'previous_status' => $from,
            'new_status' => $to,
            'changed_at' => now(),
        ]);
    }
}
