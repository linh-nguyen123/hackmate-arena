<?php

namespace Tests\Feature;

use App\Models\Campaign;
use App\Models\Challenge;
use App\Models\Room;
use App\Models\RoomChallengeState;
use App\Models\RoomEvent;
use App\Models\RoomMember;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class Phase1SchemaAndModelsTest extends TestCase
{
    use RefreshDatabase;

    public function test_schema_contains_exact_seven_v1_business_tables_and_removes_legacy_tables(): void
    {
        $expectedColumns = [
            'users' => ['id', 'name', 'email', 'email_verified_at', 'password', 'preferred_role', 'remember_token', 'created_at', 'updated_at'],
            'campaigns' => ['id', 'title', 'slug', 'description', 'difficulty', 'required_players', 'branches', 'time_limit_seconds', 'wrong_penalty_seconds', 'boss_name', 'boss_max_hp', 'created_at', 'updated_at'],
            'challenges' => ['id', 'campaign_id', 'code', 'branch_code', 'order_index', 'title', 'topic', 'prompt', 'question_type', 'options', 'correct_answer', 'hint', 'prerequisite_codes', 'intel_map', 'boss_phase', 'boss_damage', 'created_at', 'updated_at'],
            'rooms' => ['id', 'campaign_id', 'host_id', 'join_code', 'team_name', 'status', 'boss_hp', 'boss_phase', 'wrong_attempts', 'remaining_seconds', 'started_at', 'ends_at', 'finished_at', 'created_at', 'updated_at'],
            'room_members' => ['id', 'room_id', 'user_id', 'branch_code', 'is_ready', 'joined_at', 'created_at', 'updated_at'],
            'room_challenge_states' => ['id', 'room_id', 'challenge_id', 'status', 'attempts', 'unlocked_at', 'solved_by_user_id', 'solved_at', 'created_at', 'updated_at'],
            'room_events' => ['id', 'room_id', 'user_id', 'type', 'message', 'meta', 'created_at'],
        ];

        foreach ($expectedColumns as $table => $columns) {
            $this->assertTrue(Schema::hasTable($table), "Missing table {$table}");
            $this->assertTrue(Schema::hasColumns($table, $columns), "Missing columns on table {$table}");
        }

        foreach (['skills', 'skill_user', 'projects', 'project_skill', 'project_members', 'applications'] as $legacyTable) {
            $this->assertFalse(Schema::hasTable($legacyTable), "Legacy table {$legacyTable} should not exist");
        }
    }

    public function test_crud_and_bidirectional_eloquent_relationships_work_across_all_seven_tables(): void
    {
        $host = User::create([
            'name' => 'Host Player',
            'email' => 'host@hackmate.vn',
            'password' => Hash::make('password'),
            'preferred_role' => 'frontend',
        ]);

        $teammate = User::create([
            'name' => 'Backend Player',
            'email' => 'mate@hackmate.vn',
            'password' => Hash::make('password'),
            'preferred_role' => 'backend',
        ]);

        $campaign = Campaign::create([
            'title' => 'Test Campaign',
            'slug' => 'test-campaign',
            'description' => 'Mo ta test',
            'difficulty' => 'medium',
            'required_players' => 2,
            'branches' => ['frontend', 'backend'],
            'time_limit_seconds' => 600,
            'wrong_penalty_seconds' => 30,
            'boss_name' => 'Test Boss',
            'boss_max_hp' => 500,
        ]);

        $ch2 = Challenge::create([
            'campaign_id' => $campaign->id,
            'code' => 'BE-1',
            'branch_code' => 'backend',
            'order_index' => 2,
            'title' => 'Second Order',
            'topic' => 'API',
            'prompt' => 'Prompt 2',
            'question_type' => 'text_flag',
            'options' => null,
            'correct_answer' => 'FLAG-2',
            'hint' => 'Hint 2',
            'prerequisite_codes' => ['FE-1'],
            'intel_map' => ['frontend' => 'Clue for FE'],
            'boss_phase' => null,
            'boss_damage' => 0,
        ]);

        $ch1 = Challenge::create([
            'campaign_id' => $campaign->id,
            'code' => 'FE-1',
            'branch_code' => 'frontend',
            'order_index' => 1,
            'title' => 'First Order',
            'topic' => 'UI',
            'prompt' => 'Prompt 1',
            'question_type' => 'mcq',
            'options' => [['key' => 'A', 'label' => 'Option A']],
            'correct_answer' => 'A',
            'hint' => null,
            'prerequisite_codes' => [],
            'intel_map' => null,
            'boss_phase' => null,
            'boss_damage' => 0,
        ]);

        $room = Room::create([
            'campaign_id' => $campaign->id,
            'host_id' => $host->id,
            'join_code' => 'HM-TEST1',
            'team_name' => 'Alpha',
            'status' => 'playing',
            'boss_hp' => 500,
            'boss_phase' => 0,
            'wrong_attempts' => 0,
            'remaining_seconds' => null,
            'started_at' => now(),
            'ends_at' => now()->addSeconds(600),
            'finished_at' => null,
        ]);

        $member1 = RoomMember::create([
            'room_id' => $room->id,
            'user_id' => $host->id,
            'branch_code' => 'frontend',
            'is_ready' => true,
            'joined_at' => now(),
        ]);

        RoomMember::create([
            'room_id' => $room->id,
            'user_id' => $teammate->id,
            'branch_code' => 'backend',
            'is_ready' => true,
            'joined_at' => now(),
        ]);

        $state = RoomChallengeState::create([
            'room_id' => $room->id,
            'challenge_id' => $ch1->id,
            'status' => 'solved',
            'attempts' => 1,
            'unlocked_at' => now()->subMinutes(2),
            'solved_by_user_id' => $host->id,
            'solved_at' => now(),
        ]);

        $userEvent = RoomEvent::create([
            'room_id' => $room->id,
            'user_id' => $teammate->id,
            'type' => 'chat',
            'message' => 'Hello team',
            'meta' => ['channel' => 'war-room'],
            'created_at' => now(),
        ]);

        $systemEvent = RoomEvent::create([
            'room_id' => $room->id,
            'user_id' => null,
            'type' => 'system',
            'message' => 'Started',
            'meta' => null,
            'created_at' => now(),
        ]);

        $this->assertSame(['FE-1', 'BE-1'], $campaign->challenges->pluck('code')->all());
        $this->assertSame($room->id, $campaign->rooms->first()->id);
        $this->assertSame($campaign->id, $ch2->campaign->id);
        $this->assertSame($state->id, $ch1->roomStates->first()->id);

        $this->assertSame($room->id, $host->hostedRooms->first()->id);
        $this->assertSame($member1->id, $host->roomMemberships->first()->id);
        $pivotRoom = $host->rooms()->first();
        $this->assertNotNull($pivotRoom);
        $this->assertSame('frontend', $pivotRoom->pivot->branch_code);
        $this->assertSame(1, (int) $pivotRoom->pivot->is_ready);
        $this->assertNotNull($pivotRoom->pivot->joined_at);

        $this->assertSame($campaign->id, $room->campaign->id);
        $this->assertSame($host->id, $room->host->id);
        $this->assertCount(2, $room->members);
        $this->assertCount(1, $room->challengeStates);
        $this->assertCount(2, $room->events);

        $this->assertSame($room->id, $member1->room->id);
        $this->assertSame($host->id, $member1->user->id);
        $this->assertSame($room->id, $state->room->id);
        $this->assertSame($ch1->id, $state->challenge->id);
        $this->assertSame($host->id, $state->solvedBy->id);
        $this->assertSame($room->id, $userEvent->room->id);
        $this->assertSame($teammate->id, $userEvent->user->id);
        $this->assertNull($systemEvent->user);
    }

    public function test_mysql_unique_constraints_and_nullable_branch_code_behavior(): void
    {
        $u1 = User::create([
            'name' => 'U1',
            'email' => 'u1@hackmate.vn',
            'password' => Hash::make('password'),
        ]);
        $u2 = User::create([
            'name' => 'U2',
            'email' => 'u2@hackmate.vn',
            'password' => Hash::make('password'),
        ]);
        $u3 = User::create([
            'name' => 'U3',
            'email' => 'u3@hackmate.vn',
            'password' => Hash::make('password'),
        ]);

        // Duplicate email rejected
        $this->assertThrowsQueryException(fn () => User::create([
            'name' => 'U1 Dup',
            'email' => 'u1@hackmate.vn',
            'password' => Hash::make('password'),
        ]));

        $c1 = Campaign::create([
            'title' => 'C1',
            'slug' => 'c1-slug',
            'description' => 'Desc',
            'branches' => ['frontend', 'backend'],
            'boss_name' => 'Boss 1',
        ]);
        $c2 = Campaign::create([
            'title' => 'C2',
            'slug' => 'c2-slug',
            'description' => 'Desc',
            'branches' => ['frontend', 'backend'],
            'boss_name' => 'Boss 2',
        ]);

        // Duplicate campaign slug rejected
        $this->assertThrowsQueryException(fn () => Campaign::create([
            'title' => 'C1 Dup',
            'slug' => 'c1-slug',
            'description' => 'Desc',
            'branches' => ['frontend'],
            'boss_name' => 'Boss',
        ]));

        $ch1 = Challenge::create([
            'campaign_id' => $c1->id,
            'code' => 'FE-1',
            'branch_code' => 'frontend',
            'order_index' => 1,
            'title' => 'FE 1',
            'topic' => 'CORS',
            'prompt' => 'Prompt',
            'question_type' => 'mcq',
            'correct_answer' => 'A',
        ]);

        // Same code in another campaign is valid
        $chOtherCampaign = Challenge::create([
            'campaign_id' => $c2->id,
            'code' => 'FE-1',
            'branch_code' => 'frontend',
            'order_index' => 1,
            'title' => 'FE 1 in C2',
            'topic' => 'CORS',
            'prompt' => 'Prompt',
            'question_type' => 'mcq',
            'correct_answer' => 'A',
        ]);
        $this->assertNotSame($ch1->id, $chOtherCampaign->id);

        // Duplicate (campaign_id, code) rejected
        $this->assertThrowsQueryException(fn () => Challenge::create([
            'campaign_id' => $c1->id,
            'code' => 'FE-1',
            'branch_code' => 'frontend',
            'order_index' => 2,
            'title' => 'Dup',
            'topic' => 'CORS',
            'prompt' => 'Prompt',
            'question_type' => 'mcq',
            'correct_answer' => 'A',
        ]));

        $room = Room::create([
            'campaign_id' => $c1->id,
            'host_id' => $u1->id,
            'join_code' => 'HM-UNIQ1',
            'team_name' => 'Team 1',
            'boss_hp' => 500,
        ]);

        // Duplicate join_code rejected
        $this->assertThrowsQueryException(fn () => Room::create([
            'campaign_id' => $c1->id,
            'host_id' => $u2->id,
            'join_code' => 'HM-UNIQ1',
            'team_name' => 'Team 2',
            'boss_hp' => 500,
        ]));

        // Multiple NULL branch_code rows in the same room are allowed in MySQL 8.4
        RoomMember::create(['room_id' => $room->id, 'user_id' => $u1->id, 'branch_code' => null]);
        RoomMember::create(['room_id' => $room->id, 'user_id' => $u2->id, 'branch_code' => null]);
        $this->assertSame(2, RoomMember::where('room_id', $room->id)->whereNull('branch_code')->count());

        // Duplicate (room_id, user_id) rejected
        $this->assertThrowsQueryException(fn () => RoomMember::create([
            'room_id' => $room->id,
            'user_id' => $u1->id,
            'branch_code' => 'frontend',
        ]));

        // Duplicate non-null (room_id, branch_code) rejected
        RoomMember::where('room_id', $room->id)->where('user_id', $u1->id)->update(['branch_code' => 'frontend']);
        $this->assertThrowsQueryException(fn () => RoomMember::create([
            'room_id' => $room->id,
            'user_id' => $u3->id,
            'branch_code' => 'frontend',
        ]));

        // Duplicate (room_id, challenge_id) rejected
        RoomChallengeState::create([
            'room_id' => $room->id,
            'challenge_id' => $ch1->id,
            'status' => 'unlocked',
        ]);
        $this->assertThrowsQueryException(fn () => RoomChallengeState::create([
            'room_id' => $room->id,
            'challenge_id' => $ch1->id,
            'status' => 'solved',
        ]));
    }

    public function test_foreign_key_cascade_and_set_null_behaviors(): void
    {
        $solver = User::create([
            'name' => 'Solver',
            'email' => 'solver@hackmate.vn',
            'password' => Hash::make('password'),
        ]);
        $host = User::create([
            'name' => 'Host',
            'email' => 'host2@hackmate.vn',
            'password' => Hash::make('password'),
        ]);

        $campaign = Campaign::create([
            'title' => 'FK Campaign',
            'slug' => 'fk-campaign',
            'description' => 'Desc',
            'branches' => ['frontend'],
            'boss_name' => 'Boss',
        ]);
        $challenge = Challenge::create([
            'campaign_id' => $campaign->id,
            'code' => 'FE-1',
            'branch_code' => 'frontend',
            'order_index' => 1,
            'title' => 'FE 1',
            'topic' => 'Test',
            'prompt' => 'Prompt',
            'question_type' => 'mcq',
            'correct_answer' => 'A',
        ]);
        $room = Room::create([
            'campaign_id' => $campaign->id,
            'host_id' => $host->id,
            'join_code' => 'HM-FK01',
            'team_name' => 'FK Team',
            'boss_hp' => 500,
        ]);
        RoomMember::create(['room_id' => $room->id, 'user_id' => $host->id, 'branch_code' => 'frontend']);
        $state = RoomChallengeState::create([
            'room_id' => $room->id,
            'challenge_id' => $challenge->id,
            'status' => 'solved',
            'solved_by_user_id' => $solver->id,
        ]);
        $event = RoomEvent::create([
            'room_id' => $room->id,
            'user_id' => $solver->id,
            'type' => 'solve',
            'message' => 'Solved FE-1',
        ]);

        // Deleting solver preserves state and event with NULL user references
        $solver->delete();
        $state->refresh();
        $event->refresh();
        $this->assertNull($state->solved_by_user_id);
        $this->assertNull($event->user_id);

        // Deleting host preserves room with host_id = NULL (protects leaderboard history)
        $host2 = User::create([
            'name' => 'Next Host',
            'email' => 'host3@hackmate.vn',
            'password' => Hash::make('password'),
        ]);
        $host->delete();
        $room->refresh();
        $this->assertNull($room->host_id);
        $this->assertDatabaseHas('rooms', ['id' => $room->id, 'join_code' => 'HM-FK01']);

        // Deleting room cascades to members, states, and events
        $roomId = $room->id;
        $room->delete();
        $this->assertSame(0, RoomMember::where('room_id', $roomId)->count());
        $this->assertSame(0, RoomChallengeState::where('room_id', $roomId)->count());
        $this->assertSame(0, RoomEvent::where('room_id', $roomId)->count());

        // Recreate room to verify deleting campaign cascades to challenges and rooms
        $room2 = Room::create([
            'campaign_id' => $campaign->id,
            'host_id' => $host2->id,
            'join_code' => 'HM-FK02',
            'team_name' => 'FK Team 2',
            'boss_hp' => 500,
        ]);
        $campaignId = $campaign->id;
        $campaign->delete();
        $this->assertSame(0, Challenge::where('campaign_id', $campaignId)->count());
        $this->assertSame(0, Room::where('id', $room2->id)->count());
    }

    public function test_mysql_rejects_empty_required_columns_and_malformed_data(): void
    {
        $user = User::create([
            'name' => 'Validator',
            'email' => 'validator@hackmate.vn',
            'password' => Hash::make('password'),
            'preferred_role' => null,
        ]);
        $this->assertNull($user->preferred_role);

        $campaign = Campaign::create([
            'title' => 'Valid Campaign',
            'slug' => 'valid-campaign',
            'description' => 'Valid description',
            'branches' => ['frontend'],
            'boss_name' => 'Valid Boss',
        ]);

        // Missing/null required NOT NULL fields
        $this->assertThrowsQueryException(fn () => Campaign::create([
            'slug' => 'missing-title',
            'description' => 'Desc',
            'branches' => ['frontend'],
            'boss_name' => 'Boss',
        ]));

        $this->assertThrowsQueryException(fn () => Campaign::create([
            'title' => 'Missing Slug',
            'description' => 'Desc',
            'branches' => ['frontend'],
            'boss_name' => 'Boss',
        ]));

        $this->assertThrowsQueryException(fn () => Campaign::create([
            'title' => 'Null Branches',
            'slug' => 'null-branches',
            'description' => 'Desc',
            'branches' => null,
            'boss_name' => 'Boss',
        ]));

        $this->assertThrowsQueryException(fn () => Challenge::create([
            'campaign_id' => $campaign->id,
            'code' => 'FE-NOANS',
            'branch_code' => 'frontend',
            'order_index' => 1,
            'title' => 'Missing Answer',
            'topic' => 'Test',
            'prompt' => 'Prompt',
            'question_type' => 'mcq',
        ]));

        $this->assertThrowsQueryException(fn () => Room::create([
            'campaign_id' => $campaign->id,
            'host_id' => $user->id,
            'team_name' => 'No Join Code',
            'boss_hp' => 500,
        ]));

        $room = Room::create([
            'campaign_id' => $campaign->id,
            'host_id' => $user->id,
            'join_code' => 'HM-VALID',
            'team_name' => 'Valid Team',
            'boss_hp' => 500,
        ]);

        $this->assertThrowsQueryException(fn () => RoomEvent::create([
            'room_id' => $room->id,
            'type' => 'system',
        ]));

        // Negative values into unsigned integer columns rejected
        $this->assertThrowsQueryException(fn () => Campaign::create([
            'title' => 'Neg HP',
            'slug' => 'neg-hp',
            'description' => 'Desc',
            'branches' => ['frontend'],
            'boss_name' => 'Boss',
            'boss_max_hp' => -1,
        ]));

        $this->assertThrowsQueryException(fn () => Room::create([
            'campaign_id' => $campaign->id,
            'host_id' => $user->id,
            'join_code' => 'HM-NEG1',
            'team_name' => 'Neg Team',
            'boss_hp' => -10,
        ]));

        $this->assertThrowsQueryException(fn () => Room::create([
            'campaign_id' => $campaign->id,
            'host_id' => $user->id,
            'join_code' => 'HM-NEG2',
            'team_name' => 'Neg Rem',
            'boss_hp' => 100,
            'remaining_seconds' => -1,
        ]));

        $this->assertThrowsQueryException(fn () => Challenge::create([
            'campaign_id' => $campaign->id,
            'code' => 'FE-NEG',
            'branch_code' => 'frontend',
            'order_index' => 2,
            'title' => 'Neg Damage',
            'topic' => 'Test',
            'prompt' => 'Prompt',
            'question_type' => 'mcq',
            'correct_answer' => 'A',
            'boss_damage' => -5,
        ]));

        // Over-length VARCHAR strings rejected under strict SQL mode
        $this->assertThrowsQueryException(fn () => Room::create([
            'campaign_id' => $campaign->id,
            'host_id' => $user->id,
            'join_code' => 'HM-TOO-LONG-CODE',
            'team_name' => 'Long Code',
            'boss_hp' => 500,
        ]));

        $this->assertThrowsQueryException(fn () => User::create([
            'name' => 'Long Role',
            'email' => 'longrole@hackmate.vn',
            'password' => Hash::make('password'),
            'preferred_role' => str_repeat('x', 31),
        ]));

        // Malformed raw JSON into JSON column rejected by MySQL
        $this->assertThrowsQueryException(fn () => DB::statement(
            "INSERT INTO challenges (campaign_id, code, branch_code, order_index, title, topic, prompt, question_type, correct_answer, intel_map, created_at, updated_at) VALUES (?, 'FE-BADJSON', 'frontend', 3, 'Bad JSON', 'Test', 'Prompt', 'mcq', 'A', 'not-json{', NOW(), NOW())",
            [$campaign->id]
        ));

        // Non-existent foreign keys rejected
        $this->assertThrowsQueryException(fn () => Room::create([
            'campaign_id' => 999999,
            'host_id' => $user->id,
            'join_code' => 'HM-BADFK',
            'team_name' => 'Bad FK',
            'boss_hp' => 500,
        ]));

        $this->assertThrowsQueryException(fn () => RoomEvent::create([
            'room_id' => 999999,
            'type' => 'system',
            'message' => 'Missing room',
        ]));
    }

    public function test_mysql_and_laravel_timezones_are_synchronized_to_plus_seven(): void
    {
        $this->assertSame('Asia/Ho_Chi_Minh', config('app.timezone'));

        $session = DB::selectOne('SELECT @@session.time_zone AS tz, NOW() AS db_now');
        $this->assertSame('+07:00', $session->tz);

        $phpNow = now();
        $dbNow = Carbon::parse($session->db_now);
        $this->assertLessThanOrEqual(2, abs($phpNow->diffInSeconds($dbNow, false)));

        $host = User::create([
            'name' => 'TZ User',
            'email' => 'tz@hackmate.vn',
            'password' => Hash::make('password'),
        ]);
        $campaign = Campaign::create([
            'title' => 'TZ Campaign',
            'slug' => 'tz-campaign',
            'description' => 'Desc',
            'branches' => ['frontend'],
            'boss_name' => 'Boss',
        ]);
        $room = Room::create([
            'campaign_id' => $campaign->id,
            'host_id' => $host->id,
            'join_code' => 'HM-TZ01',
            'team_name' => 'TZ Team',
            'boss_hp' => 500,
        ]);

        // Insert via SQL DEFAULT CURRENT_TIMESTAMP and verify Eloquent reads it in +07:00 without 7h drift
        DB::insert(
            "INSERT INTO room_events (room_id, user_id, type, message) VALUES (?, ?, 'system', 'TZ Check')",
            [$room->id, $host->id]
        );
        $event = RoomEvent::where('room_id', $room->id)->first();
        $this->assertNotNull($event);
        $this->assertLessThanOrEqual(2, abs(now()->diffInSeconds($event->created_at, false)));
    }

    public function test_composite_indexes_match_hot_queries_in_mysql_information_schema(): void
    {
        $rows = DB::select(
            'SELECT TABLE_NAME, INDEX_NAME, SEQ_IN_INDEX, COLUMN_NAME
             FROM information_schema.STATISTICS
             WHERE TABLE_SCHEMA = DATABASE()
               AND TABLE_NAME IN (?, ?, ?)
             ORDER BY TABLE_NAME, INDEX_NAME, SEQ_IN_INDEX',
            ['challenges', 'rooms', 'room_events']
        );

        $indexesByTable = [];
        foreach ($rows as $row) {
            $indexesByTable[$row->TABLE_NAME][$row->INDEX_NAME][] = $row->COLUMN_NAME;
        }

        $this->assertContains(
            ['campaign_id', 'order_index'],
            array_values($indexesByTable['challenges'] ?? [])
        );

        $this->assertContains(
            ['status', 'remaining_seconds', 'wrong_attempts'],
            array_values($indexesByTable['rooms'] ?? [])
        );
        $this->assertArrayNotHasKey('rooms_status_index', $indexesByTable['rooms'] ?? []);
        $this->assertArrayNotHasKey('rooms_remaining_seconds_index', $indexesByTable['rooms'] ?? []);

        $this->assertContains(
            ['room_id', 'created_at'],
            array_values($indexesByTable['room_events'] ?? [])
        );
        $this->assertArrayNotHasKey('room_events_created_at_index', $indexesByTable['room_events'] ?? []);
    }

    private function assertThrowsQueryException(callable $callback): void
    {
        try {
            $callback();
            $this->fail('Expected QueryException was not thrown.');
        } catch (QueryException $e) {
            $this->assertNotEmpty($e->getMessage());
        }
    }
}
