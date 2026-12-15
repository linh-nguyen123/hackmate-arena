<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'code',
    'scenario_code',
    'branch_code',
    'order_index',
    'title',
    'topic',
    'prompt',
    'question_type',
    'options',
    'workspace_config',
    'correct_answer',
    'hint',
    'prerequisite_codes',
    'intel_map',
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
            'workspace_config' => 'array',
            'prerequisite_codes' => 'array',
            'intel_map' => 'array',
            'order_index' => 'integer',
        ];
    }

    /**
     * Per-room unlock/solve states for this challenge.
     */
    public function roomStates(): HasMany
    {
        return $this->hasMany(RoomChallengeState::class);
    }
}
