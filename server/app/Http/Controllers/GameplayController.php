<?php

namespace App\Http\Controllers;

use App\Models\Challenge;
use App\Models\Room;
use App\Models\RoomChallengeState;
use App\Models\RoomMessage;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class GameplayController extends Controller
{
    /**
     * Nộp đáp án cho một ải trong phòng đang chơi (hỗ trợ MCQ, Cipher, Multi-Field và Boss Khóa Kép 2 nhánh).
     */
    public function submit(Request $request, string $code, Challenge $challenge): JsonResponse
    {
        $validated = $request->validate([
            'answer' => ['required', 'string', 'max:500'],
        ], [
            'answer.required' => 'Vui lòng nhập hoặc chọn đáp án trước khi gửi.',
            'answer.string' => 'Đáp án không hợp lệ.',
            'answer.max' => 'Đáp án không được vượt quá 500 ký tự.',
        ]);

        $normalizedCode = strtoupper(trim($code));
        $user = $request->user();

        $result = DB::transaction(function () use ($normalizedCode, $challenge, $validated, $user): array {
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

            $myMember = $room->members()->where('user_id', $user->id)->first();

            if (! $myMember) {
                return [
                    'status' => 403,
                    'data' => ['message' => 'Bạn không phải thành viên của phòng này.'],
                ];
            }

            if ($room->status !== 'playing') {
                return [
                    'status' => 422,
                    'data' => array_merge(
                        ['message' => 'Phòng hiện không ở trạng thái đang chơi.'],
                        RoomController::buildRoomStatePayload($room, $user)
                    ),
                ];
            }

            $now = now()->startOfSecond();

            if ($room->ends_at !== null && $now->gte($room->ends_at)) {
                $room->status = 'failed';
                $room->remaining_seconds = 0;
                $room->finished_at = $room->ends_at;
                $room->save();

                return [
                    'status' => 422,
                    'data' => array_merge(
                        ['message' => 'Đã hết thời gian! Nhiệm vụ thất bại.'],
                        RoomController::buildRoomStatePayload($room, $user)
                    ),
                ];
            }

            $challengeState = RoomChallengeState::query()
                ->where('room_id', $room->id)
                ->where('challenge_id', $challenge->id)
                ->lockForUpdate()
                ->first();

            if (! $challengeState) {
                return [
                    'status' => 404,
                    'data' => ['message' => 'Thử thách không thuộc phòng này.'],
                ];
            }

            if ($challengeState->status === 'locked') {
                return [
                    'status' => 422,
                    'data' => ['message' => 'Ải này đang bị khóa, hãy hoàn thành các ải tiên quyết trước.'],
                ];
            }

            if ($challengeState->status === 'solved') {
                return [
                    'status' => 422,
                    'data' => ['message' => 'Ải này đã được giải xong.'],
                ];
            }

            if ($challenge->branch_code !== 'boss' && $challenge->branch_code !== $myMember->branch_code) {
                return [
                    'status' => 403,
                    'data' => ['message' => 'Bạn chỉ được phép nộp đáp án cho nhánh của mình hoặc ải Boss.'],
                ];
            }

            if ($challenge->question_type === 'dual_key_boss') {
                return $this->handleDualKeyBossSubmit(
                    $room,
                    $challenge,
                    $challengeState,
                    $user,
                    $myMember->branch_code,
                    $validated['answer'],
                    $now
                );
            }

            $challengeState->attempts = $challengeState->attempts + 1;

            $isCorrect = match ($challenge->question_type) {
                'mcq' => strtoupper(trim($validated['answer'])) === strtoupper(trim((string) $challenge->correct_answer)),
                default => strtolower(trim($validated['answer'])) === strtolower(trim((string) $challenge->correct_answer)),
            };

            if (! $isCorrect) {
                $challengeState->save();

                return $this->applyWrongPenaltyResponse($room, $user, $now);
            }

            $challengeState->status = 'solved';
            $challengeState->solved_by_user_id = $user->id;
            $challengeState->solved_at = $now;
            $challengeState->save();

            $allStates = RoomChallengeState::query()
                ->where('room_id', $room->id)
                ->with('challenge')
                ->lockForUpdate()
                ->get();

            $solvedCodes = $allStates
                ->filter(fn (RoomChallengeState $state): bool => $state->status === 'solved')
                ->map(fn (RoomChallengeState $state): ?string => $state->challenge?->code)
                ->filter()
                ->values()
                ->all();

            foreach ($allStates as $stateItem) {
                if ($stateItem->status !== 'locked' || ! $stateItem->challenge) {
                    continue;
                }

                $prereqs = $stateItem->challenge->prerequisite_codes ?? [];
                $allPrereqsSolved = collect($prereqs)->every(
                    fn (string $reqCode): bool => in_array($reqCode, $solvedCodes, true)
                );

                if ($allPrereqsSolved) {
                    $stateItem->status = 'unlocked';
                    $stateItem->unlocked_at = $now;
                    $stateItem->save();
                }
            }

            $totalLayers = max(1, $allStates->count());
            $solvedLayers = $allStates
                ->filter(fn (RoomChallengeState $state): bool => $state->status === 'solved')
                ->count();
            $remainingLayers = max(0, $totalLayers - $solvedLayers);

            $room->boss_hp = $remainingLayers === 0
                ? 0
                : (int) round((Room::BOSS_MAX_HP * $remainingLayers) / $totalLayers);

            if ($remainingLayers === 0) {
                $room->boss_hp = 0;
                $room->status = 'victory';
                $room->finished_at = $now;
                $room->remaining_seconds = max(0, (int) $now->diffInSeconds($room->ends_at, false));
                $room->save();
                $message = 'Chính xác! Đã phá toàn bộ 4 lớp khóa và hạ gục Gatekeeper Phantom — Chiến thắng!';
            } else {
                $room->save();
                $message = "Chính xác! Đã phá Lớp khóa {$challenge->order_index}/{$totalLayers} ({$challenge->code}) — Gatekeeper Phantom còn {$room->boss_hp} HP.";
            }

            $this->recordSystemMessage(
                $room->id,
                "{$user->name} đã phá Lớp {$challenge->order_index}/{$totalLayers} ({$challenge->code}). Boss còn {$room->boss_hp} HP."
            );

            return [
                'status' => 200,
                'data' => array_merge(
                    [
                        'correct' => true,
                        'penalty_seconds' => 0,
                        'message' => $message,
                    ],
                    RoomController::buildRoomStatePayload($room, $user)
                ),
            ];
        });

        return response()->json($result['data'], $result['status']);
    }

    /**
     * Mở khóa gợi ý chiến thuật cho lớp hiện tại (trừ -15s vào đồng hồ chung, chỉ trừ 1 lần/lớp).
     */
    public function unlockHint(Request $request, string $code, Challenge $challenge): JsonResponse
    {
        $normalizedCode = strtoupper(trim($code));
        $user = $request->user();

        $result = DB::transaction(function () use ($normalizedCode, $challenge, $user): array {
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

            $myMember = $room->members()->where('user_id', $user->id)->first();

            if (! $myMember) {
                return [
                    'status' => 403,
                    'data' => ['message' => 'Bạn không phải thành viên của phòng này.'],
                ];
            }

            if ($room->status !== 'playing') {
                return [
                    'status' => 422,
                    'data' => array_merge(
                        ['message' => 'Phòng hiện không ở trạng thái đang chơi.'],
                        RoomController::buildRoomStatePayload($room, $user)
                    ),
                ];
            }

            $now = now()->startOfSecond();

            if ($room->ends_at !== null && $now->gte($room->ends_at)) {
                $room->status = 'failed';
                $room->remaining_seconds = 0;
                $room->finished_at = $room->ends_at;
                $room->save();

                return [
                    'status' => 422,
                    'data' => array_merge(
                        ['message' => 'Đã hết thời gian! Nhiệm vụ thất bại.'],
                        RoomController::buildRoomStatePayload($room, $user)
                    ),
                ];
            }

            $challengeState = RoomChallengeState::query()
                ->where('room_id', $room->id)
                ->where('challenge_id', $challenge->id)
                ->lockForUpdate()
                ->first();

            if (! $challengeState) {
                return [
                    'status' => 404,
                    'data' => ['message' => 'Thử thách không thuộc phòng này.'],
                ];
            }

            if ($challengeState->status !== 'unlocked') {
                return [
                    'status' => 422,
                    'data' => ['message' => 'Chỉ có thể mở gợi ý cho lớp khóa đang mở.'],
                ];
            }

            if ($challenge->branch_code !== 'boss' && $challenge->branch_code !== $myMember->branch_code) {
                return [
                    'status' => 403,
                    'data' => ['message' => 'Chỉ nhánh đang giải lớp khóa này mới có thể mở gợi ý.'],
                ];
            }

            if (! filled($challenge->hint)) {
                return [
                    'status' => 422,
                    'data' => ['message' => 'Thử thách này không có gợi ý.'],
                ];
            }

            if ($challengeState->hint_unlocked_at !== null) {
                return [
                    'status' => 200,
                    'data' => array_merge(
                        [
                            'hint_unlocked' => true,
                            'penalty_seconds' => 0,
                            'message' => 'Gợi ý của lớp này đã được mở trước đó.',
                        ],
                        RoomController::buildRoomStatePayload($room, $user)
                    ),
                ];
            }

            if ($room->ends_at !== null) {
                $room->ends_at = $room->ends_at->copy()->subSeconds(Room::HINT_PENALTY_SECONDS);
            }

            if ($room->ends_at === null || $now->gte($room->ends_at)) {
                $room->status = 'failed';
                $room->remaining_seconds = 0;
                $room->finished_at = $now;
                $room->save();

                return [
                    'status' => 200,
                    'data' => array_merge(
                        [
                            'hint_unlocked' => false,
                            'penalty_seconds' => Room::HINT_PENALTY_SECONDS,
                            'message' => 'Mở gợi ý (-15s) làm hết thời gian! Nhiệm vụ thất bại.',
                        ],
                        RoomController::buildRoomStatePayload($room, $user)
                    ),
                ];
            }

            $room->save();

            $challengeState->hint_unlocked_at = $now;
            $challengeState->hint_unlocked_by_user_id = $user->id;
            $challengeState->save();

            $this->recordSystemMessage(
                $room->id,
                "{$user->name} đã mở khóa gợi ý Lớp {$challenge->order_index} (-15s)."
            );

            return [
                'status' => 200,
                'data' => array_merge(
                    [
                        'hint_unlocked' => true,
                        'penalty_seconds' => Room::HINT_PENALTY_SECONDS,
                        'message' => "Đã mở khóa gợi ý Lớp {$challenge->order_index} (-15s).",
                    ],
                    RoomController::buildRoomStatePayload($room, $user)
                ),
            ];
        });

        return response()->json($result['data'], $result['status']);
    }

    /**
     * Xử lý nộp & khóa mảnh của từng nhánh ở Lớp 4 Boss (Dual-Key Lock-in).
     *
     * @return array{status: int, data: array<string, mixed>}
     */
    private function handleDualKeyBossSubmit(
        Room $room,
        Challenge $challenge,
        RoomChallengeState $challengeState,
        User $user,
        string $myBranch,
        string $rawAnswer,
        Carbon $now
    ): array {
        $branchLocks = is_array($challengeState->branch_locks) ? $challengeState->branch_locks : [];

        if (isset($branchLocks[$myBranch])) {
            return [
                'status' => 422,
                'data' => ['message' => 'Nhánh của bạn đã khóa mảnh thành công, hãy hỗ trợ đồng đội khóa mảnh còn lại.'],
            ];
        }

        $challengeState->attempts = $challengeState->attempts + 1;

        $expectedMap = json_decode((string) $challenge->correct_answer, true);
        $expectedShard = is_array($expectedMap) ? (string) ($expectedMap[$myBranch] ?? '') : '';

        $isCorrect = $expectedShard !== ''
            && strtolower(trim($rawAnswer)) === strtolower(trim($expectedShard));

        if (! $isCorrect) {
            $challengeState->save();

            return $this->applyWrongPenaltyResponse($room, $user, $now);
        }

        $branchLabel = $myBranch === 'frontend' ? 'Frontend' : 'Backend';

        $branchLocks[$myBranch] = [
            'user_id' => $user->id,
            'user_name' => $user->name,
            'locked_at' => $now->toIso8601String(),
        ];
        $challengeState->branch_locks = $branchLocks;

        $bothLocked = isset($branchLocks['frontend']) && isset($branchLocks['backend']);

        if (! $bothLocked) {
            $challengeState->save();

            $this->recordSystemMessage(
                $room->id,
                "{$user->name} (nhánh {$branchLabel}) đã khóa thành công mảnh Boss! Chờ nhánh còn lại."
            );

            return [
                'status' => 200,
                'data' => array_merge(
                    [
                        'correct' => true,
                        'partial_lock' => true,
                        'locked_branch' => $myBranch,
                        'boss_defeated' => false,
                        'penalty_seconds' => 0,
                        'message' => "Chính xác! Đã khóa mảnh nhánh {$branchLabel}. Hãy hỗ trợ đồng đội khóa mảnh còn lại để hạ Boss!",
                    ],
                    RoomController::buildRoomStatePayload($room, $user)
                ),
            ];
        }

        $challengeState->status = 'solved';
        $challengeState->solved_by_user_id = $user->id;
        $challengeState->solved_at = $now;
        $challengeState->save();

        $room->boss_hp = 0;
        $room->status = 'victory';
        $room->finished_at = $now;
        $room->remaining_seconds = max(0, (int) $now->diffInSeconds($room->ends_at, false));
        $room->save();

        $this->recordSystemMessage(
            $room->id,
            "Cả hai nhánh đã khóa đủ mảnh Boss — {$user->name} tung đòn kết liễu Gatekeeper Phantom! Chiến thắng!"
        );

        return [
            'status' => 200,
            'data' => array_merge(
                [
                    'correct' => true,
                    'partial_lock' => false,
                    'locked_branch' => $myBranch,
                    'boss_defeated' => true,
                    'penalty_seconds' => 0,
                    'message' => 'Chính xác! Cả 2 nhánh đã khóa kép thành công và hạ gục Gatekeeper Phantom — Chiến thắng!',
                ],
                RoomController::buildRoomStatePayload($room, $user)
            ),
        ];
    }

    /**
     * Áp dụng phạt -30s khi nộp đáp án sai và tự chốt thất bại nếu hết giờ.
     *
     * @return array{status: int, data: array<string, mixed>}
     */
    private function applyWrongPenaltyResponse(
        Room $room,
        User $user,
        Carbon $now
    ): array {
        $room->wrong_attempts = $room->wrong_attempts + 1;
        if ($room->ends_at !== null) {
            $room->ends_at = $room->ends_at->copy()->subSeconds(Room::WRONG_PENALTY_SECONDS);
        }
        $message = 'Đáp án chưa chính xác! Bị trừ 30 giây.';

        if ($room->ends_at === null || $now->gte($room->ends_at)) {
            $room->status = 'failed';
            $room->remaining_seconds = 0;
            $room->finished_at = $now;
            $message = 'Đáp án chưa chính xác! Đã hết thời gian, nhiệm vụ thất bại.';
        }

        $room->save();

        return [
            'status' => 200,
            'data' => array_merge(
                [
                    'correct' => false,
                    'penalty_seconds' => Room::WRONG_PENALTY_SECONDS,
                    'message' => $message,
                ],
                RoomController::buildRoomStatePayload($room, $user)
            ),
        ];
    }

    /**
     * Ghi sự kiện hệ thống vào kênh tin nhắn của phòng.
     */
    private function recordSystemMessage(int $roomId, string $body): void
    {
        RoomMessage::create([
            'room_id' => $roomId,
            'user_id' => null,
            'sender_name' => 'Hệ thống',
            'branch_code' => 'system',
            'type' => 'system',
            'body' => mb_substr($body, 0, 300),
        ]);
    }
}
