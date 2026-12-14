<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'campaign_id',
    'code',
    'branch_code',
    'order_index',
    'title',
    'topic',
    'prompt',
    'question_type',
    'options',
    'correct_answer',
    'hint',
    'prerequisite_codes',
    'intel_map',
    'boss_phase',
    'boss_damage',
])]
#[Hidden(['correct_answer', 'intel_map'])]
class Challenge extends Model
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'options' => 'array',
            'prerequisite_codes' => 'array',
            'intel_map' => 'array',
            'order_index' => 'integer',
            'boss_phase' => 'integer',
            'boss_damage' => 'integer',
        ];
    }

    /**
     * Campaign that owns this challenge.
     */
    public function campaign(): BelongsTo
    {
        return $this->belongsTo(Campaign::class);
    }

    /**
     * Per-room unlock/solve states for this challenge.
     */
    public function roomStates(): HasMany
    {
        return $this->hasMany(RoomChallengeState::class);
    }
}
