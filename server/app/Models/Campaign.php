<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'title',
    'slug',
    'description',
    'difficulty',
    'required_players',
    'branches',
    'time_limit_seconds',
    'wrong_penalty_seconds',
    'boss_name',
    'boss_max_hp',
])]
class Campaign extends Model
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'branches' => 'array',
            'required_players' => 'integer',
            'time_limit_seconds' => 'integer',
            'wrong_penalty_seconds' => 'integer',
            'boss_max_hp' => 'integer',
        ];
    }

    /**
     * Challenges belonging to this campaign.
     */
    public function challenges(): HasMany
    {
        return $this->hasMany(Challenge::class)->orderBy('order_index');
    }

    /**
     * Co-op rooms running this campaign.
     */
    public function rooms(): HasMany
    {
        return $this->hasMany(Room::class);
    }
}
