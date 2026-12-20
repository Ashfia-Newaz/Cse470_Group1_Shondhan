<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

// F8: Smart Match Suggestions (class diagram: MatchSuggestion)
// A rule-based score (0 to 100) that says how likely a found person or a sighting is the missing person.
class MatchSuggestion extends Model
{
    // A found person is suggested only if the score is at least this
    public const MIN_SCORE = 50;

    // Cases and found-person posts that can still be matched
    public const OPEN_CASE_STATUSES = ['active', 'sighting'];
    public const OPEN_FOUND_STATUSES = ['open'];

    // Short words that say nothing about a person, ignored when comparing marks
    private const IGNORED_WORDS = ['with', 'from', 'that', 'this', 'have', 'near', 'there', 'their', 'about', 'wearing'];

    protected $fillable = [
        'case_id', 'sighting_id', 'found_person_id',
        'match_score', 'matching_factors', 'status',
    ];

    protected $casts = [
        'match_score'      => 'float',
        'matching_factors' => 'array',
    ];

    public function missingCase(): BelongsTo
    {
        return $this->belongsTo(MissingCase::class, 'case_id');
    }

    public function sighting(): BelongsTo
    {
        return $this->belongsTo(Sighting::class);
    }

    public function foundPerson(): BelongsTo
    {
        return $this->belongsTo(FoundPerson::class);
    }

    // F9: who confirmed or rejected this match
    public function reviews(): HasMany
    {
        return $this->hasMany(MatchReview::class, 'match_id')->latest();
    }

    // ---------------------------------------------------------------
    // Class diagram method: +calculateScore()
    // Compares a missing case with a found person. Returns null when they cannot be the same person.
    //   gender 25, age 25, same area 20, identifying marks 15, time 15  = 100
    // ---------------------------------------------------------------
    public static function calculateScore(MissingCase $case, FoundPerson $person): ?array
    {
        $score = 0;
        $factors = [];

        // Gender: a known, different gender rules the match out
        if ($person->gender !== 'unknown') {
            if ($person->gender !== $case->gender) {
                return null;
            }
            $score += 25;
            $factors[] = 'Same gender (+25)';
        }

        // Time: they cannot be found more than a day before they went missing
        if ($person->found_at->lt($case->last_seen_at->copy()->subDay())) {
            return null;
        }
        $days = (int) $case->last_seen_at->diffInDays($person->found_at, true);
        if ($days <= 30) {
            $score += 15;
            $factors[] = "Found {$days} days after last seen (+15)";
        } elseif ($days <= 90) {
            $score += 8;
            $factors[] = "Found {$days} days after last seen (+8)";
        }

        // Age: estimated age close to the real age
        if ($person->estimated_age !== null) {
            $gap = abs($person->estimated_age - $case->age);
            if ($gap <= 3) {
                $score += 25;
                $factors[] = "Age {$case->age}, estimated {$person->estimated_age} (+25)";
            } elseif ($gap <= 6) {
                $score += 12;
                $factors[] = "Age {$case->age}, estimated {$person->estimated_age} (+12)";
            }
        }

        // Area: found in the same area (thana) where they were last seen
        if (self::sameArea($case->area_id, $person->area_id)) {
            $score += 20;
            $factors[] = 'Same area (+20)';
        }

        // Identifying marks: words that appear in both descriptions
        $common = array_values(array_intersect(self::words($case->identifying_marks), self::words($person->identifying_marks)));
        if (count($common) >= 2) {
            $score += 15;
            $factors[] = 'Marks match: '.implode(', ', $common).' (+15)';
        } elseif (count($common) === 1) {
            $score += 8;
            $factors[] = 'Marks match: '.$common[0].' (+8)';
        }

        return ['score' => $score, 'factors' => $factors];
    }

    // Score for a sighting. The reporter already chose the case, so only place and time are checked.
    //   same area 50, time 50 = 100
    public static function calculateSightingScore(Sighting $sighting): array
    {
        $case = $sighting->missingCase;
        $score = 0;
        $factors = ['Reported for this case by '.($sighting->reporter->name ?? 'a user')];

        if (self::sameArea($case->area_id, $sighting->area_id)) {
            $score += 50;
            $factors[] = 'Seen in the same area (+50)';
        }

        if ($sighting->sighting_time->gte($case->last_seen_at)) {
            $days = (int) $case->last_seen_at->diffInDays($sighting->sighting_time, true);
            $points = $days <= 7 ? 50 : ($days <= 30 ? 25 : 10);
            $score += $points;
            $factors[] = "Seen {$days} days after last seen (+{$points})";
        } else {
            $factors[] = 'Seen before the person went missing (+0)';
        }

        return ['score' => $score, 'factors' => $factors];
    }

    // ---------------------------------------------------------------
    // Class diagram method: +generateSuggestion()
    // Saves (or updates) one suggestion. A suggestion that was already confirmed or rejected is never changed.
    // ---------------------------------------------------------------
    public static function generateSuggestion(MissingCase $case, ?FoundPerson $person = null, ?Sighting $sighting = null): ?self
    {
        $keys = [
            'case_id'         => $case->id,
            'found_person_id' => $person?->id,
            'sighting_id'     => $sighting?->id,
        ];

        $existing = self::where($keys)->first();
        if ($existing && $existing->status !== 'pending') {
            return $existing;
        }

        $result = $person ? self::calculateScore($case, $person) : self::calculateSightingScore($sighting);

        // A found person below the minimum score is not suggested (and an old suggestion is removed)
        if ($person && ($result === null || $result['score'] < self::MIN_SCORE)) {
            $existing?->delete();

            return null;
        }

        return self::updateOrCreate($keys, [
            'match_score'      => $result['score'],
            'matching_factors' => $result['factors'],
            'status'           => 'pending',
        ]);
    }

    // Called when a found person is posted or edited: compare with every open case
    public static function matchFoundPerson(FoundPerson $person): void
    {
        if (! in_array($person->status, self::OPEN_FOUND_STATUSES, true)) {
            return;
        }

        MissingCase::whereIn('status', self::OPEN_CASE_STATUSES)->get()
            ->each(fn (MissingCase $case) => self::generateSuggestion($case, $person));
    }

    // Called when a case's matches are viewed: compare with every open found-person post
    public static function matchCase(MissingCase $case): void
    {
        if (! in_array($case->status, self::OPEN_CASE_STATUSES, true)) {
            return;
        }

        FoundPerson::whereIn('status', self::OPEN_FOUND_STATUSES)->get()
            ->each(fn (FoundPerson $person) => self::generateSuggestion($case, $person));
    }

    // Called when a sighting is reported or edited
    public static function matchSighting(Sighting $sighting): void
    {
        $sighting->loadMissing(['missingCase', 'reporter']);
        self::generateSuggestion($sighting->missingCase, null, $sighting);
    }

    // A form sends the area as text ("13") but the database gives a number (13), so compare them as numbers
    private static function sameArea($caseAreaId, $otherAreaId): bool
    {
        return $caseAreaId !== null && $otherAreaId !== null && (int) $caseAreaId === (int) $otherAreaId;
    }

    // Lower-case words of 4 or more letters, without common filler words
    private static function words(?string $text): array
    {
        preg_match_all('/[a-z]{4,}/', strtolower((string) $text), $matches);

        return array_values(array_unique(array_diff($matches[0], self::IGNORED_WORDS)));
    }

    public function isFoundPersonMatch(): bool
    {
        return $this->found_person_id !== null;
    }
}
