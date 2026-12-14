<?php

namespace Tests\Unit;

use App\Models\Campaign;
use App\Models\Challenge;
use App\Models\Room;
use App\Models\RoomChallengeState;
use App\Models\RoomEvent;
use App\Models\RoomMember;
use App\Models\User;
use Carbon\Exceptions\InvalidFormatException;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use ReflectionMethod;
use Tests\TestCase;

class Phase1ModelsTest extends TestCase
{
    public function test_models_define_expected_fillable_hidden_casts_and_timestamps(): void
    {
        $user = new User;
        $this->assertSame(['name', 'email', 'password', 'preferred_role'], $user->getFillable());
        $this->assertSame(['password', 'remember_token'], $user->getHidden());
        $this->assertTrue($user->usesTimestamps());
        $this->assertArrayHasKey('email_verified_at', $user->getCasts());
        $this->assertSame('datetime', $user->getCasts()['email_verified_at']);
        $this->assertSame('hashed', $user->getCasts()['password']);

        $campaign = new Campaign;
        $this->assertSame([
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
        ], $campaign->getFillable());
        $this->assertSame([], $campaign->getHidden());
        $this->assertTrue($campaign->usesTimestamps());
        $this->assertSame('array', $campaign->getCasts()['branches']);
        $this->assertSame('integer', $campaign->getCasts()['required_players']);
        $this->assertSame('integer', $campaign->getCasts()['time_limit_seconds']);
        $this->assertSame('integer', $campaign->getCasts()['wrong_penalty_seconds']);
        $this->assertSame('integer', $campaign->getCasts()['boss_max_hp']);

        $challenge = new Challenge;
        $this->assertSame([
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
        ], $challenge->getFillable());
        $this->assertSame(['correct_answer', 'intel_map'], $challenge->getHidden());
        $this->assertTrue($challenge->usesTimestamps());
        $this->assertSame('array', $challenge->getCasts()['options']);
        $this->assertSame('array', $challenge->getCasts()['prerequisite_codes']);
        $this->assertSame('array', $challenge->getCasts()['intel_map']);
        $this->assertSame('integer', $challenge->getCasts()['order_index']);
        $this->assertSame('integer', $challenge->getCasts()['boss_phase']);
        $this->assertSame('integer', $challenge->getCasts()['boss_damage']);

        $room = new Room;
        $this->assertSame([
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
        ], $room->getFillable());
        $this->assertTrue($room->usesTimestamps());
        $this->assertSame('integer', $room->getCasts()['boss_hp']);
        $this->assertSame('integer', $room->getCasts()['boss_phase']);
        $this->assertSame('integer', $room->getCasts()['wrong_attempts']);
        $this->assertSame('integer', $room->getCasts()['remaining_seconds']);
        $this->assertSame('datetime', $room->getCasts()['started_at']);
        $this->assertSame('datetime', $room->getCasts()['ends_at']);
        $this->assertSame('datetime', $room->getCasts()['finished_at']);

        $member = new RoomMember;
        $this->assertSame(['room_id', 'user_id', 'branch_code', 'is_ready', 'joined_at'], $member->getFillable());
        $this->assertTrue($member->usesTimestamps());
        $this->assertSame('boolean', $member->getCasts()['is_ready']);
        $this->assertSame('datetime', $member->getCasts()['joined_at']);

        $state = new RoomChallengeState;
        $this->assertSame([
            'room_id',
            'challenge_id',
            'status',
            'attempts',
            'unlocked_at',
            'solved_by_user_id',
            'solved_at',
        ], $state->getFillable());
        $this->assertTrue($state->usesTimestamps());
        $this->assertSame('integer', $state->getCasts()['attempts']);
        $this->assertSame('datetime', $state->getCasts()['unlocked_at']);
        $this->assertSame('datetime', $state->getCasts()['solved_at']);

        $event = new RoomEvent;
        $this->assertSame(['room_id', 'user_id', 'type', 'message', 'meta', 'created_at'], $event->getFillable());
        $this->assertFalse($event->usesTimestamps());
        $this->assertSame('array', $event->getCasts()['meta']);
        $this->assertSame('datetime', $event->getCasts()['created_at']);
    }

