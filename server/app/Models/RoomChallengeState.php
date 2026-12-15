<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'room_id',
    'challenge_id',
    'status',
    'attempts',
    'hint_unlocked_at',
    'hint_unlocked_by_user_id',
    'branch_locks',
    'unlocked_at',
    'solved_by_user_id',
    'solved_at',
])]
class RoomChallengeState extends Model
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'attempts' => 'integer',
            'hint_unlocked_at' => 'datetime',
            'branch_locks' => 'array',
            'unlocked_at' => 'datetime',
            'solved_at' => 'datetime',
        ];
    }

    /**
     * Room that owns this challenge state.
     */
    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    /**
     * Challenge tracked by this state.
     */
    public function challenge(): BelongsTo
    {
        return $this->belongsTo(Challenge::class);
    }

    /**
     * Teammate who solved this challenge.
     */
    public function solvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'solved_by_user_id');
    }

    /**
     * Teammate who unlocked the tactical hint for this challenge state.
     */
    public function hintUnlockedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'hint_unlocked_by_user_id');
    }
}
