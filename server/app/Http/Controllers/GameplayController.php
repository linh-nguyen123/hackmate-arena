<?php

namespace App\Http\Controllers;

use App\Models\Challenge;
use App\Models\Room;
use App\Models\RoomChallengeState;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class GameplayController extends Controller
{
    /**
     * Nộp đáp án cho một ải trong phòng đang chơi (khóa bi quan, phạt -30s khi sai, mở khóa liên hoàn & hạ Boss khi đúng).
     */
    public function submit(Request $request, string $code, Challenge $challenge): JsonResponse
    {
        $validated = $request->validate([
            'answer' => ['required', 'string', 'max:500'],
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

            $challengeState->attempts = $challengeState->attempts + 1;

            $isCorrect = match ($challenge->question_type) {
                'mcq' => strtoupper(trim($validated['answer'])) === strtoupper(trim((string) $challenge->correct_answer)),
                default => strtolower(trim($validated['answer'])) === strtolower(trim((string) $challenge->correct_answer)),
            };

            if (! $isCorrect) {
                $challengeState->save();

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

            $message = "Chính xác! Đã vượt qua ải {$challenge->code}.";

            if ($challenge->branch_code === 'boss') {
                $room->boss_hp = 0;
                $room->status = 'victory';
                $room->finished_at = $now;
                $room->remaining_seconds = max(0, (int) $now->diffInSeconds($room->ends_at, false));
                $room->save();
                $message = 'Chính xác! Đã hạ gục Gatekeeper Phantom — Chiến thắng!';
            }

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
}
