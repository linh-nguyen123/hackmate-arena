<?php

namespace Tests\Feature;

use App\Models\Challenge;
use App\Models\Room;
use App\Models\RoomChallengeState;
use App\Models\RoomMember;
use App\Models\User;
use Database\Seeders\ChallengeSeeder;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\RoomSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class Phase1SeedersTest extends TestCase
{
    use RefreshDatabase;

    public function test_room_seeder_safely_noops_when_database_is_empty(): void
    {
        $this->seed(RoomSeeder::class);

        $this->assertSame(0, Room::count());
        $this->assertSame(0, RoomMember::count());
        $this->assertSame(0, RoomChallengeState::count());
    }

    public function test_database_seeder_is_idempotent_and_populates_expected_counts(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(4, User::count());
        $this->assertSame(24, Challenge::count());
        $this->assertSame(2, Room::count());
        $this->assertSame(4, RoomMember::count());
        $this->assertSame(8, RoomChallengeState::count());
    }

    public function test_user_seeder_creates_four_accounts_with_valid_password(): void
    {
        $this->seed(DatabaseSeeder::class);

        $expectedUsers = [
            'fe@hackmate.vn' => 'Nguyễn Minh Khôi',
            'be@hackmate.vn' => 'Lê Quang Huy',
            'anh.pham@hackmate.vn' => 'Phạm Ngọc Ánh',
            'nam.vo@hackmate.vn' => 'Võ Hoàng Nam',
        ];

        foreach ($expectedUsers as $email => $expectedName) {
            $user = User::where('email', $email)->first();
            $this->assertNotNull($user, "Missing seeded user {$email}");
            $this->assertSame($expectedName, $user->name);
            $this->assertTrue(Hash::check('password', $user->password));
        }
    }

    public function test_challenge_seeder_enforces_six_scenarios_four_sequential_layers_and_asymmetric_intel(): void
    {
        $this->seed(DatabaseSeeder::class);

        $challenges = Challenge::query()->orderBy('scenario_code')->orderBy('order_index')->get();
        $this->assertCount(24, $challenges);

        $byScenario = $challenges->groupBy('scenario_code');
        $this->assertCount(6, $byScenario);
        $this->assertEqualsCanonicalizing(array_keys(Room::SCENARIO_TITLES), $byScenario->keys()->all());

        $branches = ['frontend', 'backend'];

        foreach ($byScenario as $scenarioCode => $scenarioChallenges) {
            $this->assertCount(4, $scenarioChallenges, "Scenario {$scenarioCode} must have 4 layers");
            $this->assertSame([1, 2, 3, 4], $scenarioChallenges->pluck('order_index')->all());
            $this->assertSame(['frontend', 'backend', 'frontend', 'boss'], $scenarioChallenges->pluck('branch_code')->all());
            $this->assertSame(
                ['mcq', 'cipher_decode', 'multi_field', 'dual_key_boss'],
                $scenarioChallenges->pluck('question_type')->all()
            );

            $codes = $scenarioChallenges->pluck('code')->all();

            // Strict sequential prerequisites: [] -> [L1] -> [L2] -> [L3]
            $this->assertSame([], $scenarioChallenges[0]->prerequisite_codes);
            $this->assertSame([$codes[0]], $scenarioChallenges[1]->prerequisite_codes);
            $this->assertSame([$codes[1]], $scenarioChallenges[2]->prerequisite_codes);
            $this->assertSame([$codes[2]], $scenarioChallenges[3]->prerequisite_codes);

            foreach ($scenarioChallenges as $challenge) {
                $this->assertContains($challenge->question_type, ['mcq', 'cipher_decode', 'multi_field', 'dual_key_boss']);
                $this->assertNotEmpty(trim((string) $challenge->hint), "{$challenge->code} missing hint");
                $this->assertIsArray($challenge->workspace_config);
                $this->assertNotEmpty($challenge->workspace_config);

                if ($challenge->question_type === 'mcq') {
                    $this->assertIsArray($challenge->options);
                    $this->assertCount(4, $challenge->options);
                    $keys = array_column($challenge->options, 'key');
                    $this->assertContains($challenge->correct_answer, $keys);
                } else {
                    $this->assertNull($challenge->options);
                    $this->assertNotSame('', trim($challenge->correct_answer));
                }

                // Serialization must never expose answers or intel_map
                $serialized = $challenge->toArray();
                $this->assertArrayNotHasKey('correct_answer', $serialized);
                $this->assertArrayNotHasKey('intel_map', $serialized);

                $intelMap = $challenge->intel_map;
                $this->assertIsArray($intelMap);
                $this->assertNotEmpty($intelMap);

                foreach ($intelMap as $holderBranch => $clue) {
                    $this->assertContains($holderBranch, $branches);
                    $this->assertIsArray($clue);
                    $this->assertNotEmpty($clue['kind'] ?? null);
                    $this->assertNotEmpty($clue['title'] ?? null);
                }

                $rawIntelJson = json_encode($intelMap, JSON_UNESCAPED_UNICODE);
                $this->assertIsString($rawIntelJson);

                if ($challenge->branch_code === 'boss') {
                    $this->assertArrayHasKey('frontend', $intelMap);
                    $this->assertArrayHasKey('backend', $intelMap);

                    $shards = json_decode($challenge->correct_answer, true);
                    $this->assertIsArray($shards);
                    $this->assertNotEmpty($shards['frontend'] ?? null);
                    $this->assertNotEmpty($shards['backend'] ?? null);

                    // Neither shard answer nor ciphertext may leak inside intel_map
                    $this->assertStringNotContainsString($shards['frontend'], $rawIntelJson);
                    $this->assertStringNotContainsString($shards['backend'], $rawIntelJson);

                    // Frontend holds Backend's rule, Backend holds Frontend's rule
                    $this->assertSame('boss_rule', $intelMap['frontend']['kind']);
                    $this->assertSame('backend', $intelMap['frontend']['target_branch']);
                    $this->assertSame('boss_rule', $intelMap['backend']['kind']);
                    $this->assertSame('frontend', $intelMap['backend']['target_branch']);
                } else {
                    $expectedHolder = $challenge->branch_code === 'frontend' ? 'backend' : 'frontend';
                    $this->assertSame([$expectedHolder], array_keys($intelMap), "{$challenge->code} must store intel ONLY on {$expectedHolder}");

                    if ($challenge->question_type === 'cipher_decode') {
                        $this->assertSame('cipher_rule', $intelMap[$expectedHolder]['kind']);
                        $this->assertStringNotContainsString($challenge->correct_answer, $rawIntelJson);
                    } elseif ($challenge->question_type === 'mcq') {
                        $this->assertSame('log_inspector', $intelMap[$expectedHolder]['kind']);
                        $this->assertGreaterThanOrEqual(7, count($intelMap[$expectedHolder]['lines'] ?? []));
                    } elseif ($challenge->question_type === 'multi_field') {
                        $this->assertSame('matrix_table', $intelMap[$expectedHolder]['kind']);
                        $this->assertGreaterThanOrEqual(6, count($intelMap[$expectedHolder]['rows'] ?? []));
                    }
                }
            }
        }
    }

    public function test_room_seeder_creates_consistent_victory_rooms_for_leaderboard(): void
    {
        $this->seed(DatabaseSeeder::class);

        $rooms = Room::with(['members', 'challengeStates.challenge'])
            ->orderBy('join_code')
            ->get();

        $this->assertCount(2, $rooms);
        $this->assertSame(['HM-V001', 'HM-V002'], $rooms->pluck('join_code')->all());
        $this->assertSame(['OP-FIREWALL', 'OP-TOKENSTORM'], $rooms->pluck('scenario_code')->all());

        foreach ($rooms as $room) {
            $this->assertSame('victory', $room->status);
            $this->assertSame(0, $room->boss_hp);
            $this->assertNotNull($room->started_at);
            $this->assertNotNull($room->ends_at);
            $this->assertNotNull($room->finished_at);
            $this->assertNotNull($room->remaining_seconds);

            $effectiveSeconds = RoomSeeder::TIME_LIMIT_SECONDS
                - ($room->wrong_attempts * RoomSeeder::WRONG_PENALTY_SECONDS);
            $this->assertSame($effectiveSeconds, (int) $room->started_at->diffInSeconds($room->ends_at, false));
            $this->assertSame($room->remaining_seconds, (int) $room->finished_at->diffInSeconds($room->ends_at, false));

            $this->assertCount(2, $room->members);
            $this->assertEqualsCanonicalizing(
                ['frontend', 'backend'],
                $room->members->pluck('branch_code')->all()
            );

            $memberIds = $room->members->pluck('user_id')->all();
            $memberIdByBranch = $room->members->pluck('user_id', 'branch_code')->all();

            $this->assertCount(4, $room->challengeStates);
            foreach ($room->challengeStates as $state) {
                $this->assertSame('solved', $state->status);
                $this->assertSame($room->scenario_code, $state->challenge->scenario_code);
                $this->assertNotNull($state->unlocked_at);
                $this->assertNotNull($state->solved_at);
                $this->assertTrue($state->unlocked_at->gte($room->started_at));
                $this->assertTrue($state->solved_at->gte($state->unlocked_at));
                $this->assertTrue($state->solved_at->lte($room->finished_at));
                $this->assertNotNull($state->solved_by_user_id);
                $this->assertContains($state->solved_by_user_id, $memberIds);

                if (in_array($state->challenge->branch_code, ['frontend', 'backend'], true)) {
                    $this->assertSame(
                        $memberIdByBranch[$state->challenge->branch_code],
                        $state->solved_by_user_id
                    );
                }
            }
        }

        // Leaderboard query order: remaining_seconds DESC, wrong_attempts ASC
        $leaderboard = Room::query()
            ->where('status', 'victory')
            ->orderByDesc('remaining_seconds')
            ->orderBy('wrong_attempts')
            ->pluck('join_code')
            ->all();

        $this->assertSame(['HM-V002', 'HM-V001'], $leaderboard);
    }

    public function test_challenge_seeder_preserves_challenges_referenced_by_room_states_on_reseed(): void
    {
        $this->seed(DatabaseSeeder::class);

        $room = Room::query()->firstOrFail();

        $keptChallenge = Challenge::create([
            'code' => 'OLD-KEEP',
            'scenario_code' => 'OP-LEGACY',
            'branch_code' => 'frontend',
            'order_index' => 99,
            'title' => 'Old Referenced Challenge',
            'topic' => 'Legacy',
            'prompt' => 'Should stay because room_challenge_states exists',
            'question_type' => 'mcq',
            'options' => [['key' => 'A', 'label' => 'OK']],
            'correct_answer' => 'A',
            'hint' => 'Keep',
            'prerequisite_codes' => [],
            'intel_map' => ['backend' => 'Keep'],
        ]);

        RoomChallengeState::create([
            'room_id' => $room->id,
            'challenge_id' => $keptChallenge->id,
            'status' => 'solved',
        ]);

        $unusedChallenge = Challenge::create([
            'code' => 'OLD-UNUSED',
            'scenario_code' => 'OP-LEGACY',
            'branch_code' => 'backend',
            'order_index' => 100,
            'title' => 'Old Unused Challenge',
            'topic' => 'Legacy',
            'prompt' => 'Should be deleted safely',
            'question_type' => 'mcq',
            'options' => [['key' => 'A', 'label' => 'OK']],
            'correct_answer' => 'A',
            'hint' => 'Delete',
            'prerequisite_codes' => [],
            'intel_map' => ['frontend' => 'Unused'],
        ]);

        $this->seed(ChallengeSeeder::class);

        $this->assertDatabaseHas('challenges', ['id' => $keptChallenge->id, 'code' => 'OLD-KEEP']);
        $this->assertDatabaseHas('room_challenge_states', [
            'room_id' => $room->id,
            'challenge_id' => $keptChallenge->id,
        ]);
        $this->assertDatabaseMissing('challenges', ['id' => $unusedChallenge->id]);
    }
}
