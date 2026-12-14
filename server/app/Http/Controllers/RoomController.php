<?php

namespace App\Http\Controllers;

use App\Models\Challenge;
use App\Models\Room;
use App\Models\RoomChallengeState;
use App\Models\RoomMember;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class RoomController extends Controller
{
    /**
     * Trả về bảng xếp hạng các đội chiến thắng (thời gian còn lại giảm dần, số lần sai tăng dần).
     */
    public function leaderboard(): JsonResponse
    {
        $rooms = Room::query()
            ->where('status', 'victory')
            ->with([
                'members' => fn ($query) => $query
                    ->orderBy('joined_at')
                    ->with('user:id,name,email'),
            ])
            ->orderByDesc('remaining_seconds')
            ->orderBy('wrong_attempts')
            ->limit(20)
            ->get();

        $leaderboard = $rooms->values()->map(function (Room $room, int $index): array {
            return [
                'rank' => $index + 1,
                'id' => $room->id,
                'join_code' => $room->join_code,
                'team_name' => $room->team_name,
                'remaining_seconds' => (int) ($room->remaining_seconds ?? 0),
                'wrong_attempts' => (int) $room->wrong_attempts,
                'finished_at' => $room->finished_at?->toIso8601String(),
                'members' => $room->members->map(fn (RoomMember $member): array => [
                    'id' => $member->id,
                    'user_id' => $member->user_id,
                    'branch_code' => $member->branch_code,
                    'name' => $member->user?->name,
                    'user' => $member->user ? [
                        'id' => $member->user->id,
                        'name' => $member->user->name,
                        'email' => $member->user->email,
                    ] : null,
                ])->values()->all(),
            ];
        })->all();

        return response()->json([
            'leaderboard' => $leaderboard,
        ], 200);
    }

    /**
     * Tạo phòng mới, tự động gán Host vào nhánh frontend.
     */
    public function store(Request $request): JsonResponse
    {
        if (is_string($request->input('team_name'))) {
            $request->merge([
                'team_name' => trim($request->input('team_name')),
            ]);
        }

        $validated = $request->validate([
            'team_name' => ['required', 'string', 'min:2', 'max:120'],
        ]);

        $user = $request->user();

        $room = DB::transaction(function () use ($validated, $user): Room {
            $room = new Room;
            $room->host_id = $user->id;
            $room->join_code = $this->generateUniqueJoinCode();
            $room->team_name = $validated['team_name'];
            $room->status = 'waiting';
            $room->boss_hp = Room::BOSS_MAX_HP;
            $room->wrong_attempts = 0;
            $room->remaining_seconds = null;
            $room->started_at = null;
            $room->ends_at = null;
            $room->finished_at = null;
            $room->save();

            $member = new RoomMember;
            $member->room_id = $room->id;
            $member->user_id = $user->id;
            $member->branch_code = 'frontend';
            $member->joined_at = now()->startOfSecond();
            $member->save();

            return $room;
        });

        return response()->json(self::buildRoomStatePayload($room, $user), 201);
    }

    /**
     * Tham gia phòng bằng join_code (idempotent nếu đã là thành viên, tự gán nhánh còn lại).
     */
    public function join(Request $request): JsonResponse
    {
        if (is_string($request->input('join_code'))) {
            $request->merge([
                'join_code' => strtoupper(trim($request->input('join_code'))),
            ]);
        }

        $validated = $request->validate([
            'join_code' => ['required', 'string', 'max:10'],
        ]);

        $user = $request->user();

        $result = DB::transaction(function () use ($validated, $user): array {
            $room = Room::query()
                ->where('join_code', $validated['join_code'])
                ->lockForUpdate()
                ->first();

            if (! $room) {
                return [
                    'status' => 404,
                    'data' => ['message' => 'Không tìm thấy phòng với mã này.'],
                ];
            }

            $members = $room->members()->lockForUpdate()->get();

            if ($members->contains('user_id', $user->id)) {
                return [
                    'status' => 200,
                    'data' => self::buildRoomStatePayload($room, $user),
                ];
            }

            if ($room->status !== 'waiting') {
                return [
                    'status' => 422,
                    'data' => ['message' => 'Phòng này đã bắt đầu hoặc đã kết thúc.'],
                ];
            }

            if ($members->count() >= Room::REQUIRED_PLAYERS) {
                return [
                    'status' => 422,
                    'data' => ['message' => 'Phòng đã đủ 2 thành viên.'],
                ];
            }

            $takenBranches = $members->pluck('branch_code')->all();
            $branchCode = in_array('frontend', $takenBranches, true) ? 'backend' : 'frontend';

            $member = new RoomMember;
            $member->room_id = $room->id;
            $member->user_id = $user->id;
            $member->branch_code = $branchCode;
            $member->joined_at = now()->startOfSecond();
            $member->save();

            return [
                'status' => 200,
                'data' => self::buildRoomStatePayload($room, $user),
            ];
        });

        return response()->json($result['data'], $result['status']);
    }

    /**
     * Host bắt đầu trận đấu khi phòng đang waiting và đủ 2 thành viên.
     */
    public function start(Request $request, string $code): JsonResponse
    {
        $normalizedCode = strtoupper(trim($code));
        $user = $request->user();

        $result = DB::transaction(function () use ($normalizedCode, $user): array {
            $room = Room::query()
                ->where('join_code', $normalizedCode)
                ->lockForUpdate()
                ->first();

            if (! $room) {
                return [
                    'status' => 404,
                    'data' => ['message' => 'Không tìm thấy phòng.'],
                ];
            }

            if ((int) $room->host_id !== (int) $user->id) {
                return [
                    'status' => 403,
                    'data' => ['message' => 'Chỉ chủ phòng mới có thể bắt đầu trận đấu.'],
                ];
            }

            if ($room->status !== 'waiting') {
                return [
                    'status' => 422,
                    'data' => ['message' => 'Trận đấu đã bắt đầu hoặc đã kết thúc.'],
                ];
            }

            $memberCount = $room->members()->lockForUpdate()->count();

            if ($memberCount < Room::REQUIRED_PLAYERS) {
                return [
                    'status' => 422,
                    'data' => ['message' => 'Phòng cần đủ 2 thành viên trước khi bắt đầu.'],
                ];
            }

            $challenges = Challenge::query()->orderBy('order_index')->get();

            if ($challenges->isEmpty()) {
                return [
                    'status' => 422,
                    'data' => ['message' => 'Chưa có dữ liệu thử thách cho kịch bản.'],
                ];
            }

            $now = now()->startOfSecond();

            foreach ($challenges as $challenge) {
                $isUnlocked = empty($challenge->prerequisite_codes);

                $state = new RoomChallengeState;
                $state->room_id = $room->id;
                $state->challenge_id = $challenge->id;
                $state->status = $isUnlocked ? 'unlocked' : 'locked';
                $state->attempts = 0;
                $state->unlocked_at = $isUnlocked ? $now : null;
                $state->solved_by_user_id = null;
                $state->solved_at = null;
                $state->save();
            }

            $room->status = 'playing';
            $room->boss_hp = Room::BOSS_MAX_HP;
            $room->wrong_attempts = 0;
            $room->remaining_seconds = null;
            $room->started_at = $now;
            $room->ends_at = $now->copy()->addSeconds(Room::TIME_LIMIT_SECONDS);
            $room->finished_at = null;
            $room->save();

            return [
                'status' => 200,
                'data' => self::buildRoomStatePayload($room, $user),
            ];
        });

        return response()->json($result['data'], $result['status']);
    }

    /**
     * Lấy trạng thái hiện tại của phòng (chỉ dành cho thành viên phòng; tự chốt failed nếu hết giờ).
     */
    public function state(Request $request, string $code): JsonResponse
    {
        $normalizedCode = strtoupper(trim($code));
        $user = $request->user();

        $room = Room::query()->where('join_code', $normalizedCode)->first();

        if (! $room) {
            return response()->json(['message' => 'Không tìm thấy phòng.'], 404);
        }

        if (! $room->members()->where('user_id', $user->id)->exists()) {
            return response()->json(['message' => 'Bạn không phải thành viên của phòng này.'], 403);
        }

        $now = now()->startOfSecond();

        if ($room->status === 'playing' && $room->ends_at !== null && $now->gte($room->ends_at)) {
            $room = DB::transaction(function () use ($room, $now): Room {
                $lockedRoom = Room::query()->whereKey($room->id)->lockForUpdate()->firstOrFail();

                if ($lockedRoom->status === 'playing' && $lockedRoom->ends_at !== null && $now->gte($lockedRoom->ends_at)) {
                    $lockedRoom->status = 'failed';
                    $lockedRoom->remaining_seconds = 0;
                    $lockedRoom->finished_at = $lockedRoom->ends_at;
                    $lockedRoom->save();
                }

                return $lockedRoom;
            });
        }

        return response()->json(self::buildRoomStatePayload($room, $user), 200);
    }

    /**
     * Dựng payload state chuẩn của phòng cho người gọi, ẩn tuyệt đối correct_answer & intel_map.
     *
     * @return array<string, mixed>
     */
    public static function buildRoomStatePayload(Room $room, User $user): array
    {
        $room->load([
            'members' => fn ($query) => $query
                ->orderBy('joined_at')
                ->with('user:id,name,email'),
            'challengeStates.challenge',
            'challengeStates.solvedBy:id,name,email',
        ]);

        $now = now()->startOfSecond();

        $remainingSeconds = match ($room->status) {
            'waiting' => Room::TIME_LIMIT_SECONDS,
            'playing' => $room->ends_at !== null
                ? max(0, (int) $now->diffInSeconds($room->ends_at, false))
                : 0,
            default => (int) ($room->remaining_seconds ?? 0),
        };

        $members = $room->members->map(fn (RoomMember $member): array => [
            'id' => $member->id,
            'user_id' => $member->user_id,
            'branch_code' => $member->branch_code,
            'joined_at' => $member->joined_at?->toIso8601String(),
            'user' => $member->user ? [
                'id' => $member->user->id,
                'name' => $member->user->name,
                'email' => $member->user->email,
            ] : null,
        ])->values()->all();

        $myMember = collect($members)->firstWhere('user_id', $user->id);
        $myBranch = is_array($myMember) ? ($myMember['branch_code'] ?? null) : null;

        $sortedStates = $room->challengeStates
            ->sortBy(fn (RoomChallengeState $state): int => (int) ($state->challenge?->order_index ?? 0))
            ->values();

        $challenges = [];
        $heldIntel = [];

        foreach ($sortedStates as $state) {
            $challenge = $state->challenge;

            if (! $challenge) {
                continue;
            }

            $challenges[] = [
                'id' => $challenge->id,
                'code' => $challenge->code,
                'branch_code' => $challenge->branch_code,
                'order_index' => (int) $challenge->order_index,
                'title' => $challenge->title,
                'topic' => $challenge->topic,
                'prompt' => $challenge->prompt,
                'question_type' => $challenge->question_type,
                'options' => $challenge->options,
                'hint' => $challenge->hint,
                'prerequisite_codes' => $challenge->prerequisite_codes ?? [],
                'status' => $state->status,
                'attempts' => (int) $state->attempts,
                'unlocked_at' => $state->unlocked_at?->toIso8601String(),
                'solved_at' => $state->solved_at?->toIso8601String(),
                'solved_by' => $state->solvedBy ? [
                    'id' => $state->solvedBy->id,
                    'name' => $state->solvedBy->name,
                    'email' => $state->solvedBy->email,
                ] : null,
            ];

            if ($room->status === 'playing' && $myBranch !== null && $state->status === 'unlocked') {
                $intelMap = $challenge->intel_map ?? [];

                if (is_array($intelMap) && isset($intelMap[$myBranch]) && $intelMap[$myBranch] !== '') {
                    $heldIntel[] = [
                        'challenge_id' => $challenge->id,
                        'challenge_code' => $challenge->code,
                        'challenge_title' => $challenge->title,
                        'target_branch' => $challenge->branch_code,
                        'content' => $intelMap[$myBranch],
                    ];
                }
            }
        }

        return [
            'room' => [
                'id' => $room->id,
                'host_id' => $room->host_id,
                'join_code' => $room->join_code,
                'team_name' => $room->team_name,
                'status' => $room->status,
                'boss_hp' => (int) $room->boss_hp,
                'boss_max_hp' => Room::BOSS_MAX_HP,
                'wrong_attempts' => (int) $room->wrong_attempts,
                'remaining_seconds' => $remainingSeconds,
                'time_limit_seconds' => Room::TIME_LIMIT_SECONDS,
                'wrong_penalty_seconds' => Room::WRONG_PENALTY_SECONDS,
                'required_players' => Room::REQUIRED_PLAYERS,
                'started_at' => $room->started_at?->toIso8601String(),
                'ends_at' => $room->ends_at?->toIso8601String(),
                'finished_at' => $room->finished_at?->toIso8601String(),
            ],
            'members' => $members,
            'my_member' => $myMember,
            'challenges' => $challenges,
            'held_intel' => $heldIntel,
        ];
    }

    /**
     * Sinh mã mời phòng duy nhất định dạng HM-XXXX (chữ hoa + số).
     */
    private function generateUniqueJoinCode(): string
    {
        do {
            $code = 'HM-'.Str::upper(Str::random(4));
        } while (Room::query()->where('join_code', $code)->exists());

        return $code;
    }
}
