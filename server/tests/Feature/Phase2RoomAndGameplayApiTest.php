<?php

namespace Tests\Feature;

use App\Models\Challenge;
use App\Models\Room;
use App\Models\RoomMember;
use App\Models\User;
use Database\Seeders\ChallengeSeeder;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class Phase2RoomAndGameplayApiTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_leaderboard_returns_victory_rooms_sorted_by_remaining_seconds_desc_and_wrong_attempts_asc(): void
    {
        $this->seed(DatabaseSeeder::class);

        $fe = User::where('email', 'fe@hackmate.vn')->firstOrFail();
        $be = User::where('email', 'be@hackmate.vn')->firstOrFail();

        // Tied on remaining_seconds (310) with HM-V002, but more wrong_attempts (2 > 0)
        $tiedRoom = Room::create([
            'host_id' => $fe->id,
            'join_code' => 'HM-TIE1',
            'team_name' => 'Tied Team',
            'scenario_code' => 'OP-DEADLOCK',
            'status' => 'victory',
            'boss_hp' => 0,
            'wrong_attempts' => 2,
            'remaining_seconds' => 310,
            'started_at' => now()->subMinutes(10),
            'ends_at' => now()->subMinutes(1),
            'finished_at' => now()->subMinutes(6),
        ]);
        RoomMember::create([
            'room_id' => $tiedRoom->id,
            'user_id' => $fe->id,
            'branch_code' => 'frontend',
            'joined_at' => now()->subMinutes(11),
        ]);
        RoomMember::create([
            'room_id' => $tiedRoom->id,
            'user_id' => $be->id,
            'branch_code' => 'backend',
            'joined_at' => now()->subMinutes(11),
        ]);

        // Non-victory rooms must be excluded
        Room::create([
            'host_id' => $fe->id,
            'join_code' => 'HM-PLAY',
            'team_name' => 'Still Playing',
            'status' => 'playing',
            'boss_hp' => 100,
        ]);
        Room::create([
            'host_id' => $fe->id,
            'join_code' => 'HM-FAIL',
            'team_name' => 'Failed Team',
            'status' => 'failed',
            'boss_hp' => 100,
            'remaining_seconds' => 0,
        ]);

        $response = $this->getJson('/api/leaderboard');

        $response->assertOk()
            ->assertJsonCount(3, 'leaderboard')
            ->assertJsonPath('leaderboard.0.join_code', 'HM-V002')
            ->assertJsonPath('leaderboard.0.rank', 1)
            ->assertJsonPath('leaderboard.1.join_code', 'HM-TIE1')
            ->assertJsonPath('leaderboard.1.rank', 2)
            ->assertJsonPath('leaderboard.2.join_code', 'HM-V001')
            ->assertJsonPath('leaderboard.2.rank', 3)
            ->assertJsonCount(2, 'leaderboard.0.members');
    }

    public function test_create_and_join_room_assigns_branches_normalizes_code_is_idempotent_and_blocks_third_player(): void
    {
        $host = $this->makeUser('host@hackmate.vn', 'Host');
        $teammate = $this->makeUser('mate@hackmate.vn', 'Teammate');
        $third = $this->makeUser('third@hackmate.vn', 'Third');

        $createResponse = $this->actingAs($host)->postJson('/api/rooms', [
            'team_name' => '  Cyber Squad  ',
        ]);

        $createResponse->assertCreated()
            ->assertJsonPath('room.team_name', 'Cyber Squad')
            ->assertJsonPath('room.status', 'waiting')
            ->assertJsonPath('room.boss_hp', 100)
            ->assertJsonPath('room.remaining_seconds', 600)
            ->assertJsonPath('my_member.branch_code', 'frontend')
            ->assertJsonCount(1, 'members');

        $joinCode = $createResponse->json('room.join_code');
        $this->assertMatchesRegularExpression('/^HM-[A-Z0-9]{4}$/', $joinCode);

        // Non-existent join code -> 404
        $this->actingAs($teammate)->postJson('/api/rooms/join', [
            'join_code' => 'HM-0000',
        ])->assertNotFound();

        // Join with lowercase + whitespace -> normalized & assigned backend
        $joinResponse = $this->actingAs($teammate)->postJson('/api/rooms/join', [
            'join_code' => '  '.strtolower($joinCode).'  ',
        ]);

        $joinResponse->assertOk()
            ->assertJsonPath('room.join_code', $joinCode)
            ->assertJsonPath('my_member.branch_code', 'backend')
            ->assertJsonCount(2, 'members');

        // Idempotent re-join for existing member
        $this->actingAs($teammate)->postJson('/api/rooms/join', [
            'join_code' => $joinCode,
        ])->assertOk()
            ->assertJsonPath('my_member.branch_code', 'backend')
            ->assertJsonCount(2, 'members');

        // Third player blocked
        $this->actingAs($third)->postJson('/api/rooms/join', [
            'join_code' => $joinCode,
        ])->assertUnprocessable();
    }

    public function test_state_idor_protection_and_start_room_guards_for_four_sequential_layers(): void
    {
        $this->seed(ChallengeSeeder::class);

        $host = $this->makeUser('host@hackmate.vn', 'Host');
        $teammate = $this->makeUser('mate@hackmate.vn', 'Teammate');
        $outsider = $this->makeUser('outsider@hackmate.vn', 'Outsider');

        $joinCode = $this->actingAs($host)->postJson('/api/rooms', [
            'team_name' => 'Alpha Guard',
        ])->assertCreated()->json('room.join_code');

        // Outsider cannot read room state (IDOR check)
        $this->actingAs($outsider)
            ->getJson("/api/rooms/{$joinCode}/state")
            ->assertForbidden();

        // Host cannot start with only 1 player
        $this->actingAs($host)
            ->postJson("/api/rooms/{$joinCode}/start")
            ->assertUnprocessable();

        $this->actingAs($teammate)->postJson('/api/rooms/join', [
            'join_code' => $joinCode,
        ])->assertOk();

        // Non-host teammate cannot start
        $this->actingAs($teammate)
            ->postJson("/api/rooms/{$joinCode}/start")
            ->assertForbidden();

        // Host starts with 2 players -> 4 layers assigned, ONLY layer 1 unlocked, layers 2-4 locked
        $startResponse = $this->actingAs($host)
            ->postJson('/api/rooms/'.strtolower($joinCode).'/start');

        $startResponse->assertOk()
            ->assertJsonPath('room.status', 'playing')
            ->assertJsonPath('room.boss_hp', 100)
            ->assertJsonPath('room.total_layers', 4)
            ->assertJsonPath('room.solved_layers', 0)
            ->assertJsonCount(4, 'challenges')
            ->assertJsonPath('challenges.0.status', 'unlocked')
            ->assertJsonPath('challenges.0.branch_code', 'frontend')
            ->assertJsonPath('challenges.1.status', 'locked')
            ->assertJsonPath('challenges.1.branch_code', 'backend')
            ->assertJsonPath('challenges.2.status', 'locked')
            ->assertJsonPath('challenges.2.branch_code', 'frontend')
            ->assertJsonPath('challenges.3.status', 'locked')
            ->assertJsonPath('challenges.3.branch_code', 'boss');

        $this->assertContains($startResponse->json('room.scenario_code'), array_keys(Room::SCENARIO_TITLES));

        // Cannot start again once playing
        $this->actingAs($host)
            ->postJson("/api/rooms/{$joinCode}/start")
            ->assertUnprocessable();

        // Outsider cannot join a playing room
        $this->actingAs($outsider)->postJson('/api/rooms/join', [
            'join_code' => $joinCode,
        ])->assertUnprocessable();
    }

    public function test_state_and_submit_enforce_strict_asymmetric_intel_and_hide_opponent_and_locked_prompts(): void
    {
        $this->seed(ChallengeSeeder::class);

        $fe = $this->makeUser('fe@hackmate.vn', 'Frontend');
        $be = $this->makeUser('be@hackmate.vn', 'Backend');

        [$joinCode] = $this->createAndStartRoom($fe, $be);

        $feState = $this->actingAs($fe)->getJson("/api/rooms/{$joinCode}/state")->assertOk();
        $beState = $this->actingAs($be)->getJson("/api/rooms/{$joinCode}/state")->assertOk();

        $scenarioCode = $feState->json('room.scenario_code');
        $layers = Challenge::query()
            ->where('scenario_code', $scenarioCode)
            ->orderBy('order_index')
            ->get()
            ->values();
        $this->assertCount(4, $layers);

        [$l1, $l2, $l3, $l4] = [$layers[0], $layers[1], $layers[2], $layers[3]];

        $this->assertNoSecretsLeaked($feState->getContent(), $l4->correct_answer);
        $this->assertNoSecretsLeaked($beState->getContent(), $l4->correct_answer);

        // Layer 1 is unlocked (frontend):
        // - FE sees L1 prompt/options/workspace_config, hint is hidden until unlocked (-15s), does NOT see L1 intel (held by BE) or L2-L4 prompts
        $this->assertNotNull($feState->json('challenges.0.prompt'));
        $this->assertNull($feState->json('challenges.0.hint'));
        $this->assertTrue($feState->json('challenges.0.hint_available'));
        $this->assertFalse($feState->json('challenges.0.hint_unlocked'));
        $this->assertNotNull($feState->json('challenges.0.workspace_config'));
        $this->assertNull($feState->json('challenges.1.prompt'));
        $this->assertNull($feState->json('challenges.1.workspace_config'));
        $this->assertNull($feState->json('challenges.2.prompt'));
        $this->assertNull($feState->json('challenges.3.prompt'));
        $this->assertCount(0, $feState->json('held_intel'));

        // - BE holds L1's structured log_inspector intel, does NOT see L1 prompt/options/hint!
        $this->assertNull($beState->json('challenges.0.prompt'));
        $this->assertNull($beState->json('challenges.0.options'));
        $this->assertNull($beState->json('challenges.0.hint'));
        $this->assertNull($beState->json('challenges.0.workspace_config'));
        $beIntelL1 = $beState->json('held_intel');
        $this->assertCount(1, $beIntelL1);
        $this->assertSame($l1->code, $beIntelL1[0]['challenge_code']);
        $this->assertSame('log_inspector', $beIntelL1[0]['kind']);
        $this->assertSame($l1->intel_map['backend'], $beIntelL1[0]['data']);

        // Solve Layer 1 (FE) -> HP 100 -> 75, Layer 2 unlocks for BE
        $this->actingAs($fe)
            ->postJson("/api/rooms/{$joinCode}/challenges/{$l1->id}/submit", ['answer' => $l1->correct_answer])
            ->assertOk()
            ->assertJsonPath('room.boss_hp', 75)
            ->assertJsonPath('challenges.0.status', 'solved')
            ->assertJsonPath('challenges.1.status', 'unlocked');

        $feStateL2 = $this->actingAs($fe)->getJson("/api/rooms/{$joinCode}/state")->assertOk();
        $beStateL2 = $this->actingAs($be)->getJson("/api/rooms/{$joinCode}/state")->assertOk();

        // FE now holds L2's cipher_rule intel, cannot see L2's prompt or ciphertext
        $this->assertNull($feStateL2->json('challenges.1.prompt'));
        $this->assertNull($feStateL2->json('challenges.1.workspace_config'));
        $this->assertCount(1, $feStateL2->json('held_intel'));
        $this->assertSame($l2->code, $feStateL2->json('held_intel.0.challenge_code'));
        $this->assertSame('cipher_rule', $feStateL2->json('held_intel.0.kind'));
        $this->assertSame($l2->intel_map['frontend'], $feStateL2->json('held_intel.0.data'));

        // BE sees L2's prompt & ciphertext, holds 0 intel
        $this->assertNotNull($beStateL2->json('challenges.1.prompt'));
        $this->assertSame($l2->workspace_config['ciphertext'], $beStateL2->json('challenges.1.workspace_config.ciphertext'));
        $this->assertCount(0, $beStateL2->json('held_intel'));

        // Solve Layer 2 (BE) -> HP 75 -> 50, Layer 3 unlocks for FE
        $this->actingAs($be)
            ->postJson("/api/rooms/{$joinCode}/challenges/{$l2->id}/submit", ['answer' => $l2->correct_answer])
            ->assertOk()
            ->assertJsonPath('room.boss_hp', 50)
            ->assertJsonPath('challenges.1.status', 'solved')
            ->assertJsonPath('challenges.2.status', 'unlocked');

        // Solve Layer 3 (FE) -> HP 50 -> 25, Layer 4 (Boss Dual-Key) unlocks for both
        $this->actingAs($fe)
            ->postJson("/api/rooms/{$joinCode}/challenges/{$l3->id}/submit", ['answer' => $l3->correct_answer])
            ->assertOk()
            ->assertJsonPath('room.boss_hp', 25)
            ->assertJsonPath('challenges.2.status', 'solved')
            ->assertJsonPath('challenges.3.status', 'unlocked');

        $feBossState = $this->actingAs($fe)->getJson("/api/rooms/{$joinCode}/state")->assertOk();
        $beBossState = $this->actingAs($be)->getJson("/api/rooms/{$joinCode}/state")->assertOk();

        $this->assertNoSecretsLeaked($feBossState->getContent(), $l4->correct_answer);
        $this->assertNoSecretsLeaked($beBossState->getContent(), $l4->correct_answer);

        $shards = json_decode($l4->correct_answer, true);
        $this->assertIsArray($shards);
        $feShard = $shards['frontend'];
        $beShard = $shards['backend'];

        // Bidirectional Boss asymmetry:
        // - FE receives ONLY FE's task ciphertext and BE's decoding rule (never BE's ciphertext or shard answer)
        $this->assertSame(
            $l4->workspace_config['branch_tasks']['frontend']['ciphertext'],
            $feBossState->json('challenges.3.workspace_config.my_task.ciphertext')
        );
        $this->assertNull($feBossState->json('challenges.3.workspace_config.branch_tasks'));
        $this->assertStringNotContainsString(
            $l4->workspace_config['branch_tasks']['backend']['ciphertext'],
            $feBossState->getContent()
        );
        $this->assertCount(1, $feBossState->json('held_intel'));
        $this->assertSame($l4->code, $feBossState->json('held_intel.0.challenge_code'));
        $this->assertSame('boss_rule', $feBossState->json('held_intel.0.kind'));
        $this->assertSame('backend', $feBossState->json('held_intel.0.target_branch'));
        $this->assertStringNotContainsString($feShard, $feBossState->getContent());
        $this->assertStringNotContainsString($beShard, $feBossState->getContent());

        // - BE receives ONLY BE's task ciphertext and FE's decoding rule (never FE's ciphertext or shard answer)
        $this->assertSame(
            $l4->workspace_config['branch_tasks']['backend']['ciphertext'],
            $beBossState->json('challenges.3.workspace_config.my_task.ciphertext')
        );
        $this->assertNull($beBossState->json('challenges.3.workspace_config.branch_tasks'));
        $this->assertStringNotContainsString(
            $l4->workspace_config['branch_tasks']['frontend']['ciphertext'],
            $beBossState->getContent()
        );
        $this->assertCount(1, $beBossState->json('held_intel'));
        $this->assertSame($l4->code, $beBossState->json('held_intel.0.challenge_code'));
        $this->assertSame('boss_rule', $beBossState->json('held_intel.0.kind'));
        $this->assertSame('frontend', $beBossState->json('held_intel.0.target_branch'));
        $this->assertStringNotContainsString($feShard, $beBossState->getContent());
        $this->assertStringNotContainsString($beShard, $beBossState->getContent());
    }

    public function test_submit_enforces_branch_lock_no_skipping_solved_and_outsider_guards(): void
    {
        $this->seed(ChallengeSeeder::class);

        $fe = $this->makeUser('fe@hackmate.vn', 'Frontend');
        $be = $this->makeUser('be@hackmate.vn', 'Backend');
        $outsider = $this->makeUser('outsider@hackmate.vn', 'Outsider');

        [$joinCode, $startData] = $this->createAndStartRoom($fe, $be);

        $layers = Challenge::query()
            ->where('scenario_code', $startData['room']['scenario_code'])
            ->orderBy('order_index')
            ->get()
            ->values();
        [$l1, $l2, $l3, $l4] = [$layers[0], $layers[1], $layers[2], $layers[3]];

        // Outsider cannot submit
        $this->actingAs($outsider)
            ->postJson("/api/rooms/{$joinCode}/challenges/{$l1->id}/submit", ['answer' => $l1->correct_answer])
            ->assertForbidden();

        // Wrong branch blocked on unlocked L1 (BE cannot submit FE's L1)
        $this->actingAs($be)
            ->postJson("/api/rooms/{$joinCode}/challenges/{$l1->id}/submit", ['answer' => $l1->correct_answer])
            ->assertForbidden();

        // Anti-skipping: locked L2, L3, L4 blocked (422)
        $this->actingAs($be)
            ->postJson("/api/rooms/{$joinCode}/challenges/{$l2->id}/submit", ['answer' => $l2->correct_answer])
            ->assertUnprocessable();
        $this->actingAs($fe)
            ->postJson("/api/rooms/{$joinCode}/challenges/{$l3->id}/submit", ['answer' => $l3->correct_answer])
            ->assertUnprocessable();
        $this->actingAs($fe)
            ->postJson("/api/rooms/{$joinCode}/challenges/{$l4->id}/submit", ['answer' => $l4->correct_answer])
            ->assertUnprocessable();

        // Solve L1, then re-submitting L1 blocked (422) and FE cannot submit L2 (403)
        $this->actingAs($fe)
            ->postJson("/api/rooms/{$joinCode}/challenges/{$l1->id}/submit", ['answer' => $l1->correct_answer])
            ->assertOk();

        $this->actingAs($fe)
            ->postJson("/api/rooms/{$joinCode}/challenges/{$l1->id}/submit", ['answer' => $l1->correct_answer])
            ->assertUnprocessable();

        $this->actingAs($fe)
            ->postJson("/api/rooms/{$joinCode}/challenges/{$l2->id}/submit", ['answer' => $l2->correct_answer])
            ->assertForbidden();
    }

    public function test_consecutive_matches_randomize_scenarios_without_repeating_previous_team(): void
    {
        $this->seed(ChallengeSeeder::class);

        $fe = $this->makeUser('fe-rand@hackmate.vn', 'Frontend Rand');
        $be = $this->makeUser('be-rand@hackmate.vn', 'Backend Rand');

        $seenScenarios = [];
        $previousScenario = null;

        for ($i = 1; $i <= 6; $i++) {
            Carbon::setTestNow(Carbon::parse('2026-12-14 14:00:00')->addMinutes($i * 15));
            [, $startData] = $this->createAndStartRoom($fe, $be, "Team Rand {$i}");
            $scenario = $startData['room']['scenario_code'];

            $this->assertNotSame($previousScenario, $scenario, "Match {$i} repeated previous match scenario {$scenario}");
            $seenScenarios[] = $scenario;
            $previousScenario = $scenario;
        }

        // All 6 distinct scenarios should be selected across 6 consecutive matches for the same players
        $this->assertCount(6, array_unique($seenScenarios));
    }

    public function test_wrong_submit_applies_30s_penalty_and_timeout_marks_room_failed(): void
    {
        $this->seed(ChallengeSeeder::class);

        $fe = $this->makeUser('fe@hackmate.vn', 'Frontend');
        $be = $this->makeUser('be@hackmate.vn', 'Backend');

        // Case 1: Wrong answer penalty (-30s) and running clock down to 0 -> failed
        Carbon::setTestNow(Carbon::parse('2026-12-14 15:00:00'));
        [$joinCode1, $start1] = $this->createAndStartRoom($fe, $be);
        $l1 = Challenge::findOrFail($start1['challenges'][0]['id']);

        $wrongResp = $this->actingAs($fe)
            ->postJson("/api/rooms/{$joinCode1}/challenges/{$l1->id}/submit", ['answer' => 'WRONG_OPT']);

        $wrongResp->assertOk()
            ->assertJsonPath('correct', false)
            ->assertJsonPath('penalty_seconds', 30)
            ->assertJsonPath('room.wrong_attempts', 1)
            ->assertJsonPath('room.remaining_seconds', 570)
            ->assertJsonPath('room.boss_hp', 100)
            ->assertJsonPath('room.status', 'playing');
        $this->assertNoSecretsLeaked($wrongResp->getContent());

        // Advance to 20s remaining before penalized ends_at (15:09:30)
        Carbon::setTestNow(Carbon::parse('2026-12-14 15:09:10'));

        $fatalWrongResp = $this->actingAs($fe)
            ->postJson("/api/rooms/{$joinCode1}/challenges/{$l1->id}/submit", ['answer' => 'WRONG_OPT_2']);

        $fatalWrongResp->assertOk()
            ->assertJsonPath('correct', false)
            ->assertJsonPath('room.wrong_attempts', 2)
            ->assertJsonPath('room.remaining_seconds', 0)
            ->assertJsonPath('room.status', 'failed');

        // Case 2: Poll GET /state after timer reaches 0 -> auto-marks failed
        Carbon::setTestNow(Carbon::parse('2026-12-14 15:10:00'));
        [$joinCode2] = $this->createAndStartRoom($fe, $be);

        Carbon::setTestNow(Carbon::parse('2026-12-14 15:20:05'));
        $this->actingAs($fe)
            ->getJson("/api/rooms/{$joinCode2}/state")
            ->assertOk()
            ->assertJsonPath('room.status', 'failed')
            ->assertJsonPath('room.remaining_seconds', 0);

        // Case 3: Submit after timer already expired -> 422 and auto-marks failed
        Carbon::setTestNow(Carbon::parse('2026-12-14 15:30:00'));
        [$joinCode3, $start3] = $this->createAndStartRoom($fe, $be);
        $l1_3 = Challenge::findOrFail($start3['challenges'][0]['id']);

        Carbon::setTestNow(Carbon::parse('2026-12-14 15:40:01'));
        $this->actingAs($fe)
            ->postJson("/api/rooms/{$joinCode3}/challenges/{$l1_3->id}/submit", ['answer' => $l1_3->correct_answer])
            ->assertUnprocessable()
            ->assertJsonPath('room.status', 'failed')
            ->assertJsonPath('room.remaining_seconds', 0);
    }

    public function test_full_four_layer_coop_victory_flow_updates_boss_hp_and_leaderboard(): void
    {
        $this->seed(DatabaseSeeder::class);

        $fe = User::where('email', 'fe@hackmate.vn')->firstOrFail();
        $be = User::where('email', 'be@hackmate.vn')->firstOrFail();

        Carbon::setTestNow(Carbon::parse('2026-12-14 16:00:00'));
        [$joinCode, $startData] = $this->createAndStartRoom($fe, $be, 'Neon Phantoms');

        $layers = Challenge::query()
            ->where('scenario_code', $startData['room']['scenario_code'])
            ->orderBy('order_index')
            ->get()
            ->values();
        [$l1, $l2, $l3, $l4] = [$layers[0], $layers[1], $layers[2], $layers[3]];

        // Layer 1 (FE): 100 -> 75 HP
        Carbon::setTestNow(Carbon::parse('2026-12-14 16:00:40'));
        $this->actingAs($fe)
            ->postJson("/api/rooms/{$joinCode}/challenges/{$l1->id}/submit", ['answer' => ' '.strtolower($l1->correct_answer).' '])
            ->assertOk()
            ->assertJsonPath('correct', true)
            ->assertJsonPath('room.boss_hp', 75)
            ->assertJsonPath('challenges.0.status', 'solved')
            ->assertJsonPath('challenges.1.status', 'unlocked')
            ->assertJsonPath('challenges.2.status', 'locked')
            ->assertJsonPath('challenges.3.status', 'locked');

        // Layer 2 (BE): 75 -> 50 HP
        Carbon::setTestNow(Carbon::parse('2026-12-14 16:01:20'));
        $this->actingAs($be)
            ->postJson("/api/rooms/{$joinCode}/challenges/{$l2->id}/submit", ['answer' => ' '.strtolower($l2->correct_answer).' '])
            ->assertOk()
            ->assertJsonPath('correct', true)
            ->assertJsonPath('room.boss_hp', 50)
            ->assertJsonPath('challenges.1.status', 'solved')
            ->assertJsonPath('challenges.2.status', 'unlocked')
            ->assertJsonPath('challenges.3.status', 'locked');

        // Layer 3 (FE): 50 -> 25 HP
        Carbon::setTestNow(Carbon::parse('2026-12-14 16:02:00'));
        $this->actingAs($fe)
            ->postJson("/api/rooms/{$joinCode}/challenges/{$l3->id}/submit", ['answer' => ' '.strtolower($l3->correct_answer).' '])
            ->assertOk()
            ->assertJsonPath('correct', true)
            ->assertJsonPath('room.boss_hp', 25)
            ->assertJsonPath('challenges.2.status', 'solved')
            ->assertJsonPath('challenges.3.status', 'unlocked');

        // Layer 4 (Boss Dual-Key):
        // Step 4a: BE locks BE shard -> partial lock (status stays playing, boss_hp stays 25)
        $shards = json_decode($l4->correct_answer, true);
        Carbon::setTestNow(Carbon::parse('2026-12-14 16:02:15'));
        $partialResp = $this->actingAs($be)
            ->postJson("/api/rooms/{$joinCode}/challenges/{$l4->id}/submit", ['answer' => ' '.strtolower($shards['backend']).' ']);

        $partialResp->assertOk()
            ->assertJsonPath('correct', true)
            ->assertJsonPath('partial_lock', true)
            ->assertJsonPath('locked_branch', 'backend')
            ->assertJsonPath('boss_defeated', false)
            ->assertJsonPath('penalty_seconds', 0)
            ->assertJsonPath('room.status', 'playing')
            ->assertJsonPath('room.boss_hp', 25)
            ->assertJsonPath('challenges.3.status', 'unlocked')
            ->assertJsonPath('challenges.3.branch_locks.backend.locked', true)
            ->assertJsonPath('challenges.3.branch_locks.frontend.locked', false);

        // BE cannot lock twice (422)
        $this->actingAs($be)
            ->postJson("/api/rooms/{$joinCode}/challenges/{$l4->id}/submit", ['answer' => $shards['backend']])
            ->assertUnprocessable();

        // Step 4b: FE locks FE shard -> 25 -> 0 HP, victory! (450s remaining)
        Carbon::setTestNow(Carbon::parse('2026-12-14 16:02:30'));
        $victoryResp = $this->actingAs($fe)
            ->postJson("/api/rooms/{$joinCode}/challenges/{$l4->id}/submit", ['answer' => ' '.strtolower($shards['frontend']).' ']);

        $victoryResp->assertOk()
            ->assertJsonPath('correct', true)
            ->assertJsonPath('partial_lock', false)
            ->assertJsonPath('boss_defeated', true)
            ->assertJsonPath('penalty_seconds', 0)
            ->assertJsonPath('room.boss_hp', 0)
            ->assertJsonPath('room.status', 'victory')
            ->assertJsonPath('room.remaining_seconds', 450)
            ->assertJsonPath('room.solved_layers', 4)
            ->assertJsonPath('challenges.3.status', 'solved')
            ->assertJsonPath('challenges.3.branch_locks.frontend.locked', true)
            ->assertJsonPath('challenges.3.branch_locks.backend.locked', true);

        // New victory team ranks #1 on leaderboard ahead of HM-V002 (310s) and HM-V001 (245s)
        $this->getJson('/api/leaderboard')
            ->assertOk()
            ->assertJsonCount(3, 'leaderboard')
            ->assertJsonPath('leaderboard.0.join_code', $joinCode)
            ->assertJsonPath('leaderboard.0.team_name', 'Neon Phantoms')
            ->assertJsonPath('leaderboard.0.remaining_seconds', 450)
            ->assertJsonPath('leaderboard.1.join_code', 'HM-V002')
            ->assertJsonPath('leaderboard.2.join_code', 'HM-V001');
    }

    public function test_tactical_hint_unlock_deducts_15s_is_idempotent_and_enforces_guards(): void
    {
        $this->seed(ChallengeSeeder::class);

        $fe = $this->makeUser('fe-hint@hackmate.vn', 'FE Hint');
        $be = $this->makeUser('be-hint@hackmate.vn', 'BE Hint');
        $outsider = $this->makeUser('out-hint@hackmate.vn', 'Outsider');

        Carbon::setTestNow(Carbon::parse('2026-12-14 17:00:00'));
        [$joinCode, $startData] = $this->createAndStartRoom($fe, $be, 'Hint Squad');
        $l1Id = $startData['challenges'][0]['id'];
        $l2Id = $startData['challenges'][1]['id'];

        $this->assertNull($startData['challenges'][0]['hint']);
        $this->assertTrue($startData['challenges'][0]['hint_available']);
        $this->assertFalse($startData['challenges'][0]['hint_unlocked']);

        // Outsider / wrong branch / locked layer guards
        $this->actingAs($outsider)->postJson("/api/rooms/{$joinCode}/challenges/{$l1Id}/hint")->assertForbidden();
        $this->actingAs($be)->postJson("/api/rooms/{$joinCode}/challenges/{$l1Id}/hint")->assertForbidden();
        $this->actingAs($be)->postJson("/api/rooms/{$joinCode}/challenges/{$l2Id}/hint")->assertUnprocessable();

        // FE unlocks L1 hint -> -15s (600 -> 585s), hint revealed, system message added
        $unlockResp = $this->actingAs($fe)
            ->postJson("/api/rooms/{$joinCode}/challenges/{$l1Id}/hint")
            ->assertOk()
            ->assertJsonPath('hint_unlocked', true)
            ->assertJsonPath('penalty_seconds', 15)
            ->assertJsonPath('room.remaining_seconds', 585)
            ->assertJsonPath('challenges.0.hint_unlocked', true);

        $this->assertNotNull($unlockResp->json('challenges.0.hint'));
        $this->assertNotEmpty($unlockResp->json('messages'));

        // Re-unlocking is idempotent (0s penalty)
        $this->actingAs($fe)
            ->postJson("/api/rooms/{$joinCode}/challenges/{$l1Id}/hint")
            ->assertOk()
            ->assertJsonPath('hint_unlocked', true)
            ->assertJsonPath('penalty_seconds', 0)
            ->assertJsonPath('room.remaining_seconds', 585);

        // Unlocking hint with <= 15s left marks room failed
        Carbon::setTestNow(Carbon::parse('2026-12-14 17:09:32')); // 13s remaining before 17:09:45
        $this->actingAs($fe)
            ->postJson("/api/rooms/{$joinCode}/challenges/{$l1Id}/submit", ['answer' => Challenge::findOrFail($l1Id)->correct_answer])
            ->assertOk();

        $this->actingAs($be)
            ->postJson("/api/rooms/{$joinCode}/challenges/{$l2Id}/hint")
            ->assertOk()
            ->assertJsonPath('hint_unlocked', false)
            ->assertJsonPath('penalty_seconds', 15)
            ->assertJsonPath('room.status', 'failed')
            ->assertJsonPath('room.remaining_seconds', 0);
    }

    public function test_team_messages_support_chat_and_ping_sync_and_reject_outsiders_or_finished_rooms(): void
    {
        $this->seed(ChallengeSeeder::class);

        $fe = $this->makeUser('fe-chat@hackmate.vn', 'FE Chat');
        $be = $this->makeUser('be-chat@hackmate.vn', 'BE Chat');
        $outsider = $this->makeUser('out-chat@hackmate.vn', 'Outsider Chat');

        [$joinCode, $startData] = $this->createAndStartRoom($fe, $be, 'Comms Team');

        // Validation & outsider guards
        $this->actingAs($outsider)
            ->postJson("/api/rooms/{$joinCode}/messages", ['type' => 'chat', 'body' => 'Sneak'])
            ->assertForbidden();

        $this->actingAs($fe)
            ->postJson("/api/rooms/{$joinCode}/messages", ['type' => 'invalid', 'body' => 'Hello'])
            ->assertUnprocessable();

        $this->actingAs($fe)
            ->postJson("/api/rooms/{$joinCode}/messages", ['type' => 'chat', 'body' => '   '])
            ->assertUnprocessable();

        // Send chat & quick ping
        $this->actingAs($fe)
            ->postJson("/api/rooms/{$joinCode}/messages", [
                'type' => 'ping',
                'body' => 'Đang lọc log/config...',
            ])
            ->assertCreated()
            ->assertJsonPath('message_item.branch_code', 'frontend')
            ->assertJsonPath('message_item.type', 'ping');

        $this->actingAs($be)
            ->postJson("/api/rooms/{$joinCode}/messages", [
                'type' => 'chat',
                'body' => 'Thấy allowed_origins đang đặt wildcard * kèm credentials true!',
            ])
            ->assertCreated()
            ->assertJsonPath('message_item.branch_code', 'backend')
            ->assertJsonPath('message_item.type', 'chat');

        $stateResp = $this->actingAs($fe)->getJson("/api/rooms/{$joinCode}/state")->assertOk();
        $this->assertCount(2, $stateResp->json('messages'));

        // Finish game via timeout -> messaging blocked (422)
        Carbon::setTestNow(now()->addMinutes(11));
        $this->actingAs($fe)->getJson("/api/rooms/{$joinCode}/state")->assertOk()->assertJsonPath('room.status', 'failed');

        $this->actingAs($fe)
            ->postJson("/api/rooms/{$joinCode}/messages", ['type' => 'chat', 'body' => 'Late message'])
            ->assertUnprocessable();
    }

    private function makeUser(string $email, string $name): User
    {
        return User::create([
            'name' => $name,
            'email' => $email,
            'password' => Hash::make('password'),
        ]);
    }

    /**
     * @return array{0: string, 1: array<string, mixed>}
     */
    private function createAndStartRoom(User $host, User $teammate, string $teamName = 'Test Team'): array
    {
        $joinCode = $this->actingAs($host)->postJson('/api/rooms', [
            'team_name' => $teamName,
        ])->assertCreated()->json('room.join_code');

        $this->actingAs($teammate)->postJson('/api/rooms/join', [
            'join_code' => $joinCode,
        ])->assertOk();

        $startData = $this->actingAs($host)->postJson("/api/rooms/{$joinCode}/start")
            ->assertOk()
            ->json();

        return [$joinCode, $startData];
    }

    private function assertNoSecretsLeaked(string $rawJson, ?string $bossAnswer = null): void
    {
        $this->assertStringNotContainsString('correct_answer', $rawJson);
        $this->assertStringNotContainsString('intel_map', $rawJson);
        if ($bossAnswer !== null) {
            $this->assertStringNotContainsString($bossAnswer, $rawJson);
        }
    }
}
