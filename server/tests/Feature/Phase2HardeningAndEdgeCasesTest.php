<?php

namespace Tests\Feature;

use App\Models\Challenge;
use App\Models\Room;
use App\Models\RoomMember;
use App\Models\User;
use Database\Seeders\ChallengeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class Phase2HardeningAndEdgeCasesTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        DB::disableQueryLog();
        DB::flushQueryLog();
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_validation_boundaries_and_type_fuzzing_never_return_500(): void
    {
        $this->seed(ChallengeSeeder::class);

        // Register validation & array-type fuzzing
        $this->postJson('/api/register', [
            'name' => ['ArrayName'],
            'email' => ['array@hackmate.vn'],
            'password' => 'secret123',
        ])->assertUnprocessable()->assertJsonValidationErrors(['name', 'email']);

        $this->postJson('/api/register', [
            'name' => '   ',
            'email' => 'valid@hackmate.vn',
            'password' => '12345',
        ])->assertUnprocessable()->assertJsonValidationErrors(['name', 'password']);

        $this->postJson('/api/register', [
            'name' => str_repeat('a', 121),
            'email' => 'valid2@hackmate.vn',
            'password' => 'secret123',
            'password_confirmation' => null,
        ])->assertUnprocessable()->assertJsonValidationErrors(['name', 'password']);

        $this->postJson('/api/register', [
            'name' => 'Valid Name',
            'email' => 'valid3@hackmate.vn',
            'password' => 'secret123',
            'password_confirmation' => '',
        ])->assertUnprocessable()->assertJsonValidationErrors(['password']);

        // Login validation & array-type fuzzing
        $this->postJson('/api/login', [
            'email' => ['fe@hackmate.vn'],
        ])->assertUnprocessable()->assertJsonValidationErrors(['email', 'password']);

        // Rooms, Join & Submit auth checks (before actingAs)
        $fe1 = Challenge::where('code', 'FE-1')->firstOrFail();
        $boss = Challenge::where('code', 'BOSS-FINAL')->firstOrFail();

        $this->postJson('/api/rooms', ['team_name' => 'Team'])->assertUnauthorized();
        $this->postJson('/api/rooms/join', ['join_code' => 'HM-1234'])->assertUnauthorized();
        $this->postJson("/api/rooms/HM-NONE/challenges/{$fe1->id}/submit", ['answer' => 'A'])
            ->assertUnauthorized();

        $fe = $this->makeUser('fe@hackmate.vn', 'FE');
        $be = $this->makeUser('be@hackmate.vn', 'BE');

        $this->actingAs($fe)->postJson('/api/rooms', ['team_name' => ['ArrayTeam']])
            ->assertUnprocessable()->assertJsonValidationErrors(['team_name']);
        $this->actingAs($fe)->postJson('/api/rooms', ['team_name' => 'A'])
            ->assertUnprocessable()->assertJsonValidationErrors(['team_name']);
        $this->actingAs($fe)->postJson('/api/rooms', ['team_name' => '   '])
            ->assertUnprocessable()->assertJsonValidationErrors(['team_name']);
        $this->actingAs($fe)->postJson('/api/rooms', ['team_name' => str_repeat('x', 121)])
            ->assertUnprocessable()->assertJsonValidationErrors(['team_name']);

        $this->actingAs($fe)->postJson('/api/rooms/join', ['join_code' => ['HM-1234']])
            ->assertUnprocessable()->assertJsonValidationErrors(['join_code']);
        $this->actingAs($fe)->postJson('/api/rooms/join', ['join_code' => '   '])
            ->assertUnprocessable()->assertJsonValidationErrors(['join_code']);
        $this->actingAs($fe)->postJson('/api/rooms/join', ['join_code' => 'HM-TOOLONGCODE'])
            ->assertUnprocessable()->assertJsonValidationErrors(['join_code']);

        // Submit validation + 404 + state guards
        $waitingRoom = $this->actingAs($fe)->postJson('/api/rooms', ['team_name' => 'Waiting Squad'])
            ->assertCreated()->json('room.join_code');

        $this->actingAs($fe)->postJson("/api/rooms/{$waitingRoom}/challenges/{$fe1->id}/submit", ['answer' => ''])
            ->assertUnprocessable()->assertJsonValidationErrors(['answer']);
        $this->actingAs($fe)->postJson("/api/rooms/{$waitingRoom}/challenges/{$fe1->id}/submit", ['answer' => '   '])
            ->assertUnprocessable()->assertJsonValidationErrors(['answer']);
        $this->actingAs($fe)->postJson("/api/rooms/{$waitingRoom}/challenges/{$fe1->id}/submit", ['answer' => str_repeat('z', 501)])
            ->assertUnprocessable()->assertJsonValidationErrors(['answer']);

        $this->actingAs($fe)->postJson("/api/rooms/HM-NOPE/challenges/{$fe1->id}/submit", ['answer' => 'A'])
            ->assertNotFound();
        $this->actingAs($fe)->postJson("/api/rooms/{$waitingRoom}/challenges/999999/submit", ['answer' => 'A'])
            ->assertNotFound();

        // Waiting room submit blocked (422)
        $this->actingAs($fe)->postJson("/api/rooms/{$waitingRoom}/challenges/{$fe1->id}/submit", ['answer' => 'A'])
            ->assertUnprocessable();

        // Challenge not seeded in room -> 404
        $this->actingAs($be)->postJson('/api/rooms/join', ['join_code' => $waitingRoom])->assertOk();
        $this->actingAs($fe)->postJson("/api/rooms/{$waitingRoom}/start")->assertOk();

        $extraChallenge = Challenge::create([
            'code' => 'EXTRA-1',
            'branch_code' => 'frontend',
            'order_index' => 9,
            'title' => 'Extra',
            'topic' => 'Extra',
            'prompt' => 'Extra',
            'question_type' => 'text_flag',
            'correct_answer' => 'EXTRA',
        ]);

        $this->actingAs($fe)->postJson("/api/rooms/{$waitingRoom}/challenges/{$extraChallenge->id}/submit", ['answer' => 'EXTRA'])
            ->assertNotFound();

        // Victory room submit blocked (422)
        $be1 = Challenge::where('code', 'BE-1')->firstOrFail();
        $this->actingAs($fe)->postJson("/api/rooms/{$waitingRoom}/challenges/{$fe1->id}/submit", ['answer' => 'A'])->assertOk();
        $this->actingAs($be)->postJson("/api/rooms/{$waitingRoom}/challenges/{$be1->id}/submit", ['answer' => 'Authorization'])->assertOk();
        $this->actingAs($fe)->postJson("/api/rooms/{$waitingRoom}/challenges/{$boss->id}/submit", ['answer' => 'KILL-CYBER404-LOCK84'])
            ->assertOk()->assertJsonPath('room.status', 'victory');

        $this->actingAs($fe)->postJson("/api/rooms/{$waitingRoom}/challenges/{$boss->id}/submit", ['answer' => 'KILL-CYBER404-LOCK84'])
            ->assertUnprocessable();
    }

    public function test_sanctum_token_ttl_expiration_and_multi_token_isolation(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-14 15:00:00'));

        $user = $this->makeUser('ttl@hackmate.vn', 'TTL User');

        $tokenA = $this->postJson('/api/login', [
            'email' => 'ttl@hackmate.vn',
            'password' => 'password',
        ])->assertOk()->json('token');

        $tokenB = $this->postJson('/api/login', [
            'email' => 'ttl@hackmate.vn',
            'password' => 'password',
        ])->assertOk()->json('token');

        // Logout with Token A only revokes Token A; Token B remains valid
        $this->withToken($tokenA)->postJson('/api/logout')->assertOk();

        app('auth')->forgetGuards();
        $this->withToken($tokenA)->getJson('/api/me')->assertUnauthorized();

        app('auth')->forgetGuards();
        $this->withToken($tokenB)->getJson('/api/me')->assertOk()->assertJsonPath('user.id', $user->id);

        // At +10079 minutes (just under 7-day TTL), Token B is still active
        Carbon::setTestNow(Carbon::parse('2026-12-14 15:00:00')->addMinutes(10079));
        app('auth')->forgetGuards();
        $this->withToken($tokenB)->getJson('/api/me')->assertOk();

        // At +10081 minutes (past 10080-min TTL), Token B expires
        Carbon::setTestNow(Carbon::parse('2026-12-14 15:00:00')->addMinutes(10081));
        app('auth')->forgetGuards();
        $this->withToken($tokenB)->getJson('/api/me')->assertUnauthorized();
    }

    public function test_cors_allows_configured_origins_and_rejects_untrusted_origin(): void
    {
        $allowed = $this->withHeaders([
            'Origin' => 'http://127.0.0.1:5173',
            'Access-Control-Request-Method' => 'POST',
        ])->options('/api/login');

        $this->assertContains($allowed->getStatusCode(), [200, 204]);
        $allowed->assertHeader('Access-Control-Allow-Origin', 'http://127.0.0.1:5173');

        $blocked = $this->withHeaders([
            'Origin' => 'https://evil.example.com',
            'Access-Control-Request-Method' => 'POST',
        ])->options('/api/login');

        $this->assertNull($blocked->headers->get('Access-Control-Allow-Origin'));
    }

    public function test_penalty_time_boundaries_failed_held_intel_cleanup_fe_boss_kill_and_leaderboard_resilience(): void
    {
        $this->seed(ChallengeSeeder::class);

        $fe = $this->makeUser('fe@hackmate.vn', 'Frontend Host');
        $be = $this->makeUser('be@hackmate.vn', 'Backend Mate');

        $fe1 = Challenge::where('code', 'FE-1')->firstOrFail();
        $be1 = Challenge::where('code', 'BE-1')->firstOrFail();
        $boss = Challenge::where('code', 'BOSS-FINAL')->firstOrFail();

        // Boundary 1: 31s remaining -> wrong answer (-30s) -> 1s left and still playing
        Carbon::setTestNow(Carbon::parse('2026-12-14 15:00:00'));
        $code1 = $this->createAndStartRoom($fe, $be, 'Boundary 31s');

        Carbon::setTestNow(Carbon::parse('2026-12-14 15:09:29')); // 31s left before 15:10:00
        $this->actingAs($fe)
            ->postJson("/api/rooms/{$code1}/challenges/{$fe1->id}/submit", ['answer' => 'B'])
            ->assertOk()
            ->assertJsonPath('correct', false)
            ->assertJsonPath('room.status', 'playing')
            ->assertJsonPath('room.remaining_seconds', 1);

        // Boundary 2: exactly 30s remaining -> wrong answer (-30s) -> 0s, failed, held_intel cleared
        Carbon::setTestNow(Carbon::parse('2026-12-14 15:20:00'));
        $code2 = $this->createAndStartRoom($fe, $be, 'Boundary 30s');

        Carbon::setTestNow(Carbon::parse('2026-12-14 15:29:30')); // 30s left before 15:30:00
        $this->actingAs($fe)
            ->postJson("/api/rooms/{$code2}/challenges/{$fe1->id}/submit", ['answer' => 'B'])
            ->assertOk()
            ->assertJsonPath('correct', false)
            ->assertJsonPath('room.status', 'failed')
            ->assertJsonPath('room.remaining_seconds', 0)
            ->assertJsonCount(0, 'held_intel');

        // Failed room cannot accept further submits
        $this->actingAs($be)
            ->postJson("/api/rooms/{$code2}/challenges/{$be1->id}/submit", ['answer' => 'Authorization'])
            ->assertUnprocessable();

        // Boundary 3: timeout via GET /state also clears held_intel
        Carbon::setTestNow(Carbon::parse('2026-12-14 15:40:00'));
        $code3 = $this->createAndStartRoom($fe, $be, 'Timeout Intel');

        Carbon::setTestNow(Carbon::parse('2026-12-14 15:50:00'));
        $this->actingAs($be)
            ->getJson("/api/rooms/{$code3}/state")
            ->assertOk()
            ->assertJsonPath('room.status', 'failed')
            ->assertJsonPath('room.remaining_seconds', 0)
            ->assertJsonCount(0, 'held_intel');

        // Frontend Host kills BOSS-FINAL after 1 wrong attempt on FE-1 -> attempts=2, wrong_attempts=1
        Carbon::setTestNow(Carbon::parse('2026-12-14 16:00:00'));
        $code4 = $this->createAndStartRoom($fe, $be, 'FE Boss Killer');

        Carbon::setTestNow(Carbon::parse('2026-12-14 16:01:00'));
        $this->actingAs($fe)
            ->postJson("/api/rooms/{$code4}/challenges/{$fe1->id}/submit", ['answer' => 'D'])
            ->assertOk()
            ->assertJsonPath('room.wrong_attempts', 1);

        Carbon::setTestNow(Carbon::parse('2026-12-14 16:01:30'));
        $this->actingAs($fe)
            ->postJson("/api/rooms/{$code4}/challenges/{$fe1->id}/submit", ['answer' => 'A'])
            ->assertOk()
            ->assertJsonPath('challenges.0.attempts', 2)
            ->assertJsonPath('challenges.0.status', 'solved');

        $this->actingAs($be)
            ->postJson("/api/rooms/{$code4}/challenges/{$be1->id}/submit", ['answer' => 'Authorization'])
            ->assertOk();

        Carbon::setTestNow(Carbon::parse('2026-12-14 16:02:00')); // 600 - 30 (penalty) - 120 (elapsed) = 450
        $this->actingAs($fe)
            ->postJson("/api/rooms/{$code4}/challenges/{$boss->id}/submit", ['answer' => 'KILL-CYBER404-LOCK84'])
            ->assertOk()
            ->assertJsonPath('room.status', 'victory')
            ->assertJsonPath('room.boss_hp', 0)
            ->assertJsonPath('room.wrong_attempts', 1)
            ->assertJsonPath('room.remaining_seconds', 450);

        // Leaderboard caps at 20 rows and remains valid after deleting a host user
        $tempHost = $this->makeUser('deleted-host@hackmate.vn', 'Deleted Host');
        $tempMate = $this->makeUser('kept-mate@hackmate.vn', 'Kept Mate');

        for ($i = 1; $i <= 22; $i++) {
            $room = Room::create([
                'host_id' => $i === 1 ? $tempHost->id : $fe->id,
                'join_code' => sprintf('HM-LB%02d', $i),
                'team_name' => "Team {$i}",
                'status' => 'victory',
                'boss_hp' => 0,
                'wrong_attempts' => 0,
                'remaining_seconds' => 100 + $i,
                'started_at' => now()->subMinutes(10),
                'ends_at' => now(),
                'finished_at' => now()->subSeconds(100 + $i),
            ]);
            RoomMember::create([
                'room_id' => $room->id,
                'user_id' => $i === 1 ? $tempHost->id : $fe->id,
                'branch_code' => 'frontend',
                'joined_at' => now()->subMinutes(11),
            ]);
            RoomMember::create([
                'room_id' => $room->id,
                'user_id' => $i === 1 ? $tempMate->id : $be->id,
                'branch_code' => 'backend',
                'joined_at' => now()->subMinutes(11),
            ]);
        }

        $tempHost->delete();

        $this->getJson('/api/leaderboard')
            ->assertOk()
            ->assertJsonCount(20, 'leaderboard')
            ->assertJsonPath('leaderboard.0.join_code', $code4);
    }

    public function test_mysql_for_update_locks_and_no_n_plus_one_queries(): void
    {
        $this->seed(ChallengeSeeder::class);

        $fe = $this->makeUser('fe-sql@hackmate.vn', 'FE SQL');
        $be = $this->makeUser('be-sql@hackmate.vn', 'BE SQL');
        $fe1 = Challenge::where('code', 'FE-1')->firstOrFail();

        $joinCode = $this->actingAs($fe)->postJson('/api/rooms', [
            'team_name' => 'SQL Lock Team',
        ])->assertCreated()->json('room.join_code');

        // 1. join uses FOR UPDATE
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->actingAs($be)->postJson('/api/rooms/join', ['join_code' => $joinCode])->assertOk();
        $joinSql = collect(DB::getQueryLog())->pluck('query')->implode("\n");
        $this->assertMatchesRegularExpression('/for update/i', $joinSql);

        // 2. start uses FOR UPDATE
        DB::flushQueryLog();
        $this->actingAs($fe)->postJson("/api/rooms/{$joinCode}/start")->assertOk();
        $startSql = collect(DB::getQueryLog())->pluck('query')->implode("\n");
        $this->assertMatchesRegularExpression('/for update/i', $startSql);

        // 3. state uses constant queries (no N+1)
        DB::flushQueryLog();
        $this->actingAs($fe)->getJson("/api/rooms/{$joinCode}/state")->assertOk();
        $stateQueries = DB::getQueryLog();
        $this->assertLessThanOrEqual(7, count($stateQueries));

        // 4. submit uses FOR UPDATE
        DB::flushQueryLog();
        $this->actingAs($fe)->postJson("/api/rooms/{$joinCode}/challenges/{$fe1->id}/submit", ['answer' => 'A'])
            ->assertOk();
        $submitSql = collect(DB::getQueryLog())->pluck('query')->implode("\n");
        $this->assertMatchesRegularExpression('/for update/i', $submitSql);

        // 5. state timeout uses FOR UPDATE
        Carbon::setTestNow(now()->addSeconds(605));
        DB::flushQueryLog();
        $this->actingAs($fe)->getJson("/api/rooms/{$joinCode}/state")
            ->assertOk()
            ->assertJsonPath('room.status', 'failed');
        $timeoutSql = collect(DB::getQueryLog())->pluck('query')->implode("\n");
        $this->assertMatchesRegularExpression('/for update/i', $timeoutSql);

        // 6. leaderboard with 15 victory rooms (30 members) uses <= 3 SQL queries (no N+1)
        for ($i = 1; $i <= 15; $i++) {
            $room = Room::create([
                'host_id' => $fe->id,
                'join_code' => sprintf('HM-N1%02d', $i),
                'team_name' => "N1 Team {$i}",
                'status' => 'victory',
                'boss_hp' => 0,
                'wrong_attempts' => 0,
                'remaining_seconds' => 200 + $i,
                'started_at' => now()->subMinutes(10),
                'ends_at' => now(),
                'finished_at' => now()->subSeconds(200 + $i),
            ]);
            RoomMember::create([
                'room_id' => $room->id,
                'user_id' => $fe->id,
                'branch_code' => 'frontend',
                'joined_at' => now()->subMinutes(11),
            ]);
            RoomMember::create([
                'room_id' => $room->id,
                'user_id' => $be->id,
                'branch_code' => 'backend',
                'joined_at' => now()->subMinutes(11),
            ]);
        }

        DB::flushQueryLog();
        $this->getJson('/api/leaderboard')->assertOk()->assertJsonCount(15, 'leaderboard');
        $leaderboardQueries = DB::getQueryLog();
        $this->assertLessThanOrEqual(3, count($leaderboardQueries));
    }

    private function makeUser(string $email, string $name): User
    {
        return User::create([
            'name' => $name,
            'email' => $email,
            'password' => Hash::make('password'),
        ]);
    }

    private function createAndStartRoom(User $host, User $teammate, string $teamName): string
    {
        $joinCode = $this->actingAs($host)->postJson('/api/rooms', [
            'team_name' => $teamName,
        ])->assertCreated()->json('room.join_code');

        $this->actingAs($teammate)->postJson('/api/rooms/join', [
            'join_code' => $joinCode,
        ])->assertOk();

        $this->actingAs($host)->postJson("/api/rooms/{$joinCode}/start")
            ->assertOk();

        return $joinCode;
    }
}
