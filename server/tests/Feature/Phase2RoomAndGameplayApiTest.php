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

    public function test_state_idor_protection_and_start_room_guards(): void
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

        // Host starts with 2 players -> FE-1 & BE-1 unlocked, BOSS-FINAL locked
        $startResponse = $this->actingAs($host)
            ->postJson('/api/rooms/'.strtolower($joinCode).'/start');

        $startResponse->assertOk()
            ->assertJsonPath('room.status', 'playing')
            ->assertJsonPath('room.boss_hp', 100)
            ->assertJsonCount(3, 'challenges')
            ->assertJsonPath('challenges.0.code', 'FE-1')
            ->assertJsonPath('challenges.0.status', 'unlocked')
            ->assertJsonPath('challenges.1.code', 'BE-1')
            ->assertJsonPath('challenges.1.status', 'unlocked')
            ->assertJsonPath('challenges.2.code', 'BOSS-FINAL')
            ->assertJsonPath('challenges.2.status', 'locked');

        // Cannot start again once playing
        $this->actingAs($host)
            ->postJson("/api/rooms/{$joinCode}/start")
            ->assertUnprocessable();

        // Outsider cannot join a playing room
        $this->actingAs($outsider)->postJson('/api/rooms/join', [
            'join_code' => $joinCode,
        ])->assertUnprocessable();
    }

    public function test_state_and_submit_never_leak_answers_or_intel_map_and_enforce_asymmetric_intel(): void
    {
        $this->seed(ChallengeSeeder::class);

        $fe = $this->makeUser('fe@hackmate.vn', 'Frontend');
        $be = $this->makeUser('be@hackmate.vn', 'Backend');

        [$joinCode] = $this->createAndStartRoom($fe, $be);

        $feState = $this->actingAs($fe)->getJson("/api/rooms/{$joinCode}/state")->assertOk();
        $beState = $this->actingAs($be)->getJson("/api/rooms/{$joinCode}/state")->assertOk();

        $this->assertNoSecretsLeaked($feState->getContent());
        $this->assertNoSecretsLeaked($beState->getContent());

        // FE sees only BE-1's clue (client/src/api/client.js), never FE-1's clue (config/cors.php) or locked BOSS-FINAL
        $feIntel = $feState->json('held_intel');
        $this->assertCount(1, $feIntel);
        $this->assertSame('BE-1', $feIntel[0]['challenge_code']);
        $this->assertStringContainsString('client/src/api/client.js', $feIntel[0]['content']);
        $this->assertStringNotContainsString('config/cors.php', $feState->getContent());
        $this->assertStringNotContainsString('CYBER404', $feState->getContent());
        $this->assertStringNotContainsString('LOCK84', $feState->getContent());

        // BE sees only FE-1's clue (config/cors.php), never BE-1's clue
        $beIntel = $beState->json('held_intel');
        $this->assertCount(1, $beIntel);
        $this->assertSame('FE-1', $beIntel[0]['challenge_code']);
        $this->assertStringContainsString('config/cors.php', $beIntel[0]['content']);
        $this->assertStringNotContainsString('client/src/api/client.js', $beState->getContent());

        $fe1 = Challenge::where('code', 'FE-1')->firstOrFail();
        $be1 = Challenge::where('code', 'BE-1')->firstOrFail();

        // Solve FE-1 -> its clue disappears from BE's held_intel
        $feSubmit = $this->actingAs($fe)
            ->postJson("/api/rooms/{$joinCode}/challenges/{$fe1->id}/submit", ['answer' => 'A'])
            ->assertOk();
        $this->assertNoSecretsLeaked($feSubmit->getContent());

        $beStateAfterFe1 = $this->actingAs($be)->getJson("/api/rooms/{$joinCode}/state")->assertOk();
        $this->assertCount(0, $beStateAfterFe1->json('held_intel'));

        // Solve BE-1 -> BOSS-FINAL unlocks -> each branch gets only its own boss fragment
        $beSubmit = $this->actingAs($be)
            ->postJson("/api/rooms/{$joinCode}/challenges/{$be1->id}/submit", ['answer' => 'Authorization'])
            ->assertOk();
        $this->assertNoSecretsLeaked($beSubmit->getContent());

        $feBossState = $this->actingAs($fe)->getJson("/api/rooms/{$joinCode}/state")->assertOk();
        $beBossState = $this->actingAs($be)->getJson("/api/rooms/{$joinCode}/state")->assertOk();

        $this->assertNoSecretsLeaked($feBossState->getContent());
        $this->assertNoSecretsLeaked($beBossState->getContent());

        $this->assertCount(1, $feBossState->json('held_intel'));
        $this->assertSame('BOSS-FINAL', $feBossState->json('held_intel.0.challenge_code'));
        $this->assertStringContainsString('CYBER404', $feBossState->json('held_intel.0.content'));
        $this->assertStringNotContainsString('LOCK84', $feBossState->getContent());

        $this->assertCount(1, $beBossState->json('held_intel'));
        $this->assertSame('BOSS-FINAL', $beBossState->json('held_intel.0.challenge_code'));
        $this->assertStringContainsString('LOCK84', $beBossState->json('held_intel.0.content'));
        $this->assertStringNotContainsString('CYBER404', $beBossState->getContent());
    }

    public function test_submit_enforces_branch_lock_solved_and_outsider_guards(): void
    {
        $this->seed(ChallengeSeeder::class);

        $fe = $this->makeUser('fe@hackmate.vn', 'Frontend');
        $be = $this->makeUser('be@hackmate.vn', 'Backend');
        $outsider = $this->makeUser('outsider@hackmate.vn', 'Outsider');

        [$joinCode] = $this->createAndStartRoom($fe, $be);

        $fe1 = Challenge::where('code', 'FE-1')->firstOrFail();
        $be1 = Challenge::where('code', 'BE-1')->firstOrFail();
        $boss = Challenge::where('code', 'BOSS-FINAL')->firstOrFail();

        // Outsider cannot submit
        $this->actingAs($outsider)
            ->postJson("/api/rooms/{$joinCode}/challenges/{$fe1->id}/submit", ['answer' => 'A'])
            ->assertForbidden();

        // Cross-branch submission blocked
        $this->actingAs($fe)
            ->postJson("/api/rooms/{$joinCode}/challenges/{$be1->id}/submit", ['answer' => 'Authorization'])
            ->assertForbidden();

        $this->actingAs($be)
            ->postJson("/api/rooms/{$joinCode}/challenges/{$fe1->id}/submit", ['answer' => 'A'])
            ->assertForbidden();

        // Locked challenge blocked
        $this->actingAs($fe)
            ->postJson("/api/rooms/{$joinCode}/challenges/{$boss->id}/submit", ['answer' => 'KILL-CYBER404-LOCK84'])
            ->assertUnprocessable();

        // Solve FE-1, then re-submitting FE-1 blocked
        $this->actingAs($fe)
            ->postJson("/api/rooms/{$joinCode}/challenges/{$fe1->id}/submit", ['answer' => 'A'])
            ->assertOk();

        $this->actingAs($fe)
            ->postJson("/api/rooms/{$joinCode}/challenges/{$fe1->id}/submit", ['answer' => 'A'])
            ->assertUnprocessable();
    }

    public function test_wrong_submit_applies_30s_penalty_and_timeout_marks_room_failed(): void
    {
        $this->seed(ChallengeSeeder::class);

        $fe = $this->makeUser('fe@hackmate.vn', 'Frontend');
        $be = $this->makeUser('be@hackmate.vn', 'Backend');
        $fe1 = Challenge::where('code', 'FE-1')->firstOrFail();

        // Case 1: Wrong answer penalty (-30s) and running clock down to 0 -> failed
        Carbon::setTestNow(Carbon::parse('2026-12-14 15:00:00'));
        [$joinCode1] = $this->createAndStartRoom($fe, $be);

        $wrongResp = $this->actingAs($fe)
            ->postJson("/api/rooms/{$joinCode1}/challenges/{$fe1->id}/submit", ['answer' => 'B']);

        $wrongResp->assertOk()
            ->assertJsonPath('correct', false)
            ->assertJsonPath('penalty_seconds', 30)
            ->assertJsonPath('room.wrong_attempts', 1)
            ->assertJsonPath('room.remaining_seconds', 570)
            ->assertJsonPath('room.status', 'playing');
        $this->assertNoSecretsLeaked($wrongResp->getContent());

        // Advance to 20s remaining before penalized ends_at (15:09:30)
        Carbon::setTestNow(Carbon::parse('2026-12-14 15:09:10'));

        $fatalWrongResp = $this->actingAs($fe)
            ->postJson("/api/rooms/{$joinCode1}/challenges/{$fe1->id}/submit", ['answer' => 'C']);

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
        [$joinCode3] = $this->createAndStartRoom($fe, $be);

        Carbon::setTestNow(Carbon::parse('2026-12-14 15:40:01'));
        $this->actingAs($fe)
            ->postJson("/api/rooms/{$joinCode3}/challenges/{$fe1->id}/submit", ['answer' => 'A'])
            ->assertUnprocessable()
            ->assertJsonPath('room.status', 'failed')
            ->assertJsonPath('room.remaining_seconds', 0);
    }

    public function test_full_coop_victory_flow_updates_boss_hp_and_leaderboard(): void
    {
        $this->seed(DatabaseSeeder::class);

        $fe = User::where('email', 'fe@hackmate.vn')->firstOrFail();
        $be = User::where('email', 'be@hackmate.vn')->firstOrFail();

        Carbon::setTestNow(Carbon::parse('2026-12-14 16:00:00'));
        [$joinCode] = $this->createAndStartRoom($fe, $be, 'Neon Phantoms');

        $fe1 = Challenge::where('code', 'FE-1')->firstOrFail();
        $be1 = Challenge::where('code', 'BE-1')->firstOrFail();
        $boss = Challenge::where('code', 'BOSS-FINAL')->firstOrFail();

        // Solve FE-1 with lowercase + surrounding spaces
        Carbon::setTestNow(Carbon::parse('2026-12-14 16:01:00'));
        $this->actingAs($fe)
            ->postJson("/api/rooms/{$joinCode}/challenges/{$fe1->id}/submit", ['answer' => '  a  '])
            ->assertOk()
            ->assertJsonPath('correct', true)
            ->assertJsonPath('challenges.0.status', 'solved')
            ->assertJsonPath('challenges.2.status', 'locked');

        // Solve BE-1 with case-insensitive + whitespace -> unlocks BOSS-FINAL
        Carbon::setTestNow(Carbon::parse('2026-12-14 16:02:00'));
        $this->actingAs($be)
            ->postJson("/api/rooms/{$joinCode}/challenges/{$be1->id}/submit", ['answer' => '  authorization  '])
            ->assertOk()
            ->assertJsonPath('correct', true)
            ->assertJsonPath('challenges.1.status', 'solved')
            ->assertJsonPath('challenges.2.status', 'unlocked');

        // Either teammate can deliver final kill code (450s remaining)
        Carbon::setTestNow(Carbon::parse('2026-12-14 16:02:30'));
        $victoryResp = $this->actingAs($be)
            ->postJson("/api/rooms/{$joinCode}/challenges/{$boss->id}/submit", ['answer' => ' kill-cyber404-lock84 ']);

        $victoryResp->assertOk()
            ->assertJsonPath('correct', true)
            ->assertJsonPath('penalty_seconds', 0)
            ->assertJsonPath('room.boss_hp', 0)
            ->assertJsonPath('room.status', 'victory')
            ->assertJsonPath('room.remaining_seconds', 450)
            ->assertJsonPath('challenges.2.status', 'solved');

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

    private function makeUser(string $email, string $name): User
    {
        return User::create([
            'name' => $name,
            'email' => $email,
            'password' => Hash::make('password'),
        ]);
    }

    /**
     * @return array{0: string}
     */
    private function createAndStartRoom(User $host, User $teammate, string $teamName = 'Test Team'): array
    {
        $joinCode = $this->actingAs($host)->postJson('/api/rooms', [
            'team_name' => $teamName,
        ])->assertCreated()->json('room.join_code');

        $this->actingAs($teammate)->postJson('/api/rooms/join', [
            'join_code' => $joinCode,
        ])->assertOk();

        $this->actingAs($host)->postJson("/api/rooms/{$joinCode}/start")
            ->assertOk();

        return [$joinCode];
    }

    private function assertNoSecretsLeaked(string $rawJson): void
    {
        $this->assertStringNotContainsString('correct_answer', $rawJson);
        $this->assertStringNotContainsString('intel_map', $rawJson);
        $this->assertStringNotContainsString('KILL-CYBER404-LOCK84', $rawJson);
    }
}
