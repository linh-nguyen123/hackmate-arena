<?php

namespace Database\Seeders;

use App\Models\Campaign;
use App\Models\Room;
use App\Models\RoomChallengeState;
use App\Models\RoomEvent;
use App\Models\RoomMember;
use App\Models\User;
use Illuminate\Database\Seeder;

class RoomSeeder extends Seeder
{
    /**
     * Seed 3 phòng mẫu đã chiến thắng (status = 'victory') để Bảng xếp hạng có dữ liệu ngay.
     */
    public function run(): void
    {
        $usersByEmail = User::query()->get()->keyBy('email');
        $campaignsBySlug = Campaign::query()->with('challenges')->get()->keyBy('slug');

        $rooms = [
            [
                'join_code' => 'HM-V001',
                'campaign_slug' => 'operation-firewall-2p',
                'host_email' => 'fe@hackmate.vn',
                'team_name' => 'Cyber Ducks',
                'wrong_attempts' => 1,
                'remaining_seconds' => 245,
                'hours_ago' => 6,
                'members' => [
                    ['email' => 'fe@hackmate.vn', 'branch_code' => 'frontend'],
                    ['email' => 'be@hackmate.vn', 'branch_code' => 'backend'],
                ],
                'events' => [
                    ['email' => null, 'type' => 'system', 'message' => 'Đội Cyber Ducks đã khởi chạy chiến dịch Operation Firewall.', 'offset_sec' => 0],
                    ['email' => 'fe@hackmate.vn', 'type' => 'signal_clue', 'message' => '[FE -> BE] Client đang gửi Authorization: Bearer <token>.', 'offset_sec' => 35],
                    ['email' => 'be@hackmate.vn', 'type' => 'solve', 'message' => 'Lê Quang Huy đã giải xong BE-1.', 'offset_sec' => 58],
                    ['email' => 'fe@hackmate.vn', 'type' => 'wrong_penalty', 'message' => 'Nguyễn Minh Khôi trả lời sai FE-2 (-30s thời gian chung).', 'offset_sec' => 125],
                    ['email' => 'be@hackmate.vn', 'type' => 'boss_hit', 'message' => 'Lê Quang Huy phá khiên BOSS-1BE (-150 HP).', 'offset_sec' => 230],
                    ['email' => 'fe@hackmate.vn', 'type' => 'boss_hit', 'message' => 'Đội Cyber Ducks hạ gục Gatekeeper Phantom bằng BOSS-FINAL (-200 HP). Chiến thắng!', 'offset_sec' => 325],
                ],
            ],
            [
                'join_code' => 'HM-V002',
                'campaign_slug' => 'operation-firewall-2p',
                'host_email' => 'anh.pham@hackmate.vn',
                'team_name' => 'NullPointer Squad',
                'wrong_attempts' => 0,
                'remaining_seconds' => 310,
                'hours_ago' => 4,
                'members' => [
                    ['email' => 'anh.pham@hackmate.vn', 'branch_code' => 'frontend'],
                    ['email' => 'nam.vo@hackmate.vn', 'branch_code' => 'backend'],
                ],
                'events' => [
                    ['email' => null, 'type' => 'system', 'message' => 'Đội NullPointer Squad đã khởi chạy chiến dịch Operation Firewall.', 'offset_sec' => 0],
                    ['email' => 'anh.pham@hackmate.vn', 'type' => 'solve', 'message' => 'Phạm Ngọc Ánh đã giải xong FE-1.', 'offset_sec' => 42],
                    ['email' => 'nam.vo@hackmate.vn', 'type' => 'solve', 'message' => 'Võ Hoàng Nam đã giải xong BE-2.', 'offset_sec' => 118],
                    ['email' => 'anh.pham@hackmate.vn', 'type' => 'boss_hit', 'message' => 'Đội NullPointer Squad tiêu diệt Gatekeeper Phantom (0 lỗi)!', 'offset_sec' => 290],
                ],
            ],
            [
                'join_code' => 'HM-V003',
                'campaign_slug' => 'zero-day-core-3p',
                'host_email' => 'fe@hackmate.vn',
                'team_name' => 'ZeroDay Slayers',
                'wrong_attempts' => 2,
                'remaining_seconds' => 340,
                'hours_ago' => 2,
                'members' => [
                    ['email' => 'fe@hackmate.vn', 'branch_code' => 'frontend'],
                    ['email' => 'be@hackmate.vn', 'branch_code' => 'backend'],
                    ['email' => 'db@hackmate.vn', 'branch_code' => 'db_security'],
                ],
                'events' => [
                    ['email' => null, 'type' => 'system', 'message' => 'Đội ZeroDay Slayers đã khởi chạy chiến dịch Zero-Day Core.', 'offset_sec' => 0],
                    ['email' => 'db@hackmate.vn', 'type' => 'signal_clue', 'message' => '[DB -> FE] server_now=14:10:00, ends_at=14:15:00.', 'offset_sec' => 110],
                    ['email' => 'be@hackmate.vn', 'type' => 'wrong_penalty', 'message' => 'Lê Quang Huy trả lời sai BE-2 (-30s thời gian chung).', 'offset_sec' => 195],
                    ['email' => 'db@hackmate.vn', 'type' => 'boss_hit', 'message' => 'Hoàng Anh Tú phá khiên BOSS-1DB (-200 HP).', 'offset_sec' => 390],
                    ['email' => 'fe@hackmate.vn', 'type' => 'boss_hit', 'message' => 'Đội ZeroDay Slayers hạ gục Zero-Day Core bằng BOSS-FINAL (-300 HP). Chiến thắng!', 'offset_sec' => 500],
                ],
            ],
        ];

        foreach ($rooms as $entry) {
            $campaign = $campaignsBySlug->get($entry['campaign_slug']);
            $host = $usersByEmail->get($entry['host_email']);

            if (! $campaign || ! $host) {
                continue;
            }

            $startedAt = now()->startOfSecond()->subHours($entry['hours_ago']);
            $effectiveSeconds = max(0, $campaign->time_limit_seconds - ($entry['wrong_attempts'] * $campaign->wrong_penalty_seconds));
            $endsAt = $startedAt->copy()->addSeconds($effectiveSeconds);
            $finishedAt = $endsAt->copy()->subSeconds($entry['remaining_seconds']);

            $room = Room::updateOrCreate(
                ['join_code' => $entry['join_code']],
                [
                    'campaign_id' => $campaign->id,
                    'host_id' => $host->id,
                    'team_name' => $entry['team_name'],
                    'status' => 'victory',
                    'boss_hp' => 0,
                    'boss_phase' => 2,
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
                        'is_ready' => true,
                        'joined_at' => $startedAt->copy()->subMinutes(3),
                    ]
                );

                $memberByBranch[$memberData['branch_code']] = $user;
            }

            foreach ($campaign->challenges as $challenge) {
                $solver = $memberByBranch[$challenge->branch_code] ?? $host;
                $unlockedAt = $startedAt->copy()->addSeconds($challenge->order_index * 20);
                $solvedAt = $unlockedAt->copy()->addSeconds(25);

                RoomChallengeState::updateOrCreate(
                    [
                        'room_id' => $room->id,
                        'challenge_id' => $challenge->id,
                    ],
                    [
                        'status' => 'solved',
                        'attempts' => 1,
                        'unlocked_at' => $unlockedAt,
                        'solved_by_user_id' => $solver->id,
                        'solved_at' => $solvedAt,
                    ]
                );
            }

            $room->events()->delete();
            foreach ($entry['events'] as $eventData) {
                $actor = $eventData['email'] ? $usersByEmail->get($eventData['email']) : null;

                RoomEvent::create([
                    'room_id' => $room->id,
                    'user_id' => $actor?->id,
                    'type' => $eventData['type'],
                    'message' => $eventData['message'],
                    'meta' => null,
                    'created_at' => $startedAt->copy()->addSeconds($eventData['offset_sec']),
                ]);
            }
        }
    }
}
