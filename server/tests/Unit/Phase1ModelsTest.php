<?php

namespace Tests\Unit;

use App\Models\Challenge;
use App\Models\Room;
use App\Models\RoomChallengeState;
use App\Models\RoomMember;
use App\Models\RoomMessage;
use App\Models\User;
use Carbon\Exceptions\InvalidFormatException;
use Illuminate\Database\Eloquent\Factories\HasFactory;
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
        $this->assertSame(['name', 'email', 'password'], $user->getFillable());
        $this->assertSame(['password', 'remember_token'], $user->getHidden());
        $this->assertTrue($user->usesTimestamps());
        $this->assertArrayHasKey('email_verified_at', $user->getCasts());
        $this->assertSame('datetime', $user->getCasts()['email_verified_at']);
        $this->assertSame('hashed', $user->getCasts()['password']);
        $this->assertNotContains(HasFactory::class, class_uses_recursive(User::class));

        $challenge = new Challenge;
        $this->assertSame([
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
        ], $challenge->getFillable());
        $this->assertSame(['correct_answer', 'intel_map'], $challenge->getHidden());
        $this->assertTrue($challenge->usesTimestamps());
        $this->assertSame('array', $challenge->getCasts()['options']);
        $this->assertSame('array', $challenge->getCasts()['workspace_config']);
        $this->assertSame('array', $challenge->getCasts()['prerequisite_codes']);
        $this->assertSame('array', $challenge->getCasts()['intel_map']);
        $this->assertSame('integer', $challenge->getCasts()['order_index']);

        $room = new Room;
        $this->assertSame([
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
        ], $room->getFillable());
        $this->assertTrue($room->usesTimestamps());
        $this->assertSame('integer', $room->getCasts()['boss_hp']);
        $this->assertSame('integer', $room->getCasts()['wrong_attempts']);
        $this->assertSame('integer', $room->getCasts()['remaining_seconds']);
        $this->assertSame('datetime', $room->getCasts()['started_at']);
        $this->assertSame('datetime', $room->getCasts()['ends_at']);
        $this->assertSame('datetime', $room->getCasts()['finished_at']);

        $member = new RoomMember;
        $this->assertSame(['room_id', 'user_id', 'branch_code', 'joined_at'], $member->getFillable());
        $this->assertTrue($member->usesTimestamps());
        $this->assertSame('datetime', $member->getCasts()['joined_at']);
        $this->assertArrayNotHasKey('is_ready', $member->getCasts());

        $state = new RoomChallengeState;
        $this->assertSame([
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
        ], $state->getFillable());
        $this->assertTrue($state->usesTimestamps());
        $this->assertSame('integer', $state->getCasts()['attempts']);
        $this->assertSame('datetime', $state->getCasts()['hint_unlocked_at']);
        $this->assertSame('array', $state->getCasts()['branch_locks']);
        $this->assertSame('datetime', $state->getCasts()['unlocked_at']);
        $this->assertSame('datetime', $state->getCasts()['solved_at']);

        $message = new RoomMessage;
        $this->assertSame([
            'room_id',
            'user_id',
            'sender_name',
            'branch_code',
            'type',
            'body',
        ], $message->getFillable());
        $this->assertTrue($message->usesTimestamps());
        $this->assertSame('created_at', $message->getCreatedAtColumn());
        $this->assertNull($message->getUpdatedAtColumn());
        $this->assertSame('datetime', $message->getCasts()['created_at']);
    }

    public function test_relationship_methods_declare_strict_eloquent_return_types(): void
    {
        $expected = [
            [User::class, 'hostedRooms', HasMany::class],
            [User::class, 'roomMemberships', HasMany::class],
            [User::class, 'rooms', BelongsToMany::class],
            [Challenge::class, 'roomStates', HasMany::class],
            [Room::class, 'host', BelongsTo::class],
            [Room::class, 'members', HasMany::class],
            [Room::class, 'challengeStates', HasMany::class],
            [Room::class, 'messages', HasMany::class],
            [RoomMember::class, 'room', BelongsTo::class],
            [RoomMember::class, 'user', BelongsTo::class],
            [RoomChallengeState::class, 'room', BelongsTo::class],
            [RoomChallengeState::class, 'challenge', BelongsTo::class],
            [RoomChallengeState::class, 'solvedBy', BelongsTo::class],
            [RoomChallengeState::class, 'hintUnlockedBy', BelongsTo::class],
            [RoomMessage::class, 'room', BelongsTo::class],
            [RoomMessage::class, 'user', BelongsTo::class],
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
            'code' => 'BE-1',
            'correct_answer' => '',
            'intel_map' => null,
        ]);

        $this->assertArrayNotHasKey('correct_answer', $emptyIntelChallenge->toArray());
        $this->assertArrayNotHasKey('intel_map', $emptyIntelChallenge->toArray());

        $user = new User([
            'name' => 'Test User',
            'email' => 'test@hackmate.vn',
            'password' => 'secret123',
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
        ]);

        $this->assertNull($challenge->options);
        $this->assertNull($challenge->intel_map);
        $this->assertSame([], $challenge->prerequisite_codes);
        $this->assertNull($challenge->hint);

        $room = new Room([
            'host_id' => null,
            'remaining_seconds' => null,
            'started_at' => null,
            'ends_at' => null,
            'finished_at' => null,
        ]);

        $this->assertNull($room->host_id);
        $this->assertNull($room->remaining_seconds);
        $this->assertNull($room->started_at);
        $this->assertNull($room->ends_at);
        $this->assertNull($room->finished_at);

        $state = new RoomChallengeState([
            'unlocked_at' => null,
            'solved_by_user_id' => null,
            'solved_at' => null,
        ]);

        $this->assertNull($state->unlocked_at);
        $this->assertNull($state->solved_by_user_id);
        $this->assertNull($state->solved_at);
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
