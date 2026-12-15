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
    'scenario_code',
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

    public const HINT_PENALTY_SECONDS = 15;

    public const BOSS_MAX_HP = 100;

    public const TOTAL_LOCK_LAYERS = 4;

    public const LAYER_DAMAGE_HP = 25;

    /**
     * Tên hiển thị tiếng Việt cho từng bộ đề kịch bản bất đối xứng 4 lớp khóa.
     *
     * @var array<string, string>
     */
    public const SCENARIO_TITLES = [
        'OP-FIREWALL' => 'Operation Firewall — Sự cố CORS & Proxy',
        'OP-TOKENSTORM' => 'Operation Token Storm — Vòng lặp Sanctum & HMAC',
        'OP-DEADLOCK' => 'Operation Deadlock — Xung đột InnoDB Transaction',
        'OP-CACHEPOISON' => 'Operation Cache Poison — Đầu độc CDN & Redis',
        'OP-GATEWAY' => 'Operation Gateway — Bão Rate Limit & Webhook',
        'OP-SHADOWDNS' => 'Operation Shadow DNS — Chặn CSP & Bản ghi DNS',
    ];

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

    /**
     * Team chat, quick pings, and system feed messages in this room.
     */
    public function messages(): HasMany
    {
        return $this->hasMany(RoomMessage::class);
    }
}
