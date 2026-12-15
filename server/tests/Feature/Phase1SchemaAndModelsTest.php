<?php

namespace Tests\Feature;

use App\Models\Challenge;
use App\Models\Room;
use App\Models\RoomChallengeState;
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

    public function test_schema_contains_exact_five_v1_business_tables_and_removes_cut_tables_and_columns(): void
    {
        $expectedColumns = [
            'users' => ['id', 'name', 'email', 'email_verified_at', 'password', 'remember_token', 'created_at', 'updated_at'],
            'challenges' => ['id', 'code', 'scenario_code', 'branch_code', 'order_index', 'title', 'topic', 'prompt', 'question_type', 'options', 'workspace_config', 'correct_answer', 'hint', 'prerequisite_codes', 'intel_map', 'created_at', 'updated_at'],
            'rooms' => ['id', 'host_id', 'join_code', 'team_name', 'scenario_code', 'status', 'boss_hp', 'wrong_attempts', 'remaining_seconds', 'started_at', 'ends_at', 'finished_at', 'created_at', 'updated_at'],
            'room_members' => ['id', 'room_id', 'user_id', 'branch_code', 'joined_at', 'created_at', 'updated_at'],
            'room_challenge_states' => ['id', 'room_id', 'challenge_id', 'status', 'attempts', 'hint_unlocked_at', 'hint_unlocked_by_user_id', 'branch_locks', 'unlocked_at', 'solved_by_user_id', 'solved_at', 'created_at', 'updated_at'],
            'room_messages' => ['id', 'room_id', 'user_id', 'sender_name', 'branch_code', 'type', 'body', 'created_at'],
        ];

        foreach ($expectedColumns as $table => $columns) {
            $this->assertTrue(Schema::hasTable($table), "Missing table {$table}");
            $this->assertTrue(Schema::hasColumns($table, $columns), "Missing columns on table {$table}");
            $this->assertEqualsCanonicalizing($columns, Schema::getColumnListing($table), "Unexpected columns on table {$table}");
        }

        $removedColumns = [
            'users' => ['preferred_role'],
            'challenges' => ['campaign_id', 'boss_phase', 'boss_damage'],
            'rooms' => ['campaign_id', 'boss_phase'],
            'room_members' => ['is_ready'],
        ];

        foreach ($removedColumns as $table => $columns) {
            foreach ($columns as $column) {
                $this->assertFalse(Schema::hasColumn($table, $column), "Removed column {$table}.{$column} should not exist");
            }
        }

        foreach (['campaigns', 'room_events', 'skills', 'skill_user', 'projects', 'project_skill', 'project_members', 'applications'] as $removedTable) {
            $this->assertFalse(Schema::hasTable($removedTable), "Removed table {$removedTable} should not exist");
        }
    }

    public function test_crud_and_bidirectional_eloquent_relationships_work_across_all_five_tables(): void
    {
        $host = User::create([
            'name' => 'Host Player',
            'email' => 'host@hackmate.vn',
            'password' => Hash::make('password'),
        ]);

        $teammate = User::create([
            'name' => 'Backend Player',
            'email' => 'mate@hackmate.vn',
            'password' => Hash::make('password'),
        ]);

        $ch1 = Challenge::create([
            'code' => 'FE-1',
            'branch_code' => 'frontend',
            'order_index' => 1,
            'title' => 'First Order',
            'topic' => 'CORS',
            'prompt' => 'Prompt 1',
            'question_type' => 'mcq',
            'options' => [['key' => 'A', 'label' => 'Option A']],
            'correct_answer' => 'A',
            'hint' => null,
            'prerequisite_codes' => [],
            'intel_map' => ['backend' => 'Clue for FE-1'],
        ]);

        $ch2 = Challenge::create([
            'code' => 'BE-1',
            'branch_code' => 'backend',
            'order_index' => 2,
            'title' => 'Second Order',
            'topic' => 'Bearer Auth',
            'prompt' => 'Prompt 2',
            'question_type' => 'text_flag',
            'options' => null,
            'correct_answer' => 'Authorization',
            'hint' => 'Hint 2',
            'prerequisite_codes' => [],
            'intel_map' => ['frontend' => 'Clue for BE-1'],
        ]);

        $room = Room::create([
            'host_id' => $host->id,
            'join_code' => 'HM-TEST1',
            'team_name' => 'Alpha',
        ]);
        $room->refresh();
        $this->assertSame('waiting', $room->status);
        $this->assertSame(100, $room->boss_hp);
        $this->assertSame(0, $room->wrong_attempts);

        $room->update([
            'status' => 'playing',
            'started_at' => now(),
            'ends_at' => now()->addSeconds(600),
        ]);

        $member1 = RoomMember::create([
            'room_id' => $room->id,
            'user_id' => $host->id,
            'branch_code' => 'frontend',
            'joined_at' => now(),
        ]);

        RoomMember::create([
            'room_id' => $room->id,
            'user_id' => $teammate->id,
            'branch_code' => 'backend',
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

        $this->assertSame($state->id, $ch1->roomStates->first()->id);
        $this->assertCount(0, $ch2->roomStates);

        $this->assertSame($room->id, $host->hostedRooms->first()->id);
        $this->assertSame($member1->id, $host->roomMemberships->first()->id);
        $pivotRoom = $host->rooms()->first();
        $this->assertNotNull($pivotRoom);
        $this->assertSame('frontend', $pivotRoom->pivot->branch_code);
        $this->assertNotNull($pivotRoom->pivot->joined_at);

        $this->assertSame($host->id, $room->host->id);
        $this->assertCount(2, $room->members);
        $this->assertCount(1, $room->challengeStates);

        $this->assertSame($room->id, $member1->room->id);
        $this->assertSame($host->id, $member1->user->id);
        $this->assertSame($room->id, $state->room->id);
        $this->assertSame($ch1->id, $state->challenge->id);
        $this->assertSame($host->id, $state->solvedBy->id);
    }

    public function test_mysql_unique_constraints_and_not_null_branch_code_behavior(): void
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

        // 1. UNIQUE users(email)
        $this->assertThrowsQueryException(fn () => User::create([
            'name' => 'U1 Dup',
            'email' => 'u1@hackmate.vn',
            'password' => Hash::make('password'),
        ]));

        $ch1 = Challenge::create([
            'code' => 'FE-1',
            'branch_code' => 'frontend',
            'order_index' => 1,
            'title' => 'FE 1',
            'topic' => 'CORS',
            'prompt' => 'Prompt',
            'question_type' => 'mcq',
            'correct_answer' => 'A',
        ]);

        // 2. UNIQUE challenges(code)
        $this->assertThrowsQueryException(fn () => Challenge::create([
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
            'host_id' => $u1->id,
            'join_code' => 'HM-UNIQ1',
            'team_name' => 'Team 1',
        ]);

        // 3. UNIQUE rooms(join_code)
        $this->assertThrowsQueryException(fn () => Room::create([
            'host_id' => $u2->id,
            'join_code' => 'HM-UNIQ1',
            'team_name' => 'Team 2',
        ]));

        // room_members.branch_code is NOT NULL
        $this->assertThrowsQueryException(fn () => RoomMember::create([
            'room_id' => $room->id,
            'user_id' => $u1->id,
            'branch_code' => null,
        ]));

        RoomMember::create([
            'room_id' => $room->id,
            'user_id' => $u1->id,
            'branch_code' => 'frontend',
        ]);

        // 4. UNIQUE room_members(room_id, user_id)
        $this->assertThrowsQueryException(fn () => RoomMember::create([
            'room_id' => $room->id,
            'user_id' => $u1->id,
            'branch_code' => 'backend',
        ]));

        // 5. UNIQUE room_members(room_id, branch_code)
        $this->assertThrowsQueryException(fn () => RoomMember::create([
            'room_id' => $room->id,
            'user_id' => $u3->id,
            'branch_code' => 'frontend',
        ]));

        // 6. UNIQUE room_challenge_states(room_id, challenge_id)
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

        $challenge = Challenge::create([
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
            'host_id' => $host->id,
            'join_code' => 'HM-FK01',
            'team_name' => 'FK Team',
        ]);
        RoomMember::create([
            'room_id' => $room->id,
            'user_id' => $host->id,
            'branch_code' => 'frontend',
        ]);
        RoomMember::create([
            'room_id' => $room->id,
            'user_id' => $solver->id,
            'branch_code' => 'backend',
        ]);
        $state = RoomChallengeState::create([
            'room_id' => $room->id,
            'challenge_id' => $challenge->id,
            'status' => 'solved',
            'solved_by_user_id' => $solver->id,
        ]);

        // Deleting solver cascades room_members(user_id) and sets NULL on solved_by_user_id
        $solverId = $solver->id;
        $solver->delete();
        $state->refresh();
        $this->assertNull($state->solved_by_user_id);
        $this->assertSame(0, RoomMember::where('user_id', $solverId)->count());

        // Deleting host preserves room with host_id = NULL (protects leaderboard history)
        $host->delete();
        $room->refresh();
        $this->assertNull($room->host_id);
        $this->assertDatabaseHas('rooms', ['id' => $room->id, 'join_code' => 'HM-FK01']);

        // Deleting room cascades to members and challenge states
        $roomId = $room->id;
        $room->delete();
        $this->assertSame(0, RoomMember::where('room_id', $roomId)->count());
        $this->assertSame(0, RoomChallengeState::where('room_id', $roomId)->count());

        // Deleting challenge cascades to room_challenge_states
        $room2 = Room::create([
            'host_id' => null,
            'join_code' => 'HM-FK02',
            'team_name' => 'FK Team 2',
        ]);
        RoomChallengeState::create([
            'room_id' => $room2->id,
            'challenge_id' => $challenge->id,
            'status' => 'unlocked',
        ]);
        $challengeId = $challenge->id;
        $challenge->delete();
        $this->assertSame(0, RoomChallengeState::where('challenge_id', $challengeId)->count());
    }

    public function test_mysql_rejects_empty_required_columns_and_malformed_data(): void
    {
        $user = User::create([
            'name' => 'Validator',
            'email' => 'validator@hackmate.vn',
            'password' => Hash::make('password'),
        ]);

        // Missing required NOT NULL fields
        $this->assertThrowsQueryException(fn () => Challenge::create([
            'code' => 'FE-NOANS',
            'branch_code' => 'frontend',
            'order_index' => 1,
            'title' => 'Missing Answer',
            'topic' => 'Test',
            'prompt' => 'Prompt',
            'question_type' => 'mcq',
        ]));

        $this->assertThrowsQueryException(fn () => Room::create([
            'host_id' => $user->id,
            'team_name' => 'No Join Code',
        ]));

        $room = Room::create([
            'host_id' => $user->id,
            'join_code' => 'HM-VALID',
            'team_name' => 'Valid Team',
        ]);

        $this->assertThrowsQueryException(fn () => RoomMember::create([
            'room_id' => $room->id,
            'user_id' => $user->id,
        ]));

        // Negative values into unsigned integer columns rejected
        $this->assertThrowsQueryException(fn () => Room::create([
            'host_id' => $user->id,
            'join_code' => 'HM-NEG1',
            'team_name' => 'Neg Team',
            'boss_hp' => -10,
        ]));

        $this->assertThrowsQueryException(fn () => Room::create([
            'host_id' => $user->id,
            'join_code' => 'HM-NEG2',
            'team_name' => 'Neg Rem',
            'remaining_seconds' => -1,
        ]));

        // Over-length VARCHAR strings rejected under strict SQL mode
        $this->assertThrowsQueryException(fn () => Room::create([
            'host_id' => $user->id,
            'join_code' => 'HM-TOO-LONG-CODE',
            'team_name' => 'Long Code',
        ]));

        // Malformed raw JSON into JSON column rejected by MySQL
        $this->assertThrowsQueryException(fn () => DB::statement(
            "INSERT INTO challenges (code, branch_code, order_index, title, topic, prompt, question_type, correct_answer, intel_map, created_at, updated_at) VALUES ('FE-BADJSON', 'frontend', 3, 'Bad JSON', 'Test', 'Prompt', 'mcq', 'A', 'not-json{', NOW(), NOW())"
        ));

        // Non-existent foreign keys rejected
        $this->assertThrowsQueryException(fn () => Room::create([
            'host_id' => 999999,
            'join_code' => 'HM-BADFK',
            'team_name' => 'Bad FK',
        ]));

        $this->assertThrowsQueryException(fn () => RoomMember::create([
            'room_id' => 999999,
            'user_id' => $user->id,
            'branch_code' => 'frontend',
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
        $room = Room::create([
            'host_id' => $host->id,
            'join_code' => 'HM-TZ01',
            'team_name' => 'TZ Team',
        ]);

        // Insert via SQL DEFAULT CURRENT_TIMESTAMP and verify Eloquent reads it in +07:00 without 7h drift
        DB::insert(
            "INSERT INTO room_members (room_id, user_id, branch_code) VALUES (?, ?, 'frontend')",
            [$room->id, $host->id]
        );
        $member = RoomMember::where('room_id', $room->id)->first();
        $this->assertNotNull($member);
        $this->assertLessThanOrEqual(2, abs(now()->diffInSeconds($member->joined_at, false)));
    }

    public function test_indexes_match_queries_in_mysql_information_schema(): void
    {
        $rows = DB::select(
            'SELECT TABLE_NAME, INDEX_NAME, SEQ_IN_INDEX, COLUMN_NAME
             FROM information_schema.STATISTICS
             WHERE TABLE_SCHEMA = DATABASE()
               AND TABLE_NAME IN (?, ?, ?, ?)
             ORDER BY TABLE_NAME, INDEX_NAME, SEQ_IN_INDEX',
            ['challenges', 'rooms', 'room_challenge_states', 'room_messages']
        );

        $indexesByTable = [];
        foreach ($rows as $row) {
            $indexesByTable[$row->TABLE_NAME][$row->INDEX_NAME][] = $row->COLUMN_NAME;
        }

        $this->assertContains(['code'], array_values($indexesByTable['challenges'] ?? []));
        $this->assertContains(['branch_code'], array_values($indexesByTable['challenges'] ?? []));
        $this->assertContains(['order_index'], array_values($indexesByTable['challenges'] ?? []));

        $this->assertContains(
            ['status', 'remaining_seconds', 'wrong_attempts'],
            array_values($indexesByTable['rooms'] ?? [])
        );
        $this->assertArrayNotHasKey('rooms_status_index', $indexesByTable['rooms'] ?? []);
        $this->assertArrayNotHasKey('rooms_remaining_seconds_index', $indexesByTable['rooms'] ?? []);

        $this->assertContains(['status'], array_values($indexesByTable['room_challenge_states'] ?? []));
        $this->assertContains(['room_id', 'id'], array_values($indexesByTable['room_messages'] ?? []));
    }

    public function test_leaderboard_query_uses_composite_index_in_mysql_explain(): void
    {
        $host = User::create([
            'name' => 'Explain Host',
            'email' => 'explain@hackmate.vn',
            'password' => Hash::make('password'),
        ]);

        for ($i = 1; $i <= 30; $i++) {
            $status = match (true) {
                $i <= 6 => 'victory',
                $i <= 14 => 'playing',
                $i <= 22 => 'waiting',
                default => 'failed',
            };

            Room::create([
                'host_id' => $host->id,
                'join_code' => sprintf('HM-EXP%02d', $i),
                'team_name' => "Team {$i}",
                'status' => $status,
                'boss_hp' => $status === 'victory' ? 0 : 100,
                'wrong_attempts' => $i % 3,
                'remaining_seconds' => $status === 'victory' ? 200 + ($i * 15) : null,
            ]);
        }

        DB::statement('ANALYZE TABLE rooms');

        $plan = DB::select(
            "EXPLAIN SELECT id, join_code, team_name, remaining_seconds, wrong_attempts
             FROM rooms
             WHERE status = 'victory'
             ORDER BY remaining_seconds DESC, wrong_attempts ASC
             LIMIT 10"
        );

        $this->assertNotEmpty($plan);
        $this->assertStringContainsString(
            'rooms_status_remaining_seconds_wrong_attempts_index',
            (string) ($plan[0]->possible_keys ?? '')
        );
        $this->assertSame(
            'rooms_status_remaining_seconds_wrong_attempts_index',
            $plan[0]->key ?? null
        );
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
