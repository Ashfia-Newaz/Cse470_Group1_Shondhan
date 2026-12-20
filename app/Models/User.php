<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Relations\HasMany;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'encrypted_private_key',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isOfficial(): bool
    {
        return $this->role === 'official';
    }

    // Conversations where this user is the first participant
    public function conversationsAsUserOne(): HasMany
    {
        return $this->hasMany(Conversation::class, 'user_one_id');
    }

    // Conversations where this user is the second participant
    public function conversationsAsUserTwo(): HasMany
    {
        return $this->hasMany(Conversation::class, 'user_two_id');
    }

    // Messages sent by this user
    public function sentMessages(): HasMany
    {
        return $this->hasMany(Message::class, 'sender_id');
    }

    // Reports submitted by this user
    public function submittedReports(): HasMany
    {
        return $this->hasMany(UserReport::class, 'reporter_id');
    }

    // Reports submitted against this user
    public function receivedReports(): HasMany
    {
        return $this->hasMany(UserReport::class, 'reported_user_id');
    }

    // Reports reviewed by this admin
    public function reviewedReports(): HasMany
    {
        return $this->hasMany(UserReport::class, 'reviewed_by');
    }

    // Users blocked by this user
    public function blocksCreated(): HasMany
    {
        return $this->hasMany(UserBlock::class, 'blocker_id');
    }

    // Users who blocked this user
    public function blockedBy(): HasMany
    {
        return $this->hasMany(UserBlock::class, 'blocked_user_id');
    }
    public function notifications(): HasMany
    {
       return $this->hasMany(Notification::class);
    }
    public function isSafe(): bool
    {
      return (bool) $this->is_safe;
    }
}

