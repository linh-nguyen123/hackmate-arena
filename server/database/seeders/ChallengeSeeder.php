<?php

namespace Database\Seeders;

use App\Models\Challenge;
use Illuminate\Database\Seeder;

class ChallengeSeeder extends Seeder
{
    /**
     * Seed đúng 3 ải cố định cho kịch bản Co-op Operation Firewall (v1.1).
     */
    public function run(): void
    {
        $challenges = [
            [
                'code' => 'FE-1',
                'branch_code' => 'frontend',
                'order_index' => 1,
                'title' => 'Gỡ kẹt CORS & Credentials',
                'topic' => 'CORS & Preflight',
                'prompt' => "Ứng dụng Vite React (http://localhost:5173) gửi request kèm `withCredentials: true` sang API Laravel nhưng bị trình duyệt chặn hoàn toàn.\nHãy hỏi đồng đội Backend xem file `config/cors.php` hiện tại đang cấu hình sai ở điểm nào?",
                'question_type' => 'mcq',
                'options' => [
                    ['key' => 'A', 'label' => "Không được đặt allowed_origins là '*' khi supports_credentials đang bật true; phải khai báo rõ origin (vd: http://localhost:5173)."],
                    ['key' => 'B', 'label' => 'Phải đổi mọi request GET thành POST trong Axios để trình duyệt bỏ qua kiểm tra CORS.'],
                    ['key' => 'C', 'label' => 'Trình duyệt chặn localhost ở cổng 5173 nếu không bật chứng chỉ HTTPS.'],
                    ['key' => 'D', 'label' => 'Thiếu header Content-Length trong phản hồi từ Laravel.'],
                ],
                'correct_answer' => 'A',
                'hint' => 'Hỏi Backend đối chiếu cặp cấu hình allowed_origins và supports_credentials trong config/cors.php.',
                'prerequisite_codes' => [],
                'intel_map' => [
                    'backend' => "[MANH MỐI CHO FE-1] Trích config/cors.php hiện tại của Backend:\n'allowed_origins' => ['*'],\n'supports_credentials' => true,\n'allowed_methods' => ['*']",
                ],
            ],
            [
                'code' => 'BE-1',
                'branch_code' => 'backend',
                'order_index' => 2,
                'title' => 'Khôi phục Header Xác thực',
                'topic' => 'HTTP Bearer Auth',
                'prompt' => "API Gateway đang lọc nhầm header xác thực nên Sanctum trả về 401 hàng loạt.\nHãy hỏi đồng đội Frontend xem Axios interceptor ở client đang đính kèm token qua tên HTTP Header nào?",
                'question_type' => 'text_flag',
                'options' => null,
                'correct_answer' => 'Authorization',
                'hint' => 'Tên header HTTP chuẩn dùng cho Bearer token (bắt đầu bằng Auth...).',
                'prerequisite_codes' => [],
                'intel_map' => [
                    'frontend' => "[MANH MỐI CHO BE-1] Đoạn interceptor trong client/src/api/client.js:\nconst token = localStorage.getItem('token');\nconfig.headers.Authorization = `Bearer \${token}`;\n(Client gửi token theo chuẩn HTTP Bearer RFC 6750).",
                ],
            ],
            [
                'code' => 'BOSS-FINAL',
                'branch_code' => 'boss',
                'order_index' => 3,
                'title' => 'Đòn Kết Liễu: Khóa Lõi Gatekeeper',
                'topic' => 'Final Co-op Override',
                'prompt' => "Cả 2 lớp tường lửa đã mở! Lõi Gatekeeper Phantom yêu cầu mã lệnh kết liễu theo mẫu:\nKILL-<MẢNH_FRONTEND>-<MẢNH_BACKEND>\nHai thành viên hãy đọc mảnh mã của nhánh mình trong hộp Dữ kiện đồng đội và ghép lại để hạ Boss (100 HP → 0 HP)!",
                'question_type' => 'text_flag',
                'options' => null,
                'correct_answer' => 'KILL-CYBER404-LOCK84',
                'hint' => 'Ghép đúng mẫu KILL-<MẢNH_FE>-<MẢNH_BE> từ 2 mảnh ghép phát riêng cho Frontend và Backend.',
                'prerequisite_codes' => ['FE-1', 'BE-1'],
                'intel_map' => [
                    'frontend' => '[MẢNH KẾT LIỄU #1 - FRONTEND] Mảnh mã của nhánh Frontend là: CYBER404 (ghép vào vị trí <MẢNH_FRONTEND>).',
                    'backend' => '[MẢNH KẾT LIỄU #2 - BACKEND] Mảnh mã của nhánh Backend là: LOCK84 (ghép vào vị trí <MẢNH_BACKEND>).',
                ],
            ],
        ];

        $codes = [];
        foreach ($challenges as $challengeData) {
            $codes[] = $challengeData['code'];

            Challenge::updateOrCreate(
                ['code' => $challengeData['code']],
                $challengeData
            );
        }

        Challenge::query()
            ->whereNotIn('code', $codes)
            ->whereDoesntHave('roomStates')
            ->delete();
    }
}