    public function test_relationship_methods_declare_strict_eloquent_return_types(): void
    {
        $expected = [
            [User::class, 'hostedRooms', HasMany::class],
            [User::class, 'roomMemberships', HasMany::class],
            [User::class, 'rooms', BelongsToMany::class],
            [Campaign::class, 'challenges', HasMany::class],
            [Campaign::class, 'rooms', HasMany::class],
            [Challenge::class, 'campaign', BelongsTo::class],
            [Challenge::class, 'roomStates', HasMany::class],
            [Room::class, 'campaign', BelongsTo::class],
            [Room::class, 'host', BelongsTo::class],
            [Room::class, 'members', HasMany::class],
            [Room::class, 'challengeStates', HasMany::class],
            [Room::class, 'events', HasMany::class],
            [RoomMember::class, 'room', BelongsTo::class],
            [RoomMember::class, 'user', BelongsTo::class],
            [RoomChallengeState::class, 'room', BelongsTo::class],
            [RoomChallengeState::class, 'challenge', BelongsTo::class],
            [RoomChallengeState::class, 'solvedBy', BelongsTo::class],
            [RoomEvent::class, 'room', BelongsTo::class],
            [RoomEvent::class, 'user', BelongsTo::class],
        ];

        foreach ($expected as [$class, $method, $returnType]) {
            $reflection = new ReflectionMethod($class, $method);
            $type = $reflection->getReturnType();

            $this->assertNotNull($type, "{$class}::{$method}() must declare a return type");
            $this->assertSame($returnType, $type->getName(), "{$class}::{$method}() return type mismatch");
        }
    }

    public function test_sensitive_attributes_are_hidden_from_array_and_json_serialization(): void
    {
        $populatedChallenge = new Challenge([
            'code' => 'FE-1',
            'title' => 'CORS Debug',
            'correct_answer' => 'A',
            'intel_map' => ['backend' => 'secret-intel'],
        ]);

        $array = $populatedChallenge->toArray();
        $json = $populatedChallenge->toJson();

        $this->assertArrayNotHasKey('correct_answer', $array);
        $this->assertArrayNotHasKey('intel_map', $array);
        $this->assertStringNotContainsString('correct_answer', $json);
        $this->assertStringNotContainsString('intel_map', $json);
        $this->assertStringNotContainsString('secret-intel', $json);

        $emptyIntelChallenge = new Challenge([
            'code' => 'FE-2',
            'correct_answer' => '',
            'intel_map' => null,
        ]);

        $this->assertArrayNotHasKey('correct_answer', $emptyIntelChallenge->toArray());
        $this->assertArrayNotHasKey('intel_map', $emptyIntelChallenge->toArray());

        $user = new User([
            'name' => 'Test User',
            'email' => 'test@hackmate.vn',
            'password' => 'secret123',
            'preferred_role' => 'frontend',
        ]);
        $user->remember_token = 'tok_secret';

        $userArray = $user->toArray();
        $this->assertArrayNotHasKey('password', $userArray);
        $this->assertArrayNotHasKey('remember_token', $userArray);
        $this->assertStringNotContainsString('tok_secret', $user->toJson());
    }

    public function test_models_handle_empty_and_nullable_attributes_cleanly(): void
    {
        $challenge = new Challenge([
            'code' => 'FE-EMPTY',
            'options' => null,
            'intel_map' => null,
            'prerequisite_codes' => [],
            'hint' => null,
            'boss_phase' => null,
        ]);

        $this->assertNull($challenge->options);
        $this->assertNull($challenge->intel_map);
        $this->assertSame([], $challenge->prerequisite_codes);
        $this->assertNull($challenge->hint);
        $this->assertNull($challenge->boss_phase);

        $room = new Room([
            'remaining_seconds' => null,
            'started_at' => null,
            'ends_at' => null,
            'finished_at' => null,
        ]);

        $this->assertNull($room->remaining_seconds);
        $this->assertNull($room->started_at);
        $this->assertNull($room->ends_at);
        $this->assertNull($room->finished_at);

        $member = new RoomMember([
            'branch_code' => null,
            'is_ready' => 0,
        ]);

        $this->assertNull($member->branch_code);
        $this->assertFalse($member->is_ready);

        $event = new RoomEvent([
            'user_id' => null,
            'meta' => null,
        ]);

        $this->assertNull($event->user_id);
        $this->assertNull($event->meta);
    }

    public function test_room_datetime_cast_rejects_malformed_date_string(): void
    {
        $this->expectException(InvalidFormatException::class);
        new Room(['started_at' => 'not-a-valid-date']);
    }

    public function test_room_member_datetime_cast_rejects_malformed_date_string(): void
    {
        $this->expectException(InvalidFormatException::class);
        new RoomMember(['joined_at' => 'invalid-joined-at']);
    }
}
