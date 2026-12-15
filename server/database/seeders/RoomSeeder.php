<?php

namespace Database\Seeders;

use App\Models\Challenge;
use App\Models\Room;
use App\Models\RoomChallengeState;
use App\Models\RoomMember;
use App\Models\User;
use Illuminate\Database\Seeder;

class RoomSeeder extends Seeder
{
    public const TIME_LIMIT_SECONDS = 600;

    public const WRONG_PENALTY_SECONDS = 30;

    /**
     * Seed 2 phòng mẫu đã chiến thắng (status = 'victory') với 2 kịch bản 4 lớp khóa khác nhau.
     */
    public function run(): void
    {
        $usersByEmail = User::query()->get()->keyBy('email');
        $challengesByScenario = Challenge::query()
            ->orderBy('order_index')
            ->get()
            ->groupBy('scenario_code');

        if ($challengesByScenario->isEmpty()) {
            return;
        }

        $rooms = [
            [
                'join_code' => 'HM-V001',
                'host_email' => 'fe@hackmate.vn',
                'team_name' => 'Cyber Ducks',
                'scenario_code' => 'OP-FIREWALL',
                'wrong_attempts' => 1,
                'remaining_seconds' => 245,
                'hours_ago' => 6,
                'members' => [
                    ['email' => 'fe@hackmate.vn', 'branch_code' => 'frontend'],
                    ['email' => 'be@hackmate.vn', 'branch_code' => 'backend'],
                ],
            ],
            [
                'join_code' => 'HM-V002',
                'host_email' => 'anh.pham@hackmate.vn',
                'team_name' => 'NullPointer Squad',
                'scenario_code' => 'OP-TOKENSTORM',
                'wrong_attempts' => 0,
                'remaining_seconds' => 310,
                'hours_ago' => 4,
                'members' => [
                    ['email' => 'anh.pham@hackmate.vn', 'branch_code' => 'frontend'],
                    ['email' => 'nam.vo@hackmate.vn', 'branch_code' => 'backend'],
                ],
            ],
        ];

        foreach ($rooms as $entry) {
            $host = $usersByEmail->get($entry['host_email']);
            $scenarioChallenges = $challengesByScenario->get($entry['scenario_code']);

            if (! $host || ! $scenarioChallenges || $scenarioChallenges->isEmpty()) {
                continue;
            }

            $startedAt = now()->startOfSecond()->subHours($entry['hours_ago']);
            $effectiveSeconds = max(0, self::TIME_LIMIT_SECONDS - ($entry['wrong_attempts'] * self::WRONG_PENALTY_SECONDS));
            $endsAt = $startedAt->copy()->addSeconds($effectiveSeconds);
            $finishedAt = $endsAt->copy()->subSeconds($entry['remaining_seconds']);

            $room = Room::updateOrCreate(
                ['join_code' => $entry['join_code']],
                [
                    'host_id' => $host->id,
                    'team_name' => $entry['team_name'],
                    'scenario_code' => $entry['scenario_code'],
                    'status' => 'victory',
                    'boss_hp' => 0,
                    'wrong_attempts' => $entry['wrong_attempts'],
                    'remaining_seconds' => $entry['remaining_seconds'],
                    'started_at' => $startedAt,
                    'ends_at' => $endsAt,
                    'finished_at' => $finishedAt,
                ]
            );

            $memberByBranch = [];
            foreach ($entry['members'] as $memberData) {
                $user = $usersByEmail->get($memberData['email']);
                if (! $user) {
                    continue;
                }

                RoomMember::updateOrCreate(
                    [
                        'room_id' => $room->id,
                        'user_id' => $user->id,
                    ],
                    [
                        'branch_code' => $memberData['branch_code'],
                        'joined_at' => $startedAt->copy()->subMinutes(3),
                    ]
                );

                $memberByBranch[$memberData['branch_code']] = $user;
            }

            // Dọn các state cũ không thuộc kịch bản hiện tại nếu re-seed
            RoomChallengeState::query()
                ->where('room_id', $room->id)
                ->whereNotIn('challenge_id', $scenarioChallenges->pluck('id')->all())
                ->delete();

            $prevSolvedAt = $startedAt->copy();
            $totalChallenges = $scenarioChallenges->count();

            foreach ($scenarioChallenges->values() as $idx => $challenge) {
                $solver = $memberByBranch[$challenge->branch_code] ?? $host;
                $unlockedAt = $idx === 0 ? $startedAt->copy() : $prevSolvedAt->copy();
                $solvedAt = ($idx === $totalChallenges - 1)
                    ? $finishedAt->copy()
                    : $unlockedAt->copy()->addSeconds(45);

                if ($solvedAt->gt($finishedAt)) {
                    $solvedAt = $finishedAt->copy();
                }

                $branchLocks = null;
                if ($challenge->branch_code === 'boss') {
                    $feMember = $memberByBranch['frontend'] ?? $host;
                    $beMember = $memberByBranch['backend'] ?? $host;
                    $branchLocks = [
                        'frontend' => [
                            'user_id' => $feMember->id,
                            'user_name' => $feMember->name,
                            'locked_at' => $solvedAt->copy()->subSeconds(10)->toIso8601String(),
                        ],
                        'backend' => [
                            'user_id' => $beMember->id,
                            'user_name' => $beMember->name,
                            'locked_at' => $solvedAt->toIso8601String(),
                        ],
                    ];
                }

                RoomChallengeState::updateOrCreate(
                    [
                        'room_id' => $room->id,
                        'challenge_id' => $challenge->id,
                    ],
                    [
                        'status' => 'solved',
                        'attempts' => ($entry['wrong_attempts'] > 0 && $idx === 0) ? 2 : 1,
                        'branch_locks' => $branchLocks,
                        'unlocked_at' => $unlockedAt,
                        'solved_by_user_id' => $solver->id,
                        'solved_at' => $solvedAt,
                    ]
                );

                $prevSolvedAt = $solvedAt;
            }
        }
    }
}
