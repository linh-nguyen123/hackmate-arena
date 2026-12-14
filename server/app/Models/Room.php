<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'campaign_id',
    'host_id',
    'join_code',
    'team_name',
    'status',
    'boss_hp',
    'boss_phase',
    'wrong_attempts',
    'remaining_seconds',
    'started_at',
    'ends_at',
    'finished_at',
])]
class Room extends Model
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'boss_hp' => 'integer',
            'boss_phase' => 'integer',
            'wrong_attempts' => 'integer',
            'remaining_seconds' => 'integer',
            'started_at' => 'datetime',
            'ends_at' => 'datetime',
            'finished_at' => 'datetime',
        ];
    }

    /**
     * Campaign being played in this room.
     */
    public function campaign(): BelongsTo
    {
        return $this->belongsTo(Campaign::class);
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

    /**
     * Event log entries for this room.
     */
    public function events(): HasMany
    {
        return $this->hasMany(RoomEvent::class);
    }
}
