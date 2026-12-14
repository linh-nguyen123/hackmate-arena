<?php

namespace Tests\Feature;

use App\Models\Campaign;
use App\Models\Challenge;
use App\Models\Room;
use App\Models\RoomChallengeState;
use App\Models\RoomEvent;
use App\Models\RoomMember;
use App\Models\User;
use Database\Seeders\CampaignSeeder;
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
        $this->assertSame(0, RoomEvent::count());
    }

    public function test_database_seeder_is_idempotent_and_populates_expected_counts(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(8, User::count());
        $this->assertSame(2, Campaign::count());
        $this->assertSame(17, Challenge::count());
        $this->assertSame(3, Room::count());
        $this->assertSame(7, RoomMember::count());
        $this->assertSame(24, RoomChallengeState::count());
        $this->assertSame(15, RoomEvent::count());
    }

    public function test_user_seeder_creates_three_demo_accounts_with_roles_and_valid_password(): void
    {
        $this->seed(DatabaseSeeder::class);

        $demos = [
            'fe@hackmate.vn' => 'frontend',
            'be@hackmate.vn' => 'backend',
            'db@hackmate.vn' => 'db_security',
        ];

        foreach ($demos as $email => $expectedRole) {
            $user = User::where('email', $email)->first();
            $this->assertNotNull($user, "Missing demo user {$email}");
            $this->assertSame($expectedRole, $user->preferred_role);
            $this->assertTrue(Hash::check('password', $user->password));
        }
    }

    public function test_campaign_seeder_enforces_coop_invariants_asymmetric_intel_and_boss_damage(): void
    {
        $this->seed(DatabaseSeeder::class);

        $expectedSpecs = [
            'operation-firewall-2p' => [
                'required_players' => 2,
                'branches' => ['frontend', 'backend'],
                'time_limit_seconds' => 600,
                'wrong_penalty_seconds' => 30,
                'boss_max_hp' => 500,
                'challenges_count' => 7,
            ],
            'zero-day-core-3p' => [
                'required_players' => 3,
                'branches' => ['frontend', 'backend', 'db_security'],
                'time_limit_seconds' => 900,
                'wrong_penalty_seconds' => 30,
                'boss_max_hp' => 900,
                'challenges_count' => 10,
            ],
        ];

        foreach ($expectedSpecs as $slug => $spec) {
            $campaign = Campaign::with('challenges')->where('slug', $slug)->first();
            $this->assertNotNull($campaign, "Missing campaign {$slug}");
            $this->assertSame($spec['required_players'], $campaign->required_players);
            $this->assertSame($spec['branches'], $campaign->branches);
            $this->assertSame($spec['time_limit_seconds'], $campaign->time_limit_seconds);
            $this->assertSame($spec['wrong_penalty_seconds'], $campaign->wrong_penalty_seconds);
            $this->assertSame($spec['boss_max_hp'], $campaign->boss_max_hp);
            $this->assertCount($spec['challenges_count'], $campaign->challenges);
            $this->assertSame($campaign->boss_max_hp, $campaign->challenges->sum('boss_damage'));

            $allCodes = $campaign->challenges->pluck('code')->all();

            foreach ($campaign->challenges as $challenge) {
                $this->assertContains($challenge->question_type, ['mcq', 'text_flag']);
                $this->assertNotEmpty(trim((string) $challenge->hint), "{$slug} {$challenge->code} missing hint");

                if ($challenge->question_type === 'mcq') {
                    $this->assertIsArray($challenge->options);
                    $this->assertNotEmpty($challenge->options);
                    $keys = [];
                    foreach ($challenge->options as $opt) {
                        $this->assertIsArray($opt);
                        $this->assertArrayHasKey('key', $opt);
                        $this->assertArrayHasKey('label', $opt);
                        $keys[] = $opt['key'];
                    }
                    $this->assertContains($challenge->correct_answer, $keys, "{$slug} {$challenge->code} MCQ answer key mismatch");
                } else {
                    $this->assertNull($challenge->options, "{$slug} {$challenge->code} text_flag options must be null");
                    $variants = explode('|||', $challenge->correct_answer);
                    $this->assertNotEmpty($variants);
                    foreach ($variants as $variant) {
                        $this->assertNotSame('', trim($variant), "{$slug} {$challenge->code} has empty flag variant");
                    }
                }

                // Serialization must never expose answers or intel_map
                $serialized = $challenge->toArray();
                $this->assertArrayNotHasKey('correct_answer', $serialized);
                $this->assertArrayNotHasKey('intel_map', $serialized);

                // Validate prerequisite codes exist and intel_map respects asymmetry
                foreach ($challenge->prerequisite_codes ?? [] as $prereq) {
                    $this->assertContains($prereq, $allCodes, "{$slug} {$challenge->code} unknown prereq {$prereq}");
                    $this->assertNotSame($challenge->code, $prereq);
                }

                $intelMap = $challenge->intel_map;
                $this->assertIsArray($intelMap);
                $this->assertNotEmpty($intelMap);

                foreach ($intelMap as $holderBranch => $clue) {
                    $this->assertContains($holderBranch, $campaign->branches, "{$slug} {$challenge->code} invalid intel branch {$holderBranch}");
                    $this->assertNotEmpty(trim((string) $clue));
                }

                if ($challenge->branch_code === 'boss') {
                    $this->assertSame(2, $challenge->boss_phase);
                    foreach ($campaign->branches as $branch) {
                        $this->assertArrayHasKey($branch, $intelMap, "{$slug} BOSS-FINAL missing fragment for {$branch}");
                    }
                } else {
                    $this->assertContains($challenge->branch_code, $campaign->branches);
                    $this->assertArrayNotHasKey(
                        $challenge->branch_code,
                        $intelMap,
                        "{$slug} {$challenge->code} must NOT store intel on its own branch"
                    );
                    $this->assertTrue(
                        collect($intelMap)->contains(fn (string $clue) => str_contains($clue, "[MANH MỐI CHO {$challenge->code}]")),
                        "{$slug} {$challenge->code} intel_map must hold a clue specifically for {$challenge->code} on a teammate branch"
                    );
                }
            }

            // Graph reachability: iterative unlock from empty prerequisites unlocks every challenge
            $solved = [];
            do {
                $progress = false;
                foreach ($campaign->challenges as $challenge) {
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

            $this->assertCount(
                count($allCodes),
                $solved,
                "{$slug} contains unreachable challenges or cyclic prerequisites"
            );
        }
    }

    public function test_room_seeder_creates_consistent_victory_rooms_for_leaderboard(): void
    {
        $this->seed(DatabaseSeeder::class);

        $rooms = Room::with(['campaign.challenges', 'members', 'challengeStates', 'events'])
            ->orderBy('join_code')
            ->get();

        $this->assertCount(3, $rooms);
        $this->assertSame(['HM-V001', 'HM-V002', 'HM-V003'], $rooms->pluck('join_code')->all());

        foreach ($rooms as $room) {
            $this->assertSame('victory', $room->status);
            $this->assertSame(0, $room->boss_hp);
            $this->assertSame(2, $room->boss_phase);
            $this->assertNotNull($room->started_at);
            $this->assertNotNull($room->ends_at);
            $this->assertNotNull($room->finished_at);
            $this->assertNotNull($room->remaining_seconds);

            $effectiveSeconds = $room->campaign->time_limit_seconds
                - ($room->wrong_attempts * $room->campaign->wrong_penalty_seconds);
            $this->assertSame($effectiveSeconds, (int) $room->started_at->diffInSeconds($room->ends_at, false));
            $this->assertSame($room->remaining_seconds, (int) $room->finished_at->diffInSeconds($room->ends_at, false));

            $this->assertCount($room->campaign->required_players, $room->members);
            $this->assertEqualsCanonicalizing(
                $room->campaign->branches,
                $room->members->pluck('branch_code')->all()
            );

            $this->assertCount($room->campaign->challenges->count(), $room->challengeStates);
            $this->assertTrue($room->challengeStates->every(fn (RoomChallengeState $s) => $s->status === 'solved'));
            $this->assertGreaterThanOrEqual(4, $room->events->count());
        }
    }

    public function test_campaign_seeder_preserves_challenges_referenced_by_room_states_on_reseed(): void
    {
        $this->seed(DatabaseSeeder::class);

        $campaign = Campaign::where('slug', 'operation-firewall-2p')->firstOrFail();
        $room = Room::where('campaign_id', $campaign->id)->firstOrFail();

        $keptChallenge = Challenge::create([
            'campaign_id' => $campaign->id,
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
            'campaign_id' => $campaign->id,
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

        $this->seed(CampaignSeeder::class);

        $this->assertDatabaseHas('challenges', ['id' => $keptChallenge->id, 'code' => 'OLD-KEEP']);
        $this->assertDatabaseHas('room_challenge_states', [
            'room_id' => $room->id,
            'challenge_id' => $keptChallenge->id,
        ]);
        $this->assertDatabaseMissing('challenges', ['id' => $unusedChallenge->id]);
    }
}
