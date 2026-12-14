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
        $this->assertSame(3, Challenge::count());
        $this->assertSame(2, Room::count());
        $this->assertSame(4, RoomMember::count());
        $this->assertSame(6, RoomChallengeState::count());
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

    public function test_challenge_seeder_enforces_coop_invariants_asymmetric_intel_and_single_answer_flags(): void
    {
        $this->seed(DatabaseSeeder::class);

        $challenges = Challenge::query()->orderBy('order_index')->get();
        $this->assertCount(3, $challenges);
        $this->assertSame(['FE-1', 'BE-1', 'BOSS-FINAL'], $challenges->pluck('code')->all());

        $allCodes = $challenges->pluck('code')->all();
        $branches = ['frontend', 'backend'];

        foreach ($challenges as $challenge) {
            $this->assertContains($challenge->question_type, ['mcq', 'text_flag']);
            $this->assertNotEmpty(trim((string) $challenge->hint), "{$challenge->code} missing hint");

            if ($challenge->question_type === 'mcq') {
                $this->assertIsArray($challenge->options);
                $this->assertCount(4, $challenge->options);
                $keys = [];
                foreach ($challenge->options as $opt) {
                    $this->assertIsArray($opt);
                    $this->assertArrayHasKey('key', $opt);
                    $this->assertArrayHasKey('label', $opt);
                    $keys[] = $opt['key'];
                }
                $this->assertContains($challenge->correct_answer, $keys);
            } else {
                $this->assertNull($challenge->options, "{$challenge->code} text_flag options must be null");
                $this->assertNotSame('', trim($challenge->correct_answer));
                $this->assertStringNotContainsString(
                    '|||',
                    $challenge->correct_answer,
                    "{$challenge->code} must have a single clear answer without |||"
                );
            }

            // Serialization must never expose answers or intel_map
            $serialized = $challenge->toArray();
            $this->assertArrayNotHasKey('correct_answer', $serialized);
            $this->assertArrayNotHasKey('intel_map', $serialized);

            foreach ($challenge->prerequisite_codes ?? [] as $prereq) {
                $this->assertContains($prereq, $allCodes);
                $this->assertNotSame($challenge->code, $prereq);
            }

            $intelMap = $challenge->intel_map;
            $this->assertIsArray($intelMap);
            $this->assertNotEmpty($intelMap);

            foreach ($intelMap as $holderBranch => $clue) {
                $this->assertContains($holderBranch, $branches);
                $this->assertNotEmpty(trim((string) $clue));
            }

            if ($challenge->branch_code === 'boss') {
                $this->assertSame(['FE-1', 'BE-1'], $challenge->prerequisite_codes);
                $this->assertSame('KILL-CYBER404-LOCK84', $challenge->correct_answer);
                $this->assertStringContainsString('CYBER404', $intelMap['frontend'] ?? '');
                $this->assertStringContainsString('LOCK84', $intelMap['backend'] ?? '');
            } else {
                $this->assertContains($challenge->branch_code, $branches);
                $this->assertArrayNotHasKey(
                    $challenge->branch_code,
                    $intelMap,
                    "{$challenge->code} must NOT store intel on its own branch"
                );
                $this->assertTrue(
                    collect($intelMap)->contains(fn (string $clue) => str_contains($clue, "[MANH MỐI CHO {$challenge->code}]")),
                    "{$challenge->code} intel_map must hold a clue specifically for {$challenge->code} on a teammate branch"
                );
            }
        }

        $fe1 = $challenges->firstWhere('code', 'FE-1');
        $this->assertStringContainsString('config/cors.php', $fe1->intel_map['backend'] ?? '');

        $be1 = $challenges->firstWhere('code', 'BE-1');
        $this->assertSame('Authorization', $be1->correct_answer);
        $this->assertStringContainsString('client/src/api/client.js', $be1->intel_map['frontend'] ?? '');

        // Graph reachability: iterative unlock from empty prerequisites unlocks every challenge
        $solved = [];
        do {
            $progress = false;
            foreach ($challenges as $challenge) {
                if (isset($solved[$challenge->code])) {
                    continue;
                }
                $prereqs = $challenge->prerequisite_codes ?? [];
                $allPrereqsSolved = collect($prereqs)->every(fn (string $code) => isset($solved[$code]));
                if ($allPrereqsSolved) {
                    $solved[$challenge->code] = true;
                    $progress = true;
                }
            }
        } while ($progress);

        $this->assertCount(3, $solved);
    }

    public function test_room_seeder_creates_consistent_victory_rooms_for_leaderboard(): void
    {
        $this->seed(DatabaseSeeder::class);

        $rooms = Room::with(['members', 'challengeStates.challenge'])
            ->orderBy('join_code')
            ->get();

        $this->assertCount(2, $rooms);
        $this->assertSame(['HM-V001', 'HM-V002'], $rooms->pluck('join_code')->all());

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

            $this->assertCount(3, $room->challengeStates);
            foreach ($room->challengeStates as $state) {
                $this->assertSame('solved', $state->status);
                $this->assertNotNull($state->unlocked_at);
                $this->assertNotNull($state->solved_at);
                $this->assertTrue($state->unlocked_at->gte($room->started_at));
                $this->assertTrue($state->solved_at->gte($state->unlocked_at));
                $this->assertTrue($state->solved_at->lte($room->finished_at));
                $this->assertNotNull($state->solved_by_user_id);
                $this->assertContains($state->solved_by_user_id, $memberIds);

                if ($state->challenge->code === 'FE-1') {
                    $this->assertSame($memberIdByBranch['frontend'], $state->solved_by_user_id);
                }
                if ($state->challenge->code === 'BE-1') {
                    $this->assertSame($memberIdByBranch['backend'], $state->solved_by_user_id);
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
