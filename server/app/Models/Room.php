<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'host_id',
    'join_code',
    'team_name',
    'status',
    'boss_hp',
    'wrong_attempts',
    'remaining_seconds',
    'started_at',
    'ends_at',
    'finished_at',
])]
class Room extends Model
{
    public const REQUIRED_PLAYERS = 2;

    public const TIME_LIMIT_SECONDS = 600;

    public const WRONG_PENALTY_SECONDS = 30;

    public const BOSS_MAX_HP = 100;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'boss_hp' => 'integer',
            'wrong_attempts' => 'integer',
            'remaining_seconds' => 'integer',
            'started_at' => 'datetime',
            'ends_at' => 'datetime',
            'finished_at' => 'datetime',
        ];
    }

    /**
     * Host user who created this room.
     */
    public function host(): BelongsTo
    {
        return $this->belongsTo(User::class, 'host_id');
    }

    /**
     * Members in this room.
     */
    public function members(): HasMany
    {
        return $this->hasMany(RoomMember::class);
    }

    /**
     * Challenge progression states inside this room.
     */
    public function challengeStates(): HasMany
    {
        return $this->hasMany(RoomChallengeState::class);
    }
}
