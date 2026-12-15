<?php

namespace App\Http\Controllers;

use App\Models\Challenge;
use App\Models\Room;
use App\Models\RoomChallengeState;
use App\Models\RoomMember;
use App\Models\RoomMessage;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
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
                'scenario_code' => $room->scenario_code,
                'scenario_name' => Room::SCENARIO_TITLES[$room->scenario_code] ?? 'Operation Firewall',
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
        ], [
            'team_name.required' => 'Vui lòng nhập tên đội thi đấu.',
            'team_name.string' => 'Tên đội không hợp lệ.',
            'team_name.min' => 'Tên đội cần có ít nhất 2 ký tự.',
            'team_name.max' => 'Tên đội không được vượt quá 120 ký tự.',
        ]);

        $user = $request->user();

        $room = DB::transaction(function () use ($validated, $user): Room {
            $room = new Room;
            $room->host_id = $user->id;
            $room->join_code = $this->generateUniqueJoinCode();
            $room->team_name = $validated['team_name'];
            $room->scenario_code = null;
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
        ], [
            'join_code.required' => 'Vui lòng nhập mã mời phòng.',
            'join_code.string' => 'Mã mời phòng không hợp lệ.',
            'join_code.max' => 'Mã mời phòng không được vượt quá 10 ký tự.',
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

            $members = $room->members()->lockForUpdate()->get();

            if ($members->count() < Room::REQUIRED_PLAYERS) {
                return [
                    'status' => 422,
                    'data' => ['message' => 'Phòng cần đủ 2 thành viên trước khi bắt đầu.'],
                ];
            }

            $selection = $this->pickScenarioChallengesForRoom($room, $members->pluck('user_id')->all());

            if ($selection === null) {
                return [
                    'status' => 422,
                    'data' => ['message' => 'Chưa có dữ liệu thử thách cho kịch bản.'],
                ];
            }

            [$chosenScenario, $challenges] = $selection;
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

            $room->scenario_code = $chosenScenario;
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
     * Gửi tin nhắn chat hoặc Quick Ping vào kênh phối hợp của phòng (waiting / playing).
     */
    public function sendMessage(Request $request, string $code): JsonResponse
    {
        if (is_string($request->input('body'))) {
            $request->merge([
                'body' => trim($request->input('body')),
            ]);
        }

        $validated = $request->validate([
            'type' => ['required', 'string', 'in:chat,ping'],
            'body' => ['required', 'string', 'min:1', 'max:300'],
        ], [
            'type.required' => 'Thiếu loại tin nhắn.',
            'type.string' => 'Loại tin nhắn không hợp lệ.',
            'type.in' => 'Loại tin nhắn chỉ hỗ trợ chat hoặc ping.',
            'body.required' => 'Vui lòng nhập nội dung tin nhắn.',
            'body.string' => 'Nội dung tin nhắn không hợp lệ.',
            'body.min' => 'Nội dung tin nhắn không được để trống.',
            'body.max' => 'Nội dung tin nhắn tối đa 300 ký tự.',
        ]);

        $normalizedCode = strtoupper(trim($code));
        $user = $request->user();

        $room = Room::query()->where('join_code', $normalizedCode)->first();

        if (! $room) {
            return response()->json(['message' => 'Không tìm thấy phòng.'], 404);
        }

        $myMember = $room->members()->where('user_id', $user->id)->first();

        if (! $myMember) {
            return response()->json(['message' => 'Bạn không phải thành viên của phòng này.'], 403);
        }

        if (! in_array($room->status, ['waiting', 'playing'], true)) {
            return response()->json(['message' => 'Phòng đã kết thúc, không thể gửi tin nhắn mới.'], 422);
        }

        if ($room->status === 'playing' && $room->ends_at !== null && now()->startOfSecond()->gte($room->ends_at)) {
            return response()->json(['message' => 'Phòng đã hết thời gian, không thể gửi tin nhắn mới.'], 422);
        }

        $message = RoomMessage::create([
            'room_id' => $room->id,
            'user_id' => $user->id,
            'sender_name' => $user->name,
            'branch_code' => $myMember->branch_code,
            'type' => $validated['type'],
            'body' => $validated['body'],
        ]);

        return response()->json([
            'message_item' => self::formatMessage($message),
            'messages' => self::fetchRecentMessages($room->id),
        ], 201);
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

        $totalLayers = $sortedStates->count();
        $solvedLayers = $sortedStates->filter(fn (RoomChallengeState $state): bool => $state->status === 'solved')->count();
        $layerDamage = $totalLayers > 0 ? (int) round(Room::BOSS_MAX_HP / $totalLayers) : Room::LAYER_DAMAGE_HP;

        $challenges = [];
        $heldIntel = [];

        foreach ($sortedStates as $state) {
            $challenge = $state->challenge;

            if (! $challenge) {
                continue;
            }

            $canSeeChallengeDetails = $state->status === 'unlocked'
                && ($challenge->branch_code === 'boss' || $challenge->branch_code === $myBranch);
            $hintUnlocked = $state->hint_unlocked_at !== null;
            $workspaceConfig = self::sanitizeWorkspaceConfig($challenge, $myBranch, $canSeeChallengeDetails);
            $branchLocks = self::sanitizeBranchLocks($challenge, $state);

            $challenges[] = [
                'id' => $challenge->id,
                'code' => $challenge->code,
                'scenario_code' => $challenge->scenario_code,
                'branch_code' => $challenge->branch_code,
                'order_index' => (int) $challenge->order_index,
                'layer_number' => (int) $challenge->order_index,
                'damage_hp' => $layerDamage,
                'title' => $challenge->title,
                'topic' => $challenge->topic,
                'prompt' => $canSeeChallengeDetails ? $challenge->prompt : null,
                'question_type' => $challenge->question_type,
                'options' => $canSeeChallengeDetails ? $challenge->options : null,
                'workspace_config' => $workspaceConfig,
                'hint' => ($canSeeChallengeDetails && $hintUnlocked) ? $challenge->hint : null,
                'hint_available' => $canSeeChallengeDetails && filled($challenge->hint),
                'hint_unlocked' => $hintUnlocked,
                'hint_cost_seconds' => Room::HINT_PENALTY_SECONDS,
                'branch_locks' => $branchLocks,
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

                if (is_array($intelMap) && isset($intelMap[$myBranch])) {
                    $entry = $intelMap[$myBranch];

                    if (is_array($entry) && $entry !== []) {
                        $heldIntel[] = [
                            'challenge_id' => $challenge->id,
                            'challenge_code' => $challenge->code,
                            'challenge_title' => $challenge->title,
                            'layer_number' => (int) $challenge->order_index,
                            'target_branch' => $entry['target_branch'] ?? $challenge->branch_code,
                            'kind' => $entry['kind'] ?? 'structured',
                            'title' => $entry['title'] ?? $challenge->title,
                            'source' => $entry['source'] ?? null,
                            'summary' => $entry['summary'] ?? null,
                            'data' => $entry,
                            'content' => (string) ($entry['summary'] ?? $entry['title'] ?? ''),
                        ];
                    } elseif (is_string($entry) && $entry !== '') {
                        $heldIntel[] = [
                            'challenge_id' => $challenge->id,
                            'challenge_code' => $challenge->code,
                            'challenge_title' => $challenge->title,
                            'layer_number' => (int) $challenge->order_index,
                            'target_branch' => $challenge->branch_code,
                            'kind' => 'text',
                            'title' => $challenge->title,
                            'source' => null,
                            'summary' => null,
                            'data' => null,
                            'content' => $entry,
                        ];
                    }
                }
            }
        }

        return [
            'room' => [
                'id' => $room->id,
                'host_id' => $room->host_id,
                'join_code' => $room->join_code,
                'team_name' => $room->team_name,
                'scenario_code' => $room->scenario_code,
                'scenario_name' => Room::SCENARIO_TITLES[$room->scenario_code] ?? 'Operation Firewall',
                'status' => $room->status,
                'boss_hp' => (int) $room->boss_hp,
                'boss_max_hp' => Room::BOSS_MAX_HP,
                'total_layers' => $totalLayers,
                'solved_layers' => $solvedLayers,
                'wrong_attempts' => (int) $room->wrong_attempts,
                'remaining_seconds' => $remainingSeconds,
                'time_limit_seconds' => Room::TIME_LIMIT_SECONDS,
                'wrong_penalty_seconds' => Room::WRONG_PENALTY_SECONDS,
                'hint_penalty_seconds' => Room::HINT_PENALTY_SECONDS,
                'required_players' => Room::REQUIRED_PLAYERS,
                'started_at' => $room->started_at?->toIso8601String(),
                'ends_at' => $room->ends_at?->toIso8601String(),
                'finished_at' => $room->finished_at?->toIso8601String(),
            ],
            'members' => $members,
            'my_member' => $myMember,
            'challenges' => $challenges,
            'held_intel' => $heldIntel,
            'messages' => self::fetchRecentMessages($room->id),
        ];
    }

    /**
     * Lọc workspace_config theo nhánh đang xem và ẩn hoàn toàn phần của nhánh đối phương ở Boss Khóa Kép.
     *
     * @return array<string, mixed>|null
     */
    private static function sanitizeWorkspaceConfig(Challenge $challenge, ?string $myBranch, bool $canSeeChallengeDetails): ?array
    {
        if (! $canSeeChallengeDetails || ! is_array($challenge->workspace_config)) {
            return null;
        }

        $config = $challenge->workspace_config;

        if ($challenge->question_type === 'dual_key_boss') {
            $myTask = ($myBranch !== null && isset($config['branch_tasks'][$myBranch]) && is_array($config['branch_tasks'][$myBranch]))
                ? $config['branch_tasks'][$myBranch]
                : null;

            return [
                'mode' => 'dual_key_boss',
                'my_task' => $myTask,
            ];
        }

        return $config;
    }

    /**
     * Chuẩn hóa trạng thái khóa từng nhánh cho ải Boss Khóa Kép (không bao giờ lộ chuỗi đáp án).
     *
     * @return array<string, array<string, mixed>>|null
     */
    private static function sanitizeBranchLocks(Challenge $challenge, RoomChallengeState $state): ?array
    {
        if ($challenge->question_type !== 'dual_key_boss' && $challenge->branch_code !== 'boss') {
            return null;
        }

        $locks = is_array($state->branch_locks) ? $state->branch_locks : [];

        return [
            'frontend' => isset($locks['frontend']) && is_array($locks['frontend']) ? [
                'locked' => true,
                'user_name' => $locks['frontend']['user_name'] ?? null,
                'locked_at' => $locks['frontend']['locked_at'] ?? null,
            ] : ['locked' => false, 'user_name' => null, 'locked_at' => null],
            'backend' => isset($locks['backend']) && is_array($locks['backend']) ? [
                'locked' => true,
                'user_name' => $locks['backend']['user_name'] ?? null,
                'locked_at' => $locks['backend']['locked_at'] ?? null,
            ] : ['locked' => false, 'user_name' => null, 'locked_at' => null],
        ];
    }

    /**
     * Lấy tối đa 50 tin nhắn gần nhất trong phòng bằng 1 câu truy vấn duy nhất (không N+1).
     *
     * @return array<int, array<string, mixed>>
     */
    private static function fetchRecentMessages(int $roomId): array
    {
        return RoomMessage::query()
            ->where('room_id', $roomId)
            ->orderByDesc('id')
            ->limit(50)
            ->get()
            ->reverse()
            ->values()
            ->map(fn (RoomMessage $msg): array => self::formatMessage($msg))
            ->all();
    }

    /**
     * Định dạng 1 tin nhắn chuẩn JSON cho client.
     *
     * @return array<string, mixed>
     */
    private static function formatMessage(RoomMessage $msg): array
    {
        return [
            'id' => $msg->id,
            'user_id' => $msg->user_id,
            'sender_name' => $msg->sender_name,
            'branch_code' => $msg->branch_code,
            'type' => $msg->type,
            'body' => $msg->body,
            'created_at' => $msg->created_at?->toIso8601String(),
        ];
    }

    /**
     * Chọn ngẫu nhiên bộ đề cho phòng sao cho không trùng đội liền trước và hạn chế lặp lại đề của đội/thành viên.
     *
     * @param  array<int, int|string>  $memberUserIds
     * @return array{0: string, 1: Collection<int, Challenge>}|null
     */
    private function pickScenarioChallengesForRoom(Room $room, array $memberUserIds): ?array
    {
        $grouped = Challenge::query()
            ->orderBy('order_index')
            ->get()
            ->groupBy('scenario_code');

        if ($grouped->isEmpty()) {
            return null;
        }

        $completeGroups = $grouped->filter(
            fn ($items): bool => $items->count() >= Room::TOTAL_LOCK_LAYERS
        );
        $eligibleGroups = $completeGroups->isNotEmpty() ? $completeGroups : $grouped;

        $allScenarios = $eligibleGroups->keys()->values()->all();

        $lastGlobalScenario = Room::query()
            ->whereKeyNot($room->id)
            ->whereNotNull('scenario_code')
            ->orderByDesc('started_at')
            ->orderByDesc('id')
            ->value('scenario_code');

        $recentLimit = max(1, count($allScenarios) - 1);
        $recentTeamScenarios = Room::query()
            ->whereKeyNot($room->id)
            ->whereNotNull('scenario_code')
            ->where(function ($query) use ($room, $memberUserIds): void {
                $query->where('team_name', $room->team_name);
                if ($memberUserIds !== []) {
                    $query->orWhereHas('members', fn ($mq) => $mq->whereIn('user_id', $memberUserIds));
                }
            })
            ->orderByDesc('started_at')
            ->orderByDesc('id')
            ->limit($recentLimit)
            ->pluck('scenario_code')
            ->unique()
            ->values()
            ->all();

        $pool = array_values(array_filter(
            $allScenarios,
            fn (string $sc): bool => $sc !== $lastGlobalScenario && ! in_array($sc, $recentTeamScenarios, true)
        ));

        if ($pool === []) {
            $pool = array_values(array_filter(
                $allScenarios,
                fn (string $sc): bool => $sc !== $lastGlobalScenario
            ));
        }

        if ($pool === []) {
            $pool = $allScenarios;
        }

        $chosenScenario = $pool[random_int(0, count($pool) - 1)];

        return [$chosenScenario, $eligibleGroups->get($chosenScenario)->values()];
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
