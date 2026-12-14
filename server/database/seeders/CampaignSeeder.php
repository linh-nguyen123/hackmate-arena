<?php

namespace Database\Seeders;

use App\Models\Campaign;
use App\Models\Challenge;
use Illuminate\Database\Seeder;

class CampaignSeeder extends Seeder
{
    /**
     * Seed 2 chiến dịch Co-op Hackathon Escape & Boss Raid kèm hệ thống ải bất đối xứng.
     */
    public function run(): void
    {
        $campaigns = [
            [
                'campaign' => [
                    'title' => 'Khủng hoảng Cổng API: Operation Firewall',
                    'slug' => 'operation-firewall-2p',
                    'description' => 'Tường lửa nội bộ bị đảo cấu hình khiến ứng dụng React mất kết nối hoàn toàn với API Laravel. Hai kỹ sư Frontend và Backend phải trao đổi log thực tế để mở khóa liên hoàn và hạ Gatekeeper Phantom trong 10 phút.',
                    'difficulty' => 'easy',
                    'required_players' => 2,
                    'branches' => ['frontend', 'backend'],
                    'time_limit_seconds' => 600,
                    'wrong_penalty_seconds' => 30,
                    'boss_name' => 'Gatekeeper Phantom',
                    'boss_max_hp' => 500,
                ],
                'challenges' => [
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
                        'boss_phase' => null,
                        'boss_damage' => 0,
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
                        'correct_answer' => 'Authorization|||Authorization: Bearer <token>|||Authorization: Bearer',
                        'hint' => 'Tên header HTTP chuẩn dùng cho Bearer token (bắt đầu bằng Auth...).',
                        'prerequisite_codes' => [],
                        'intel_map' => [
                            'frontend' => "[MANH MỐI CHO BE-1] Đoạn interceptor trong client/src/api/client.js:\nconst token = localStorage.getItem('token');\nconfig.headers.Authorization = `Bearer \${token}`;\n(Client gửi token theo chuẩn HTTP Bearer RFC 6750).",
                        ],
                        'boss_phase' => null,
                        'boss_damage' => 0,
                    ],
                    [
                        'code' => 'FE-2',
                        'branch_code' => 'frontend',
                        'order_index' => 3,
                        'title' => 'Giải mã Cổng Kết nối War Room',
                        'topic' => 'API Gateway & Port',
                        'prompt' => "Màn hình War Room yêu cầu nhập mã cổng kết nối theo đúng định dạng:\nGATE-<PORT>-<CODENAME>\nHãy hỏi đồng đội Backend thông tin cổng Laravel đang chạy và codename trong log gateway nội bộ.",
                        'question_type' => 'text_flag',
                        'options' => null,
                        'correct_answer' => 'GATE-5000-COMMANDER|||5000-COMMANDER',
                        'hint' => 'Ghép giá trị port và codename từ log GATEWAY_BOOT / GATEWAY_TAG mà Backend vừa mở được.',
                        'prerequisite_codes' => ['FE-1', 'BE-1'],
                        'intel_map' => [
                            'backend' => "[MANH MỐI CHO FE-2] Trích log Gateway nội bộ của Backend:\n[GATEWAY_BOOT] upstream_port=5000\n[GATEWAY_TAG] codename=COMMANDER\n-> Chuỗi kết nối đầy đủ: GATE-5000-COMMANDER",
                        ],
                        'boss_phase' => null,
                        'boss_damage' => 0,
                    ],
                    [
                        'code' => 'BE-2',
                        'branch_code' => 'backend',
                        'order_index' => 4,
                        'title' => 'Chuẩn hóa Validation Response',
                        'topic' => 'Laravel HTTP 422',
                        'prompt' => "Form đăng nhập React không hiển thị được lỗi trường dữ liệu từ server.\nHỏi đồng đội Frontend xem code Axios đang bắt HTTP status code và cấu trúc JSON lỗi nào?",
                        'question_type' => 'mcq',
                        'options' => [
                            ['key' => 'A', 'label' => 'HTTP 400 với JSON { "ok": false, "errText": "..." }'],
                            ['key' => 'B', 'label' => 'HTTP 422 với JSON { "message": "...", "errors": { ... } }'],
                            ['key' => 'C', 'label' => 'HTTP 200 với JSON { "status": "validation_failed" }'],
                            ['key' => 'D', 'label' => 'HTTP 500 trả về toàn bộ HTML stack trace'],
                        ],
                        'correct_answer' => 'B',
                        'hint' => 'Đối chiếu đúng status code và 2 thuộc tính JSON mà Frontend đang đọc trong khối catch.',
                        'prerequisite_codes' => ['FE-1', 'BE-1'],
                        'intel_map' => [
                            'frontend' => "[MANH MỐI CHO BE-2] Trích code bắt lỗi trong LoginPage.jsx của Frontend:\nconst msg = err.response?.data?.message;\nconst fieldErrors = err.response?.data?.errors;\nif (err.response?.status === 422) { ... }",
                        ],
                        'boss_phase' => null,
                        'boss_damage' => 0,
                    ],
                    [
                        'code' => 'BOSS-1FE',
                        'branch_code' => 'frontend',
                        'order_index' => 5,
                        'title' => 'Phá khiên Boss 1: Chặn XSS & CSP',
                        'topic' => 'XSS & Content-Security-Policy',
                        'prompt' => "Gatekeeper Phantom đang chèn thẻ `<script>alert(1)</script>` vào luồng chat đội.\nHỏi Backend chính sách Content-Security-Policy đang bật trên server và chọn cách render an toàn phía React?",
                        'question_type' => 'mcq',
                        'options' => [
                            ['key' => 'A', 'label' => 'Dùng dangerouslySetInnerHTML cho mọi tin nhắn và thêm unsafe-inline vào CSP.'],
                            ['key' => 'B', 'label' => 'Render chuỗi thuần qua JSX {event.message} để React tự escape, kết hợp CSP của server chặn inline script.'],
                            ['key' => 'C', 'label' => 'Lưu tin nhắn vào localStorage rồi chạy eval() để hiển thị.'],
                            ['key' => 'D', 'label' => 'Tắt hẳn header Content-Security-Policy trên Laravel.'],
                        ],
                        'correct_answer' => 'B',
                        'hint' => 'Kết hợp cơ chế auto-escape mặc định của JSX với header CSP chặn inline script từ Backend.',
                        'prerequisite_codes' => ['FE-2', 'BE-2'],
                        'intel_map' => [
                            'backend' => "[MANH MỐI CHO BOSS-1FE] Trích header bảo mật của Backend:\nContent-Security-Policy: default-src 'self'; script-src 'self'\n(Server cấm tuyệt đối inline script / unsafe-inline).",
                        ],
                        'boss_phase' => 1,
                        'boss_damage' => 150,
                    ],
                    [
                        'code' => 'BOSS-1BE',
                        'branch_code' => 'backend',
                        'order_index' => 6,
                        'title' => 'Phá khiên Boss 2: Khóa Race Condition',
                        'topic' => 'DB Transaction & Row Lock',
                        'prompt' => "Boss lợi dụng 2 request gửi đồng thời để gây sai lệch HP và bỏ qua bước kiểm tra.\nHỏi Frontend log bất thường khi bấm song song và chọn giải pháp chuẩn trong Laravel?",
                        'question_type' => 'mcq',
                        'options' => [
                            ['key' => 'A', 'label' => 'Chèn sleep(2) trước khi cập nhật MySQL.'],
                            ['key' => 'B', 'label' => 'Bọc toàn bộ logic chấm bài trong DB::transaction(...) kết hợp ->lockForUpdate() trên room và challenge state.'],
                            ['key' => 'C', 'label' => 'Chuyển trạng thái phòng ra biến global PHP thay vì dùng MySQL.'],
                            ['key' => 'D', 'label' => 'Bỏ kiểm tra trạng thái unlocked trước khi trừ HP Boss.'],
                        ],
                        'correct_answer' => 'B',
                        'hint' => 'Cần khóa dòng dữ liệu (pessimistic lock) trong một database transaction của InnoDB.',
                        'prerequisite_codes' => ['FE-2', 'BE-2'],
                        'intel_map' => [
                            'frontend' => "[MANH MỐI CHO BOSS-1BE] Log kiểm thử tải từ Frontend:\nKhi 2 thành viên bấm gửi gần như cùng lúc (t=12.004s), boss_hp bị trừ trùng 2 lần vì request đọc trạng thái cũ trước khi transaction trước kịp commit.",
                        ],
                        'boss_phase' => 1,
                        'boss_damage' => 150,
                    ],
                    [
                        'code' => 'BOSS-FINAL',
                        'branch_code' => 'boss',
                        'order_index' => 7,
                        'title' => 'Đòn Kết Liễu: Khóa Lõi Gatekeeper',
                        'topic' => 'Final Override Key',
                        'prompt' => "Cả 2 khiên đã vỡ! Lõi Gatekeeper Phantom yêu cầu mã lệnh kết liễu theo mẫu:\nKILL-<MẢNH_FRONTEND>-<MẢNH_BACKEND>\nCả hai thành viên hãy đọc mảnh mã của nhánh mình trong hộp Dữ kiện đồng đội và ghép lại để tiêu diệt Boss!",
                        'question_type' => 'text_flag',
                        'options' => null,
                        'correct_answer' => 'KILL-CYBER404-LOCK84|||CYBER404-LOCK84',
                        'hint' => 'Ghép đúng mẫu KILL-<MẢNH_FE>-<MẢNH_BE> từ 2 mảnh ghép phát riêng cho Frontend và Backend.',
                        'prerequisite_codes' => ['BOSS-1FE', 'BOSS-1BE'],
                        'intel_map' => [
                            'frontend' => '[MẢNH KẾT LIỄU #1 - FRONTEND] Mảnh mã của nhánh Frontend là: CYBER404 (ghép vào vị trí <MẢNH_FRONTEND>).',
                            'backend' => '[MẢNH KẾT LIỄU #2 - BACKEND] Mảnh mã của nhánh Backend là: LOCK84 (ghép vào vị trí <MẢNH_BACKEND>).',
                        ],
                        'boss_phase' => 2,
                        'boss_damage' => 200,
                    ],
                ],
            ],
            [
                'campaign' => [
                    'title' => 'Sự cố Production: Zero-Day Core',
                    'slug' => 'zero-day-core-3p',
                    'description' => 'Mã độc zero-day tấn công đồng loạt tầng giao diện React, API Laravel và MySQL Production. Ba chuyên gia Frontend, Backend và DB & Security phải phối hợp giải mã xoay vòng 3 nhánh để tiêu diệt Zero-Day Core trong 15 phút.',
                    'difficulty' => 'hard',
                    'required_players' => 3,
                    'branches' => ['frontend', 'backend', 'db_security'],
                    'time_limit_seconds' => 900,
                    'wrong_penalty_seconds' => 30,
                    'boss_name' => 'Zero-Day Core',
                    'boss_max_hp' => 900,
                ],
                'challenges' => [
                    [
                        'code' => 'FE-1',
                        'branch_code' => 'frontend',
                        'order_index' => 1,
                        'title' => 'Dập Bão Request Polling',
                        'topic' => 'React Polling & Cleanup',
                        'prompt' => "Khi mạng chập chờn, trang War Room bắn quá nhiều request trùng lặp.\nHỏi đồng đội DB & Security log cảnh báo tần suất kết nối, rồi chọn cách cài đặt polling an toàn nhất trong React?",
                        'question_type' => 'mcq',
                        'options' => [
                            ['key' => 'A', 'label' => 'Dùng setInterval(fetchState, 200) và không cần dọn dẹp khi rời trang.'],
                            ['key' => 'B', 'label' => 'Dùng setTimeout đệ quy (1000ms) sau khi request trước kết thúc, kèm clearTimeout khi unmount useEffect.'],
                            ['key' => 'C', 'label' => 'Gọi trực tiếp fetchState() bên trong thân hàm render của component.'],
                            ['key' => 'D', 'label' => 'Chạy vòng lặp while(true) gọi Axios liên tục.'],
                        ],
                        'correct_answer' => 'B',
                        'hint' => 'Chỉ đặt lịch lần poll tiếp theo sau khi request hiện tại đã xong, và cleanup trong useEffect.',
                        'prerequisite_codes' => [],
                        'intel_map' => [
                            'db_security' => '[MANH MỐI CHO FE-1] Giám sát MySQL phát hiện tới 18 request/giây từ một tab trình duyệt vì setInterval tiếp tục xếp hàng khi request cũ chưa trả về.',
                        ],
                        'boss_phase' => null,
                        'boss_damage' => 0,
                    ],
                    [
                        'code' => 'BE-1',
                        'branch_code' => 'backend',
                        'order_index' => 2,
                        'title' => 'Xử lý N+1 Query API State',
                        'topic' => 'Eloquent Eager Loading',
                        'prompt' => "Endpoint GET /api/rooms/{code}/state bị chậm bất thường.\nHỏi đồng đội Frontend triệu chứng đo được và chọn cách tối ưu truy vấn đúng trong Laravel Eloquent?",
                        'question_type' => 'mcq',
                        'options' => [
                            ['key' => 'A', 'label' => "Dùng eager loading ->with(['campaign', 'members.user', 'challengeStates.challenge']) để nạp 1 lượt."],
                            ['key' => 'B', 'label' => 'Thêm sleep(0) giữa mỗi vòng lặp foreach để giảm tải CPU.'],
                            ['key' => 'C', 'label' => 'Xóa toàn bộ khóa ngoại trong MySQL để query nhanh hơn.'],
                            ['key' => 'D', 'label' => 'Chuyển danh sách thử thách sang lưu tạm trong session cookie.'],
                        ],
                        'correct_answer' => 'A',
                        'hint' => 'Giải bài toán N+1 bằng Eager Loading các quan hệ cần thiết trước khi serialize JSON.',
                        'prerequisite_codes' => [],
                        'intel_map' => [
                            'frontend' => '[MANH MỐI CHO BE-1] Dữ liệu từ Frontend cho thấy GET /api/rooms/{code}/state mất tới 900ms khi phòng có nhiều ải do server lặp truy vấn từng challenge trong vòng foreach.',
                        ],
                        'boss_phase' => null,
                        'boss_damage' => 0,
                    ],
                    [
                        'code' => 'DB-1',
                        'branch_code' => 'db_security',
                        'order_index' => 3,
                        'title' => 'Chặn đứng SQL Injection',
                        'topic' => 'SQL Injection Defense',
                        'prompt' => "Kẻ tấn công đang thử payload `' OR 1=1 --` vào ô mã phòng.\nHỏi đồng đội Backend đoạn query bị lỗi đang viết ra sao, và nhập tên cơ chế chuẩn của MySQL/PDO giúp tách biệt cú pháp SQL với tham số người dùng (tiếng Anh).",
                        'question_type' => 'text_flag',
                        'options' => null,
                        'correct_answer' => 'prepared statement|||prepared statements|||parameter binding|||parameterized query',
                        'hint' => 'Cơ chế biên dịch trước câu lệnh SQL với placeholder ? hoặc :code (Prepared ... / Parameter ...).',
                        'prerequisite_codes' => [],
                        'intel_map' => [
                            'backend' => "[MANH MỐI CHO DB-1] Nhật ký kiểm tra mã nguồn từ Backend:\nĐoạn truy vấn đang bị chèn payload `' OR 1=1 --` là:\nDB::select(\"SELECT * FROM rooms WHERE join_code = '\" . \$code . \"'\");\nCần thay nối chuỗi bằng cơ chế gì?",
                        ],
                        'boss_phase' => null,
                        'boss_damage' => 0,
                    ],
                    [
                        'code' => 'FE-2',
                        'branch_code' => 'frontend',
                        'order_index' => 4,
                        'title' => 'Đồng bộ Đồng hồ Không Lệch Giờ',
                        'topic' => 'Server Clock Sync',
                        'prompt' => "Đồng hồ máy cá nhân bị lệch múi giờ so với server.\nHỏi đồng đội DB & Security hai mốc `server_now` và `ends_at` đang ghi nhận trong hệ thống, rồi nhập chính xác số giây còn lại của đội (ví dụ: 180).",
                        'question_type' => 'text_flag',
                        'options' => null,
                        'correct_answer' => '300|||300s',
                        'hint' => 'Lấy hiệu (ends_at - server_now) quy đổi ra tổng số giây.',
                        'prerequisite_codes' => ['FE-1', 'DB-1'],
                        'intel_map' => [
                            'db_security' => "[MANH MỐI CHO FE-2] Dữ liệu mốc thời gian từ DB:\nserver_now = 2026-12-10 14:10:00\nends_at    = 2026-12-10 14:15:00\nHãy tính chính xác số giây còn lại giữa 2 mốc này.",
                        ],
                        'boss_phase' => null,
                        'boss_damage' => 0,
                    ],
                    [
                        'code' => 'BE-2',
                        'branch_code' => 'backend',
                        'order_index' => 5,
                        'title' => 'Bịt Lỗ Hổng IDOR Phòng Chơi',
                        'topic' => 'Authorization & IDOR',
                        'prompt' => "Kẻ lạ mặt đang dò join_code của đội khác để xem trộm dữ liệu.\nHỏi Frontend dấu hiệu phát hiện trên Network tab và chọn biện pháp kiểm tra quyền đúng ở Controller?",
                        'question_type' => 'mcq',
                        'options' => [
                            ['key' => 'A', 'label' => 'Chỉ ẩn liên kết phòng trên thanh điều hướng React.'],
                            ['key' => 'B', 'label' => 'Truy vấn RoomMember theo (room_id, auth()->id()); nếu không tồn tại thì trả ngay 403 Forbidden.'],
                            ['key' => 'C', 'label' => 'Đặt join_code là số nguyên tăng dần 1, 2, 3.'],
                            ['key' => 'D', 'label' => 'Vẫn trả 200 OK nhưng xóa trường team_name.'],
                        ],
                        'correct_answer' => 'B',
                        'hint' => 'Luôn kiểm tra quyền sở hữu/thành viên (membership check) phía server trước khi trả dữ liệu.',
                        'prerequisite_codes' => ['BE-1', 'FE-1'],
                        'intel_map' => [
                            'frontend' => "[MANH MỐI CHO BE-2] Dữ liệu tab Network từ Frontend:\nChỉ cần đổi join_code trên URL GET /api/rooms/HM-9999/state bằng Bearer token của một user ngoài phòng là vẫn xem được thông tin nếu server không kiểm tra tư cách thành viên.",
                        ],
                        'boss_phase' => null,
                        'boss_damage' => 0,
                    ],
                    [
                        'code' => 'DB-2',
                        'branch_code' => 'db_security',
                        'order_index' => 6,
                        'title' => 'Khóa Nhánh Duy Nhất Trong MySQL',
                        'topic' => 'Composite UNIQUE Index',
                        'prompt' => "Hỏi đồng đội Backend yêu cầu nghiệp vụ của bảng `room_members`.\nNhập tên loại ràng buộc/chỉ mục trong MySQL 8.4 trên cặp cột `(room_id, branch_code)` giúp cấm 2 người chọn trùng nhánh nhưng vẫn cho phép nhiều hàng mang `NULL` cùng lúc.",
                        'question_type' => 'text_flag',
                        'options' => null,
                        'correct_answer' => 'unique|||unique key|||unique index|||composite unique',
                        'hint' => 'Trong MySQL 8.4, loại chỉ mục duy nhất (UNIQUE ...) vẫn cho phép nhiều giá trị NULL trong cùng cột.',
                        'prerequisite_codes' => ['DB-1', 'BE-1'],
                        'intel_map' => [
                            'backend' => "[MANH MỐI CHO DB-2] Nghiệp vụ sảnh Lobby từ Backend:\nNhiều người mới vào phòng cùng giữ branch_code = NULL chưa chọn nhánh, nhưng trong cùng 1 phòng tối đa chỉ 1 người giữ một nhánh thật (vd 'frontend'). Cần đặt ràng buộc nào trên cặp (room_id, branch_code)?",
                        ],
                        'boss_phase' => null,
                        'boss_damage' => 0,
                    ],
                    [
                        'code' => 'BOSS-1FE',
                        'branch_code' => 'frontend',
                        'order_index' => 7,
                        'title' => 'Phá khiên Boss 1: Xử lý Phiên Hết Hạn (401)',
                        'topic' => 'Axios 401 Interceptor',
                        'prompt' => "Zero-Day Core vừa thu hồi toàn bộ Sanctum token trên server.\nHỏi đồng đội Backend mã lỗi middleware trả về và chọn cách xử lý sạch sẽ ở Axios Response Interceptor?",
                        'question_type' => 'mcq',
                        'options' => [
                            ['key' => 'A', 'label' => 'Giữ token cũ trong localStorage và thử gọi lại API vô hạn lần.'],
                            ['key' => 'B', 'label' => 'Khi gặp 401 Unauthorized (ngoài /login, /register), xóa token khỏi localStorage và điều hướng về /login.'],
                            ['key' => 'C', 'label' => 'Chuyển request sang phương thức PUT để vượt qua middleware.'],
                            ['key' => 'D', 'label' => 'Ẩn thông báo lỗi và giữ nguyên màn hình cũ.'],
                        ],
                        'correct_answer' => 'B',
                        'hint' => 'Xóa token hết hạn khỏi bộ nhớ trình duyệt và đưa người dùng về trang đăng nhập.',
                        'prerequisite_codes' => ['FE-2', 'BE-2', 'DB-2'],
                        'intel_map' => [
                            'backend' => "[MANH MỐI CHO BOSS-1FE] Phản hồi từ Sanctum Auth Middleware của Backend:\nHTTP/1.1 401 Unauthorized\n{\"message\": \"Unauthenticated.\"}",
                        ],
                        'boss_phase' => 1,
                        'boss_damage' => 200,
                    ],
                    [
                        'code' => 'BOSS-1BE',
                        'branch_code' => 'backend',
                        'order_index' => 8,
                        'title' => 'Phá khiên Boss 2: Chống Soi F12',
                        'topic' => 'Eloquent #[Hidden] & Intel Filtering',
                        'prompt' => "Hỏi đồng đội DB & Security kết quả kiểm tra gói tin JSON qua Network/Audit.\nChọn giải pháp đúng chuẩn Laravel 13 để bảo vệ đáp án và dữ kiện bất đối xứng?",
                        'question_type' => 'mcq',
                        'options' => [
                            ['key' => 'A', 'label' => 'Chỉ ẩn đáp án trên React bằng thuộc tính CSS display: none.'],
                            ['key' => 'B', 'label' => "Khai báo #[Hidden(['correct_answer', 'intel_map'])] trên Challenge và lọc riêng held_intel theo branch_code của user."],
                            ['key' => 'C', 'label' => 'Mã hóa Base64 toàn bộ correct_answer trước khi gửi xuống trình duyệt.'],
                            ['key' => 'D', 'label' => 'Đổi tên cột correct_answer thành secret_text khi trả JSON.'],
                        ],
                        'correct_answer' => 'B',
                        'hint' => 'Chặn serialize cột nhạy cảm ở Model và chỉ trả dữ kiện thuộc nhánh của người gọi ở server.',
                        'prerequisite_codes' => ['FE-2', 'BE-2', 'DB-2'],
                        'intel_map' => [
                            'db_security' => "[MANH MỐI CHO BOSS-1BE] Cảnh báo Security Audit khi kiểm tra JSON payload từ API state:\nNếu Model Challenge serialize toàn bộ cột ra JSON thì người chơi mở DevTools F12 sẽ đọc được cả đáp án (correct_answer) lẫn manh mối của nhánh khác (intel_map)!",
                        ],
                        'boss_phase' => 1,
                        'boss_damage' => 200,
                    ],
                    [
                        'code' => 'BOSS-1DB',
                        'branch_code' => 'db_security',
                        'order_index' => 9,
                        'title' => 'Phá khiên Boss 3: Toàn vẹn Lịch sử Trận đấu',
                        'topic' => 'Foreign Key Referential Action',
                        'prompt' => "Hỏi đồng đội Frontend báo cáo sự cố khi xóa một tài khoản user test khỏi hệ thống.\nChọn hành vi khóa ngoại đúng cho cột `solved_by_user_id` (`room_challenge_states`) và `user_id` (`room_events`)?",
                        'question_type' => 'mcq',
                        'options' => [
                            ['key' => 'A', 'label' => 'ON DELETE CASCADE để tự động xóa hết nhật ký trận đấu liên quan.'],
                            ['key' => 'B', 'label' => 'ON DELETE SET NULL (nullable + nullOnDelete) để giữ nguyên lịch sử trận đấu.'],
                            ['key' => 'C', 'label' => 'Bỏ luôn khóa ngoại trên 2 bảng để khỏi bị lỗi.'],
                            ['key' => 'D', 'label' => 'Đổi giá trị user_id thành 0 khi xóa user.'],
                        ],
                        'correct_answer' => 'B',
                        'hint' => 'Muốn xóa bản ghi cha mà bản ghi con lịch sử vẫn tồn tại thì cột FK cần nullable và dùng SET NULL.',
                        'prerequisite_codes' => ['FE-2', 'BE-2', 'DB-2'],
                        'intel_map' => [
                            'frontend' => "[MANH MỐI CHO BOSS-1DB] Báo cáo sự cố từ Frontend khi hiển thị Bảng xếp hạng:\nSau khi Admin xóa một tài khoản user test, màn hình Result mất sạch dữ liệu người đã giải và nhật ký room_events của cả đội nếu DB dùng CASCADE.",
                        ],
                        'boss_phase' => 1,
                        'boss_damage' => 200,
                    ],
                    [
                        'code' => 'BOSS-FINAL',
                        'branch_code' => 'boss',
                        'order_index' => 10,
                        'title' => 'Đòn Kết Liễu: Vá Lõi Zero-Day Core',
                        'topic' => 'Final Synchronized Patch',
                        'prompt' => "Ba lớp khiên đã sập! Cả 3 thành viên hãy trao đổi đủ 3 mảnh mã vá lỗi đang hiển thị trong hộp Dữ kiện đồng đội và ghép lại theo mẫu:\n<MẢNH_FE>-<MẢNH_BE>-<MẢNH_DB>",
                        'question_type' => 'text_flag',
                        'options' => null,
                        'correct_answer' => 'ZERO-PATCH-2026',
                        'hint' => 'Ghép 3 mảnh của Frontend, Backend và DB & Security cách nhau bởi dấu gạch ngang (-).',
                        'prerequisite_codes' => ['BOSS-1FE', 'BOSS-1BE', 'BOSS-1DB'],
                        'intel_map' => [
                            'frontend' => '[MẢNH VÁ #1 - FRONTEND] Phần đầu của mã kết liễu: ZERO',
                            'backend' => '[MẢNH VÁ #2 - BACKEND] Phần giữa của mã kết liễu: PATCH',
                            'db_security' => '[MẢNH VÁ #3 - DB & SECURITY] Phần cuối của mã kết liễu: 2026',
                        ],
                        'boss_phase' => 2,
                        'boss_damage' => 300,
                    ],
                ],
            ],
        ];

        foreach ($campaigns as $entry) {
            $campaignData = $entry['campaign'];
            $campaign = Campaign::updateOrCreate(
                ['slug' => $campaignData['slug']],
                $campaignData
            );

            $codes = [];
            foreach ($entry['challenges'] as $challengeData) {
                $codes[] = $challengeData['code'];
                Challenge::updateOrCreate(
                    [
                        'campaign_id' => $campaign->id,
                        'code' => $challengeData['code'],
                    ],
                    array_merge($challengeData, ['campaign_id' => $campaign->id])
                );
            }

            $campaign->challenges()
                ->whereNotIn('code', $codes)
                ->whereDoesntHave('roomStates')
                ->delete();
        }
    }
}
