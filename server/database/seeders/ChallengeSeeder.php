<?php

namespace Database\Seeders;

use App\Models\Challenge;
use Illuminate\Database\Seeder;

class ChallengeSeeder extends Seeder
{
    /**
     * Seed 6 bộ đề thực tế x 4 lớp khóa tuần tự (24 thử thách) với 4 cơ chế giải mã bất đối xứng.
     */
    public function run(): void
    {
        $challenges = [
            // =========================================================================
            // KỊCH BẢN 1: OP-FIREWALL — Sự cố CORS & Proxy
            // =========================================================================
            [
                'code' => 'FW-L1',
                'scenario_code' => 'OP-FIREWALL',
                'branch_code' => 'frontend',
                'order_index' => 1,
                'title' => 'Lớp 1: Gỡ kẹt CORS & Credentials',
                'topic' => 'CORS & Preflight',
                'prompt' => "Ứng dụng Vite React (http://localhost:5173) gửi request kèm Cookie/Bearer sang API Laravel nhưng bị trình duyệt chặn ngay từ preflight.\nHãy yêu cầu đồng đội Backend lọc nhật ký cấu hình `config/cors.php` thực tế để xác định đúng nguyên nhân gốc.",
                'question_type' => 'mcq',
                'options' => [
                    ['key' => 'A', 'label' => "allowed_origins đang đặt ['*'] trong khi supports_credentials bật true."],
                    ['key' => 'B', 'label' => "paths thiếu tiền tố 'api/*' nên route /api/login không nhận header CORS."],
                    ['key' => 'C', 'label' => "allowed_methods chỉ cho phép ['GET'] nên preflight OPTIONS và POST bị từ chối."],
                    ['key' => 'D', 'label' => 'allowed_headers bị bỏ trống [] nên header Authorization không được phép gửi.'],
                ],
                'workspace_config' => [
                    'mode' => 'log_diagnosis',
                    'symptom_card' => [
                        'endpoint' => 'POST /api/rooms/join',
                        'status' => 'CORS Preflight Blocked (0)',
                        'browser_error' => 'The value of the Access-Control-Allow-Origin header must not be the wildcard "*" when credentials mode is "include".',
                    ],
                ],
                'correct_answer' => 'A',
                'hint' => 'Hỏi Backend lọc nhóm CONFIG trong config/cors.php: kiểm tra cặp khóa allowed_origins và supports_credentials.',
                'prerequisite_codes' => [],
                'intel_map' => [
                    'backend' => [
                        'kind' => 'log_inspector',
                        'title' => 'Trạm phân tích cấu hình CORS & Preflight',
                        'source' => 'server/config/cors.php + nginx-edge.log',
                        'summary' => 'Lọc bỏ các dòng INFO nhiễu, tìm và ghim (Pin) các dòng CONFIG/ERR phản ánh cấu hình CORS thực tế đang chạy.',
                        'lines' => [
                            ['id' => 'fw-1', 'level' => 'INFO', 'text' => '[boot] Loaded middleware HandleCors@handle (priority=10)'],
                            ['id' => 'fw-2', 'level' => 'CONFIG', 'text' => "paths => ['api/*', 'sanctum/csrf-cookie']"],
                            ['id' => 'fw-3', 'level' => 'INFO', 'text' => '[preflight] Origin=http://localhost:5173 Method=OPTIONS'],
                            ['id' => 'fw-4', 'level' => 'CONFIG', 'text' => "allowed_methods => ['*']"],
                            ['id' => 'fw-5', 'level' => 'WARN', 'text' => '[cache] max_age=0 forces browser revalidation on every request'],
                            ['id' => 'fw-6', 'level' => 'CONFIG', 'text' => "allowed_origins => ['*']"],
                            ['id' => 'fw-7', 'level' => 'CONFIG', 'text' => "allowed_headers => ['*']"],
                            ['id' => 'fw-8', 'level' => 'ERR', 'text' => 'supports_credentials => true conflicts with wildcard origin policy'],
                            ['id' => 'fw-9', 'level' => 'INFO', 'text' => '[gateway] TLSv1.3 handshake completed in 4ms'],
                        ],
                    ],
                ],
            ],
            [
                'code' => 'FW-L2',
                'scenario_code' => 'OP-FIREWALL',
                'branch_code' => 'backend',
                'order_index' => 2,
                'title' => 'Lớp 2: Giải mã Tên Header Xác thực',
                'topic' => 'HTTP Bearer Auth',
                'prompt' => "Lớp 1 đã mở! Tên HTTP Header đính kèm Bearer Token của client đang bị mã hóa trước khi qua Gateway.\nHãy gửi bản mã bên dưới cho đồng đội Frontend hỏi quy tắc giải mã, rồi dùng công cụ giải mã để khôi phục chính xác tên Header.",
                'question_type' => 'cipher_decode',
                'options' => null,
                'workspace_config' => [
                    'mode' => 'cipher_decode',
                    'cipher_label' => 'Bản mã tên Header (chỉ hiển thị cho Backend)',
                    'ciphertext' => $this->caesarShift('Authorization', 3),
                    'expected_format' => 'Tên HTTP Header (chữ cái, giữ nguyên hoa/thường nếu muốn)',
                ],
                'correct_answer' => 'Authorization',
                'hint' => 'Quy tắc dịch Caesar (-3): đẩy mỗi chữ cái lùi lại 3 vị trí trong bảng chữ cái (ví dụ D → A).',
                'prerequisite_codes' => ['FW-L1'],
                'intel_map' => [
                    'frontend' => [
                        'kind' => 'cipher_rule',
                        'title' => 'Quy tắc giải mã Header Interceptor',
                        'source' => 'client/src/api/client.js · Cipher Policy',
                        'summary' => 'Đồng đội Backend đang giữ bản mã của tên Header. Bạn không thấy bản mã — hãy báo quy tắc dưới đây hoặc thử giúp đồng đội bằng Bàn thử nghiệm.',
                        'algorithm_name' => 'Caesar Shift (-3)',
                        'steps' => [
                            'Áp dụng phép dịch Caesar lùi 3 bước (-3) cho từng ký tự chữ cái A–Z / a–z.',
                            'Giữ nguyên chữ số và ký tự đặc biệt (nếu có).',
                            'Kết quả là tên HTTP Header chuẩn mang chuỗi "Bearer <token>".',
                        ],
                        'example' => [
                            'input' => 'KHOOR',
                            'output' => 'HELLO',
                        ],
                    ],
                ],
            ],
            [
                'code' => 'FW-L3',
                'scenario_code' => 'OP-FIREWALL',
                'branch_code' => 'frontend',
                'order_index' => 3,
                'title' => 'Lớp 3: Rà soát Ma trận Reverse Proxy',
                'topic' => 'Reverse Proxy Routing',
                'prompt' => "Lớp 2 đã mở! Lưu lượng SPA sang API cần định tuyến qua đúng nút Tunnel đang mở cổng dự phòng.\nHãy gửi 3 tiêu chí lọc dưới đây cho đồng đội Backend tra bảng Ma trận Proxy và điền đủ 2 thông số cấu hình.",
                'question_type' => 'multi_field',
                'options' => null,
                'workspace_config' => [
                    'mode' => 'multi_field',
                    'criteria' => [
                        ['key' => 'service', 'label' => 'Dịch vụ đích', 'value' => 'api-core'],
                        ['key' => 'status', 'label' => 'Trạng thái nút', 'value' => 'STANDBY'],
                        ['key' => 'tls', 'label' => 'Chứng chỉ TLS', 'value' => 'TLSv1.3'],
                    ],
                    'fields' => [
                        ['key' => 'gate_code', 'label' => 'Mã X-Tunnel-Gate', 'placeholder' => 'VD: PROXY-XXXX'],
                        ['key' => 'port', 'label' => 'Cổng Upstream (Port)', 'placeholder' => 'VD: 8443'],
                    ],
                    'join_with' => ':',
                ],
                'correct_answer' => 'PROXY-5409:8443',
                'hint' => 'Chỉ có 1 dòng thỏa mãn đồng thời service=api-core, status=STANDBY và tls=TLSv1.3.',
                'prerequisite_codes' => ['FW-L2'],
                'intel_map' => [
                    'backend' => [
                        'kind' => 'matrix_table',
                        'title' => 'Ma trận Cổng Reverse Proxy (Nginx Ingress)',
                        'source' => 'nginx-ingress / upstream-routes',
                        'summary' => 'Hỏi Frontend 3 tiêu chí lọc (Dịch vụ, Trạng thái, TLS) để lọc ra duy nhất 1 dòng hợp lệ và đọc lại Mã Gate + Port.',
                        'columns' => [
                            ['key' => 'service', 'label' => 'Dịch vụ'],
                            ['key' => 'status', 'label' => 'Trạng thái'],
                            ['key' => 'tls', 'label' => 'TLS'],
                            ['key' => 'gate_code', 'label' => 'X-Tunnel-Gate'],
                            ['key' => 'port', 'label' => 'Port'],
                        ],
                        'rows' => [
                            ['id' => 'r1', 'service' => 'api-core', 'status' => 'ACTIVE', 'tls' => 'TLSv1.3', 'gate_code' => 'PROXY-1102', 'port' => '8080'],
                            ['id' => 'r2', 'service' => 'auth-edge', 'status' => 'STANDBY', 'tls' => 'TLSv1.3', 'gate_code' => 'PROXY-3318', 'port' => '8444'],
                            ['id' => 'r3', 'service' => 'api-core', 'status' => 'STANDBY', 'tls' => 'TLSv1.2', 'gate_code' => 'PROXY-4091', 'port' => '8000'],
                            ['id' => 'r4', 'service' => 'api-core', 'status' => 'STANDBY', 'tls' => 'TLSv1.3', 'gate_code' => 'PROXY-5409', 'port' => '8443'],
                            ['id' => 'r5', 'service' => 'media-cdn', 'status' => 'STANDBY', 'tls' => 'TLSv1.3', 'gate_code' => 'PROXY-7720', 'port' => '9000'],
                            ['id' => 'r6', 'service' => 'api-core', 'status' => 'DRAINING', 'tls' => 'TLSv1.3', 'gate_code' => 'PROXY-9904', 'port' => '8445'],
                        ],
                    ],
                ],
            ],
            [
                'code' => 'FW-L4',
                'scenario_code' => 'OP-FIREWALL',
                'branch_code' => 'boss',
                'order_index' => 4,
                'title' => 'Lớp 4 (Boss): Khóa Kép Gatekeeper Phantom',
                'topic' => 'Dual-Key Boss Override',
                'prompt' => "Lõi Gatekeeper Phantom kích hoạt cơ chế Khóa Kép 2 nhánh! Mỗi nhánh chỉ thấy bản mã của nhánh mình và giữ quy tắc giải mã cho mảnh của đồng đội.\nCả Frontend và Backend phải cùng giải và khóa đúng mảnh của mình để hạ Boss về 0 HP!",
                'question_type' => 'dual_key_boss',
                'options' => null,
                'workspace_config' => [
                    'mode' => 'dual_key_boss',
                    'branch_tasks' => [
                        'frontend' => [
                            'label' => 'Mảnh khóa Nhánh Frontend',
                            'ciphertext' => $this->caesarShift('CYBER404', 4),
                            'expected_format' => 'Chuỗi chữ + số (VD: ALPHA123)',
                        ],
                        'backend' => [
                            'label' => 'Mảnh khóa Nhánh Backend',
                            'ciphertext' => base64_encode('LOCK84'),
                            'expected_format' => 'Chuỗi chữ + số (VD: KEY99)',
                        ],
                    ],
                ],
                'correct_answer' => json_encode([
                    'frontend' => 'CYBER404',
                    'backend' => 'LOCK84',
                ], JSON_THROW_ON_ERROR),
                'hint' => 'Mảnh Frontend dùng dịch Caesar (-4); mảnh Backend dùng giải mã Base64.',
                'prerequisite_codes' => ['FW-L3'],
                'intel_map' => [
                    'frontend' => [
                        'kind' => 'boss_rule',
                        'target_branch' => 'backend',
                        'title' => 'Quy tắc giải Mảnh khóa Backend',
                        'source' => 'Boss Core · Khóa hỗ trợ Backend',
                        'summary' => 'Gửi quy tắc này cho Backend giải mảnh của họ (bạn giữ quy tắc, họ giữ bản mã).',
                        'algorithm_name' => 'Base64 Decode',
                        'steps' => [
                            'Lấy nguyên chuỗi Base64 trên bảng khóa Backend.',
                            'Chạy bộ giải mã Base64 sang ASCII nguyên bản.',
                        ],
                        'example' => [
                            'input' => base64_encode('CORE99'),
                            'output' => 'CORE99',
                        ],
                    ],
                    'backend' => [
                        'kind' => 'boss_rule',
                        'target_branch' => 'frontend',
                        'title' => 'Quy tắc giải Mảnh khóa Frontend',
                        'source' => 'Boss Core · Khóa hỗ trợ Frontend',
                        'summary' => 'Gửi quy tắc này cho Frontend giải mảnh của họ (bạn giữ quy tắc, họ giữ bản mã).',
                        'algorithm_name' => 'Caesar Shift (-4)',
                        'steps' => [
                            'Dịch lùi 4 bước (-4) cho toàn bộ chữ cái A–Z.',
                            'Giữ nguyên các chữ số đứng sau.',
                        ],
                        'example' => [
                            'input' => $this->caesarShift('FIRE101', 4),
                            'output' => 'FIRE101',
                        ],
                    ],
                ],
            ],

            // =========================================================================
            // KỊCH BẢN 2: OP-TOKENSTORM — Vòng lặp Sanctum & HMAC
            // =========================================================================
            [
                'code' => 'TS-L1',
                'scenario_code' => 'OP-TOKENSTORM',
                'branch_code' => 'frontend',
                'order_index' => 1,
                'title' => 'Lớp 1: Ngắt bão Refresh Token 401',
                'topic' => 'Auth Interceptor Loop',
                'prompt' => "Trang Dashboard đang gọi `/api/me` liên tục hàng trăm lần/giây khiến hàng đợi API quá tải.\nHãy yêu cầu đồng đội Backend kiểm tra luồng `sanctum.log` thực tế để khoanh vùng đúng nguyên nhân gốc.",
                'question_type' => 'mcq',
                'options' => [
                    ['key' => 'A', 'label' => 'Server trả 403 Forbidden vì user thiếu quyền admin trên middleware role:host.'],
                    ['key' => 'B', 'label' => 'Sanctum trả 401 TOKEN_EXPIRED_OR_REVOKED nhưng client retry vô hạn trên /api/me thay vì dọn token.'],
                    ['key' => 'C', 'label' => 'Server trả 419 CSRF Token Mismatch do hết hạn cookie laravel_session.'],
                    ['key' => 'D', 'label' => 'Server trả 429 Too Many Requests vì SANCTUM_TOKEN_TTL đặt bằng 0 phút.'],
                ],
                'workspace_config' => [
                    'mode' => 'log_diagnosis',
                    'symptom_card' => [
                        'endpoint' => 'GET /api/me',
                        'status' => '400+ req/s burst',
                        'browser_error' => 'Unhandled interceptor loop: authentication request keeps firing after rejection.',
                    ],
                ],
                'correct_answer' => 'B',
                'hint' => 'Hỏi Backend lọc các dòng ERR và WARN trong sanctum.log để xem HTTP status và reason.',
                'prerequisite_codes' => [],
                'intel_map' => [
                    'backend' => [
                        'kind' => 'log_inspector',
                        'title' => 'Trạm phân tích Sanctum Auth Log',
                        'source' => 'storage/logs/sanctum.log',
                        'summary' => 'Lọc bỏ các dòng INFO bình thường, tìm mã trạng thái HTTP và thông số TTL thực tế.',
                        'lines' => [
                            ['id' => 'ts-1', 'level' => 'INFO', 'text' => '[guard] sanctum personal access token driver initialized'],
                            ['id' => 'ts-2', 'level' => 'CONFIG', 'text' => 'SANCTUM_TOKEN_TTL=10080 (7 days active)'],
                            ['id' => 'ts-3', 'level' => 'INFO', 'text' => '[route] GET /api/leaderboard status=200 latency=12ms'],
                            ['id' => 'ts-4', 'level' => 'ERR', 'text' => '[sanctum] endpoint=/api/me status=401 reason=TOKEN_EXPIRED_OR_REVOKED'],
                            ['id' => 'ts-5', 'level' => 'WARN', 'text' => '[burst] client_retry_rate=412 req/s from same browser session without clearing token'],
                            ['id' => 'ts-6', 'level' => 'INFO', 'text' => '[session] csrf cookie driver=file (stateless bearer route)'],
                            ['id' => 'ts-7', 'level' => 'INFO', 'text' => '[limiter] api quota remaining=58/60'],
                            ['id' => 'ts-8', 'level' => 'CONFIG', 'text' => 'auth.defaults.guard=web (api route uses auth:sanctum)'],
                        ],
                    ],
                ],
            ],
            [
                'code' => 'TS-L2',
                'scenario_code' => 'OP-TOKENSTORM',
                'branch_code' => 'backend',
                'order_index' => 2,
                'title' => 'Lớp 2: Giải mã Khóa Lưu trữ Phiên',
                'topic' => 'Token Storage Key',
                'prompt' => "Lớp 1 đã mở! Khóa lưu trữ phiên (`SESSION_STORAGE_KEY`) trên trình duyệt đã bị mã hóa.\nHãy gửi bản mã dưới đây cho đồng đội Frontend lấy quy tắc giải mã và khôi phục chính xác tên key.",
                'question_type' => 'cipher_decode',
                'options' => null,
                'workspace_config' => [
                    'mode' => 'cipher_decode',
                    'cipher_label' => 'Bản mã SESSION_STORAGE_KEY (Backend nắm giữ)',
                    'ciphertext' => base64_encode('hm_rt_992'),
                    'expected_format' => 'Tên key chữ thường có dấu gạch dưới',
                ],
                'correct_answer' => 'hm_rt_992',
                'hint' => 'Dùng bộ giải mã Base64 trên Cipher Workbench để chuyển bản mã về chuỗi ASCII.',
                'prerequisite_codes' => ['TS-L1'],
                'intel_map' => [
                    'frontend' => [
                        'kind' => 'cipher_rule',
                        'title' => 'Quy tắc giải mã Token Storage Key',
                        'source' => 'client/src/auth/session.ts · Policy',
                        'summary' => 'Backend đang giữ bản mã của tên khóa lưu phiên. Hãy báo quy tắc Base64 cho đồng đội.',
                        'algorithm_name' => 'Base64 Decode',
                        'steps' => [
                            'Nhận nguyên chuỗi ký tự (có thể kết thúc bằng dấu =) từ đồng đội Backend.',
                            'Chạy Base64 Decode để khôi phục tên key chữ thường dạng hm_..._...',
                        ],
                        'example' => [
                            'input' => base64_encode('key_demo_01'),
                            'output' => 'key_demo_01',
                        ],
                    ],
                ],
            ],
            [
                'code' => 'TS-L3',
                'scenario_code' => 'OP-TOKENSTORM',
                'branch_code' => 'frontend',
                'order_index' => 3,
                'title' => 'Lớp 3: Xác thực Chữ ký HMAC Gateway',
                'topic' => 'HMAC Signature',
                'prompt' => "Lớp 2 đã mở! Gateway vừa xoay vòng nhiều khóa HMAC qua các cụm máy chủ.\nHãy gửi 3 tiêu chí lọc dưới đây cho đồng đội Backend để tìm chính xác khóa đang hoạt động.",
                'question_type' => 'multi_field',
                'options' => null,
                'workspace_config' => [
                    'mode' => 'multi_field',
                    'criteria' => [
                        ['key' => 'algorithm', 'label' => 'Thuật toán', 'value' => 'HMAC-SHA256'],
                        ['key' => 'status', 'label' => 'Trạng thái khóa', 'value' => 'VERIFIED'],
                        ['key' => 'version', 'label' => 'Phiên bản', 'value' => 'V2'],
                    ],
                    'fields' => [
                        ['key' => 'key_id', 'label' => 'Active Key ID', 'placeholder' => 'VD: SIG-XXXX-V2'],
                        ['key' => 'region', 'label' => 'Cụm Region', 'placeholder' => 'VD: eu-west'],
                    ],
                    'join_with' => ':',
                ],
                'correct_answer' => 'SIG-8821-V2:eu-west',
                'hint' => 'Lọc bảng theo algorithm=HMAC-SHA256, status=VERIFIED và version=V2.',
                'prerequisite_codes' => ['TS-L2'],
                'intel_map' => [
                    'backend' => [
                        'kind' => 'matrix_table',
                        'title' => 'Bảng Xoay vòng Khóa HMAC Gateway',
                        'source' => 'hmac-rotator / keyring',
                        'summary' => 'Lọc theo 3 tiêu chí Frontend cung cấp để tìm ra đúng 1 dòng khóa HMAC hợp lệ.',
                        'columns' => [
                            ['key' => 'algorithm', 'label' => 'Thuật toán'],
                            ['key' => 'status', 'label' => 'Trạng thái'],
                            ['key' => 'version', 'label' => 'Version'],
                            ['key' => 'key_id', 'label' => 'Key ID'],
                            ['key' => 'region', 'label' => 'Region'],
                        ],
                        'rows' => [
                            ['id' => 'ts-r1', 'algorithm' => 'HMAC-SHA256', 'status' => 'REVOKED', 'version' => 'V2', 'key_id' => 'SIG-1024-V2', 'region' => 'us-east'],
                            ['id' => 'ts-r2', 'algorithm' => 'HMAC-SHA512', 'status' => 'VERIFIED', 'version' => 'V2', 'key_id' => 'SIG-4402-V2', 'region' => 'ap-south'],
                            ['id' => 'ts-r3', 'algorithm' => 'HMAC-SHA256', 'status' => 'VERIFIED', 'version' => 'V1', 'key_id' => 'SIG-7710-V1', 'region' => 'eu-west'],
                            ['id' => 'ts-r4', 'algorithm' => 'HMAC-SHA256', 'status' => 'VERIFIED', 'version' => 'V2', 'key_id' => 'SIG-8821-V2', 'region' => 'eu-west'],
                            ['id' => 'ts-r5', 'algorithm' => 'HMAC-SHA256', 'status' => 'PENDING', 'version' => 'V2', 'key_id' => 'SIG-9100-V2', 'region' => 'us-west'],
                            ['id' => 'ts-r6', 'algorithm' => 'ED25519', 'status' => 'VERIFIED', 'version' => 'V2', 'key_id' => 'SIG-3309-V2', 'region' => 'eu-central'],
                        ],
                    ],
                ],
            ],
            [
                'code' => 'TS-L4',
                'scenario_code' => 'OP-TOKENSTORM',
                'branch_code' => 'boss',
                'order_index' => 4,
                'title' => 'Lớp 4 (Boss): Khóa Kép Ngắt Bão Token',
                'topic' => 'Dual-Key Boss Override',
                'prompt' => 'Gatekeeper Phantom đã mở Khóa Kép! Hãy trao đổi quy tắc giải mã với đồng đội để giải và khóa mảnh của chính nhánh mình.',
                'question_type' => 'dual_key_boss',
                'options' => null,
                'workspace_config' => [
                    'mode' => 'dual_key_boss',
                    'branch_tasks' => [
                        'frontend' => [
                            'label' => 'Mảnh khóa Nhánh Frontend',
                            'ciphertext' => strrev('NOVA77'),
                            'expected_format' => 'Chuỗi chữ hoa + 2 chữ số',
                        ],
                        'backend' => [
                            'label' => 'Mảnh khóa Nhánh Backend',
                            'ciphertext' => $this->caesarShift('HASH31', 6),
                            'expected_format' => 'Chuỗi chữ hoa + 2 chữ số',
                        ],
                    ],
                ],
                'correct_answer' => json_encode([
                    'frontend' => 'NOVA77',
                    'backend' => 'HASH31',
                ], JSON_THROW_ON_ERROR),
                'hint' => 'Mảnh Frontend đảo ngược chuỗi (Reverse); mảnh Backend dịch Caesar (-6).',
                'prerequisite_codes' => ['TS-L3'],
                'intel_map' => [
                    'frontend' => [
                        'kind' => 'boss_rule',
                        'target_branch' => 'backend',
                        'title' => 'Quy tắc giải Mảnh khóa Backend',
                        'source' => 'Boss Core · Khóa hỗ trợ Backend',
                        'summary' => 'Trao đổi quy tắc này cho đồng đội Backend để họ giải mảnh của mình.',
                        'algorithm_name' => 'Caesar Shift (-6)',
                        'steps' => [
                            'Dịch lùi 6 bước (-6) đối với các chữ cái A–Z.',
                            'Giữ nguyên các chữ số ở cuối.',
                        ],
                        'example' => [
                            'input' => $this->caesarShift('TOKEN99', 6),
                            'output' => 'TOKEN99',
                        ],
                    ],
                    'backend' => [
                        'kind' => 'boss_rule',
                        'target_branch' => 'frontend',
                        'title' => 'Quy tắc giải Mảnh khóa Frontend',
                        'source' => 'Boss Core · Khóa hỗ trợ Frontend',
                        'summary' => 'Trao đổi quy tắc này cho đồng đội Frontend để họ giải mảnh của mình.',
                        'algorithm_name' => 'Reverse String (Đảo chuỗi)',
                        'steps' => [
                            'Đọc ngược toàn bộ ký tự trong bản mã từ phải sang trái.',
                        ],
                        'example' => [
                            'input' => strrev('STAR42'),
                            'output' => 'STAR42',
                        ],
                    ],
                ],
            ],

            // =========================================================================
            // KỊCH BẢN 3: OP-DEADLOCK — Xung đột InnoDB Transaction
            // =========================================================================
            [
                'code' => 'DL-L1',
                'scenario_code' => 'OP-DEADLOCK',
                'branch_code' => 'frontend',
                'order_index' => 1,
                'title' => 'Lớp 1: Xử lý Lỗi Tranh Chấp Ghi Phòng',
                'topic' => 'Concurrency & Pessimistic Lock',
                'prompt' => "Khi 2 người cùng bấm tham gia phòng một lúc, giao diện nhận lỗi HTTP 500.\nHãy nhờ đồng đội Backend phân tích nhật ký giao dịch MySQL để xác định chính xác mã lỗi và nguyên nhân.",
                'question_type' => 'mcq',
                'options' => [
                    ['key' => 'A', 'label' => 'SQLSTATE[23000] Duplicate entry (1062) do thiếu kiểm tra idempotent trước khi insert.'],
                    ['key' => 'B', 'label' => 'SQLSTATE[HY000] Lock wait timeout exceeded (1205) do transaction treo quá 50 giây.'],
                    ['key' => 'C', 'label' => 'SQLSTATE[40001] Deadlock found (1213) do lockForUpdate() ngược thứ tự giữa rooms và room_members.'],
                    ['key' => 'D', 'label' => 'SQLSTATE[22001] Data too long (1406) cho cột join_code quá 10 ký tự.'],
                ],
                'workspace_config' => [
                    'mode' => 'log_diagnosis',
                    'symptom_card' => [
                        'endpoint' => 'POST /api/rooms/join (Concurrent x2)',
                        'status' => 'HTTP 500 Internal Server Error',
                        'browser_error' => 'Transaction aborted unexpectedly during simultaneous room join.',
                    ],
                ],
                'correct_answer' => 'C',
                'hint' => 'Hỏi Backend lọc mức ERR trong innodb-tx.log để xem mã SQLSTATE và thứ tự lockForUpdate().',
                'prerequisite_codes' => [],
                'intel_map' => [
                    'backend' => [
                        'kind' => 'log_inspector',
                        'title' => 'Trạm phân tích InnoDB Transaction Log',
                        'source' => 'mysql/innodb-tx.log',
                        'summary' => 'Lọc bỏ các giao dịch bình thường để tìm lỗi SQLSTATE và thứ tự khóa bảng gây kẹt.',
                        'lines' => [
                            ['id' => 'dl-1', 'level' => 'INFO', 'text' => '[pool] active_connections=14/150 isolation=REPEATABLE-READ'],
                            ['id' => 'dl-2', 'level' => 'CONFIG', 'text' => 'innodb_lock_wait_timeout=50s'],
                            ['id' => 'dl-3', 'level' => 'INFO', 'text' => '[tx-104] INSERT room_members length(join_code)=7 OK'],
                            ['id' => 'dl-4', 'level' => 'ERR', 'text' => 'SQLSTATE[40001]: Serialization failure: 1213 Deadlock found when trying to get lock'],
                            ['id' => 'dl-5', 'level' => 'WARN', 'text' => '[trace] Tx1 holds room_members FOR UPDATE -> waiting rooms; Tx2 holds rooms FOR UPDATE -> waiting room_members'],
                            ['id' => 'dl-6', 'level' => 'INFO', 'text' => '[tx-105] idempotent member check skipped on rollback'],
                            ['id' => 'dl-7', 'level' => 'CONFIG', 'text' => 'join_code column VARCHAR(10) charset utf8mb4'],
                            ['id' => 'dl-8', 'level' => 'INFO', 'text' => '[monitor] buffer pool hit ratio 99.8%'],
                        ],
                    ],
                ],
            ],
            [
                'code' => 'DL-L2',
                'scenario_code' => 'OP-DEADLOCK',
                'branch_code' => 'backend',
                'order_index' => 2,
                'title' => 'Lớp 2: Giải mã Idempotency Key',
                'topic' => 'Idempotency Key',
                'prompt' => "Lớp 1 đã mở! Hàng đợi rollback cần `X-Idempotency-Key` đã bị đảo trộn định dạng.\nHãy gửi bản mã cho Frontend để lấy quy tắc khôi phục mã giao dịch chuẩn.",
                'question_type' => 'cipher_decode',
                'options' => null,
                'workspace_config' => [
                    'mode' => 'cipher_decode',
                    'cipher_label' => 'Bản mã X-Idempotency-Key (Backend nắm giữ)',
                    'ciphertext' => strrev('TX-7741'),
                    'expected_format' => 'Mã giao dịch dạng XX-0000',
                ],
                'correct_answer' => 'TX-7741',
                'hint' => 'Dùng chế độ Đảo chuỗi (Reverse) để lật ngược thứ tự các ký tự.',
                'prerequisite_codes' => ['DL-L1'],
                'intel_map' => [
                    'frontend' => [
                        'kind' => 'cipher_rule',
                        'title' => 'Quy tắc giải mã Trace Console',
                        'source' => 'Browser Trace · Header Encoding',
                        'summary' => 'Backend đang giữ bản mã của X-Idempotency-Key. Báo quy tắc Đảo chuỗi cho Backend.',
                        'algorithm_name' => 'Reverse String (Đảo ngược chuỗi)',
                        'steps' => [
                            'Lấy toàn bộ chuỗi bản mã do Backend đọc sang.',
                            'Đảo ngược thứ tự ký tự từ cuối lên đầu (giữ nguyên dấu gạch ngang).',
                        ],
                        'example' => [
                            'input' => strrev('ID-9052'),
                            'output' => 'ID-9052',
                        ],
                    ],
                ],
            ],
            [
                'code' => 'DL-L3',
                'scenario_code' => 'OP-DEADLOCK',
                'branch_code' => 'frontend',
                'order_index' => 3,
                'title' => 'Lớp 3: Giải phóng Hàng Đợi Row Lock',
                'topic' => 'InnoDB Lock Monitor',
                'prompt' => "Lớp 2 đã mở! Một tiến trình treo vẫn đang khóa bản ghi trên MySQL.\nHãy gửi 3 tiêu chí lọc sang Backend để lấy đúng Token khóa và Transaction ID cần kill.",
                'question_type' => 'multi_field',
                'options' => null,
                'workspace_config' => [
                    'mode' => 'multi_field',
                    'criteria' => [
                        ['key' => 'table_name', 'label' => 'Bảng bị khóa', 'value' => 'room_members'],
                        ['key' => 'trx_state', 'label' => 'Trạng thái Trx', 'value' => 'LOCK WAIT'],
                        ['key' => 'lock_mode', 'label' => 'Chế độ khóa', 'value' => 'X_REC_NOT_GAP'],
                    ],
                    'fields' => [
                        ['key' => 'lock_token', 'label' => 'Blocking Lock Token', 'placeholder' => 'VD: LOCK-ROW-XXX'],
                        ['key' => 'trx_id', 'label' => 'Transaction ID', 'placeholder' => 'VD: trx_491'],
                    ],
                    'join_with' => ':',
                ],
                'correct_answer' => 'LOCK-ROW-308:trx_491',
                'hint' => 'Lọc theo table_name=room_members, trx_state=LOCK WAIT và lock_mode=X_REC_NOT_GAP.',
                'prerequisite_codes' => ['DL-L2'],
                'intel_map' => [
                    'backend' => [
                        'kind' => 'matrix_table',
                        'title' => 'Bảng Giám sát Khóa InnoDB',
                        'source' => 'SHOW ENGINE INNODB STATUS',
                        'summary' => 'Lọc theo 3 tiêu chí của Frontend để tìm đúng dòng tiến trình đang gây nghẽn.',
                        'columns' => [
                            ['key' => 'table_name', 'label' => 'Bảng'],
                            ['key' => 'trx_state', 'label' => 'Trạng thái'],
                            ['key' => 'lock_mode', 'label' => 'Lock Mode'],
                            ['key' => 'lock_token', 'label' => 'Lock Token'],
                            ['key' => 'trx_id', 'label' => 'Trx ID'],
                        ],
                        'rows' => [
                            ['id' => 'dl-r1', 'table_name' => 'rooms', 'trx_state' => 'LOCK WAIT', 'lock_mode' => 'X_REC_NOT_GAP', 'lock_token' => 'LOCK-ROW-104', 'trx_id' => 'trx_210'],
                            ['id' => 'dl-r2', 'table_name' => 'room_members', 'trx_state' => 'RUNNING', 'lock_mode' => 'X_REC_NOT_GAP', 'lock_token' => 'LOCK-ROW-219', 'trx_id' => 'trx_305'],
                            ['id' => 'dl-r3', 'table_name' => 'room_members', 'trx_state' => 'LOCK WAIT', 'lock_mode' => 'S_GAP', 'lock_token' => 'LOCK-ROW-280', 'trx_id' => 'trx_388'],
                            ['id' => 'dl-r4', 'table_name' => 'room_members', 'trx_state' => 'LOCK WAIT', 'lock_mode' => 'X_REC_NOT_GAP', 'lock_token' => 'LOCK-ROW-308', 'trx_id' => 'trx_491'],
                            ['id' => 'dl-r5', 'table_name' => 'challenges', 'trx_state' => 'LOCK WAIT', 'lock_mode' => 'X_REC_NOT_GAP', 'lock_token' => 'LOCK-ROW-412', 'trx_id' => 'trx_520'],
                            ['id' => 'dl-r6', 'table_name' => 'room_members', 'trx_state' => 'COMMITTING', 'lock_mode' => 'IX', 'lock_token' => 'LOCK-ROW-515', 'trx_id' => 'trx_601'],
                        ],
                    ],
                ],
            ],
            [
                'code' => 'DL-L4',
                'scenario_code' => 'OP-DEADLOCK',
                'branch_code' => 'boss',
                'order_index' => 4,
                'title' => 'Lớp 4 (Boss): Khóa Kép Commit Hạ Phantom',
                'topic' => 'Dual-Key Boss Override',
                'prompt' => 'Lớp 3 đã mở! Cả Frontend và Backend cần phối hợp trao đổi quy tắc giải mã để khóa cả hai mảnh commit cuối cùng.',
                'question_type' => 'dual_key_boss',
                'options' => null,
                'workspace_config' => [
                    'mode' => 'dual_key_boss',
                    'branch_tasks' => [
                        'frontend' => [
                            'label' => 'Mảnh khóa Nhánh Frontend',
                            'ciphertext' => $this->encodeHex('INNO55'),
                            'expected_format' => 'Chuỗi ASCII chữ hoa + số',
                        ],
                        'backend' => [
                            'label' => 'Mảnh khóa Nhánh Backend',
                            'ciphertext' => strrev('COMMIT92'),
                            'expected_format' => 'Chuỗi chữ hoa + số',
                        ],
                    ],
                ],
                'correct_answer' => json_encode([
                    'frontend' => 'INNO55',
                    'backend' => 'COMMIT92',
                ], JSON_THROW_ON_ERROR),
                'hint' => 'Mảnh Frontend giải mã Hex → ASCII; mảnh Backend đảo ngược chuỗi (Reverse).',
                'prerequisite_codes' => ['DL-L3'],
                'intel_map' => [
                    'frontend' => [
                        'kind' => 'boss_rule',
                        'target_branch' => 'backend',
                        'title' => 'Quy tắc giải Mảnh khóa Backend',
                        'source' => 'Boss Core · Khóa hỗ trợ Backend',
                        'summary' => 'Gửi quy tắc này cho Backend giải mảnh commit của họ.',
                        'algorithm_name' => 'Reverse String (Đảo chuỗi)',
                        'steps' => [
                            'Đọc ngược toàn bộ chuỗi bản mã trên màn hình Backend.',
                        ],
                        'example' => [
                            'input' => strrev('LOCK10'),
                            'output' => 'LOCK10',
                        ],
                    ],
                    'backend' => [
                        'kind' => 'boss_rule',
                        'target_branch' => 'frontend',
                        'title' => 'Quy tắc giải Mảnh khóa Frontend',
                        'source' => 'Boss Core · Khóa hỗ trợ Frontend',
                        'summary' => 'Gửi quy tắc này cho Frontend giải mảnh thập lục phân của họ.',
                        'algorithm_name' => 'Hex → ASCII',
                        'steps' => [
                            'Tách chuỗi thành từng cặp 2 ký tự Hex (0-9, A-F).',
                            'Chuyển mỗi cặp Hex sang ký tự ASCII tương ứng.',
                        ],
                        'example' => [
                            'input' => $this->encodeHex('DB01'),
                            'output' => 'DB01',
                        ],
                    ],
                ],
            ],

            // =========================================================================
            // KỊCH BẢN 4: OP-CACHEPOISON — Đầu độc CDN & Redis
            // =========================================================================
            [
                'code' => 'CP-L1',
                'scenario_code' => 'OP-CACHEPOISON',
                'branch_code' => 'frontend',
                'order_index' => 1,
                'title' => 'Lớp 1: Chặn Cache Nhầm Dữ Liệu Riêng',
                'topic' => 'HTTP Cache-Control',
                'prompt' => "Người chơi nhánh Backend bỗng thấy trạng thái phòng trả về dữ liệu cũ của người khác.\nHãy yêu cầu Backend kiểm tra log response header thực tế của `/state` để tìm chỉ thị cache bị sai.",
                'question_type' => 'mcq',
                'options' => [
                    ['key' => 'A', 'label' => 'API trả về Cache-Control: public, max-age=300 và bị CDN X-Cache: HIT lưu nhầm dữ liệu riêng.'],
                    ['key' => 'B', 'label' => 'API trả về Cache-Control: s-maxage=60, must-revalidate thiếu Vary: Authorization.'],
                    ['key' => 'C', 'label' => 'API gắn ETag cố định nên CDN trả về 304 Not Modified liên tục.'],
                    ['key' => 'D', 'label' => 'API trả về Pragma: cache kèm Expires lệch múi giờ +07:00.'],
                ],
                'workspace_config' => [
                    'mode' => 'log_diagnosis',
                    'symptom_card' => [
                        'endpoint' => 'GET /api/rooms/{code}/state',
                        'status' => '200 OK (Stale Cross-Branch Data)',
                        'browser_error' => 'Edge proxy returned cached response intended for another branch.',
                    ],
                ],
                'correct_answer' => 'A',
                'hint' => 'Hỏi Backend lọc nhóm CONFIG và WARN trong edge-proxy.log để xem header Cache-Control và X-Cache.',
                'prerequisite_codes' => [],
                'intel_map' => [
                    'backend' => [
                        'kind' => 'log_inspector',
                        'title' => 'Trạm phân tích CDN Edge Header',
                        'source' => 'cdn/edge-proxy.log',
                        'summary' => 'Tìm dòng phản hồi thực tế của endpoint /state để biết CDN đang lưu cache theo chỉ thị nào.',
                        'lines' => [
                            ['id' => 'cp-1', 'level' => 'INFO', 'text' => '[edge] route=/api/leaderboard Vary=Accept-Encoding'],
                            ['id' => 'cp-2', 'level' => 'CONFIG', 'text' => '[state-resp] Cache-Control: public, max-age=300'],
                            ['id' => 'cp-3', 'level' => 'WARN', 'text' => '[edge] X-Cache: HIT from edge-node-sgp02 (served stale body)'],
                            ['id' => 'cp-4', 'level' => 'INFO', 'text' => '[etag] ETag generation disabled for dynamic JSON endpoints'],
                            ['id' => 'cp-5', 'level' => 'INFO', 'text' => '[clock] NTP offset=+0.002s Asia/Ho_Chi_Minh (+07:00)'],
                            ['id' => 'cp-6', 'level' => 'ERR', 'text' => '[policy] Private room state cached publicly on shared CDN tier'],
                            ['id' => 'cp-7', 'level' => 'INFO', 'text' => '[redis] memory_used=42MB/512MB'],
                        ],
                    ],
                ],
            ],
            [
                'code' => 'CP-L2',
                'scenario_code' => 'OP-CACHEPOISON',
                'branch_code' => 'backend',
                'order_index' => 2,
                'title' => 'Lớp 2: Giải mã Tag CDN Bị Nhiễm',
                'topic' => 'CDN Cache Tag',
                'prompt' => "Lớp 1 đã mở! Tag `X-Edge-Tag` bị nhiễm được mã hóa dạng Hex trên đường truyền.\nHãy gửi chuỗi Hex dưới đây cho Frontend hỏi quy tắc, rồi giải mã sang ASCII.",
                'question_type' => 'cipher_decode',
                'options' => null,
                'workspace_config' => [
                    'mode' => 'cipher_decode',
                    'cipher_label' => 'Bản mã Hex của X-Edge-Tag (Backend nắm giữ)',
                    'ciphertext' => $this->encodeHex('cdn-419x'),
                    'expected_format' => 'Chuỗi tag chữ thường dạng cdn-xxxx',
                ],
                'correct_answer' => 'cdn-419x',
                'hint' => 'Chọn chế độ Hex → ASCII trên Cipher Workbench để chuyển từng cặp byte về ký tự.',
                'prerequisite_codes' => ['CP-L1'],
                'intel_map' => [
                    'frontend' => [
                        'kind' => 'cipher_rule',
                        'title' => 'Quy tắc giải mã Header X-Edge-Tag',
                        'source' => 'Network Inspector · Hex Codec',
                        'summary' => 'Backend đang giữ chuỗi Hex của tag CDN. Hãy báo quy tắc Hex → ASCII cho đồng đội.',
                        'algorithm_name' => 'Hex → ASCII',
                        'steps' => [
                            'Nhận chuỗi ký tự hệ 16 (Hex) không dấu cách từ Backend.',
                            'Chuyển mỗi cặp 2 ký tự Hex sang ký tự ASCII chữ thường.',
                        ],
                        'example' => [
                            'input' => $this->encodeHex('tag-01'),
                            'output' => 'tag-01',
                        ],
                    ],
                ],
            ],
            [
                'code' => 'CP-L3',
                'scenario_code' => 'OP-CACHEPOISON',
                'branch_code' => 'frontend',
                'order_index' => 3,
                'title' => 'Lớp 3: Kích Hoạt Lệnh Purge Redis',
                'topic' => 'Cache Invalidation',
                'prompt' => "Lớp 2 đã mở! Cụm Redis có nhiều nút đang giữ khóa flush khác nhau.\nHãy gửi 3 tiêu chí lọc dưới đây cho đồng đội Backend tìm đúng nút Redis bị nhiễm.",
                'question_type' => 'multi_field',
                'options' => null,
                'workspace_config' => [
                    'mode' => 'multi_field',
                    'criteria' => [
                        ['key' => 'cluster', 'label' => 'Cụm Redis', 'value' => 'edge-sgp'],
                        ['key' => 'role', 'label' => 'Vai trò nút', 'value' => 'PRIMARY'],
                        ['key' => 'dirty', 'label' => 'Cờ nhiễm cache', 'value' => 'TRUE'],
                    ],
                    'fields' => [
                        ['key' => 'flush_token', 'label' => 'Flush Token', 'placeholder' => 'VD: PURGE-EDGE-XXX'],
                        ['key' => 'shard', 'label' => 'Shard ID', 'placeholder' => 'VD: db-04'],
                    ],
                    'join_with' => ':',
                ],
                'correct_answer' => 'PURGE-EDGE-640:db-04',
                'hint' => 'Lọc theo cluster=edge-sgp, role=PRIMARY và dirty=TRUE.',
                'prerequisite_codes' => ['CP-L2'],
                'intel_map' => [
                    'backend' => [
                        'kind' => 'matrix_table',
                        'title' => 'Ma trận Cụm Redis & Flush Token',
                        'source' => 'redis-cli / CLUSTER NODES',
                        'summary' => 'Lọc theo 3 tiêu chí Frontend yêu cầu để xác định duy nhất 1 nút đang nhiễm cache.',
                        'columns' => [
                            ['key' => 'cluster', 'label' => 'Cluster'],
                            ['key' => 'role', 'label' => 'Role'],
                            ['key' => 'dirty', 'label' => 'Dirty'],
                            ['key' => 'flush_token', 'label' => 'Flush Token'],
                            ['key' => 'shard', 'label' => 'Shard'],
                        ],
                        'rows' => [
                            ['id' => 'cp-r1', 'cluster' => 'edge-sgp', 'role' => 'REPLICA', 'dirty' => 'TRUE', 'flush_token' => 'PURGE-EDGE-112', 'shard' => 'db-01'],
                            ['id' => 'cp-r2', 'cluster' => 'edge-hkg', 'role' => 'PRIMARY', 'dirty' => 'TRUE', 'flush_token' => 'PURGE-EDGE-245', 'shard' => 'db-02'],
                            ['id' => 'cp-r3', 'cluster' => 'edge-sgp', 'role' => 'PRIMARY', 'dirty' => 'FALSE', 'flush_token' => 'PURGE-EDGE-390', 'shard' => 'db-03'],
                            ['id' => 'cp-r4', 'cluster' => 'edge-sgp', 'role' => 'PRIMARY', 'dirty' => 'TRUE', 'flush_token' => 'PURGE-EDGE-640', 'shard' => 'db-04'],
                            ['id' => 'cp-r5', 'cluster' => 'edge-tyo', 'role' => 'PRIMARY', 'dirty' => 'TRUE', 'flush_token' => 'PURGE-EDGE-718', 'shard' => 'db-05'],
                            ['id' => 'cp-r6', 'cluster' => 'edge-sgp', 'role' => 'REPLICA', 'dirty' => 'FALSE', 'flush_token' => 'PURGE-EDGE-802', 'shard' => 'db-06'],
                        ],
                    ],
                ],
            ],
            [
                'code' => 'CP-L4',
                'scenario_code' => 'OP-CACHEPOISON',
                'branch_code' => 'boss',
                'order_index' => 4,
                'title' => 'Lớp 4 (Boss): Khóa Kép Thanh Tẩy Lõi Cache',
                'topic' => 'Dual-Key Boss Override',
                'prompt' => 'Lớp 3 đã vỡ! Hai nhánh cần trao đổi quy tắc giải mã hai chiều để giải và khóa cả hai mảnh thanh tẩy cache.',
                'question_type' => 'dual_key_boss',
                'options' => null,
                'workspace_config' => [
                    'mode' => 'dual_key_boss',
                    'branch_tasks' => [
                        'frontend' => [
                            'label' => 'Mảnh khóa Nhánh Frontend',
                            'ciphertext' => base64_encode('FLUX29'),
                            'expected_format' => 'Chuỗi chữ hoa + số',
                        ],
                        'backend' => [
                            'label' => 'Mảnh khóa Nhánh Backend',
                            'ciphertext' => $this->encodeHex('REDIS73'),
                            'expected_format' => 'Chuỗi chữ hoa + số',
                        ],
                    ],
                ],
                'correct_answer' => json_encode([
                    'frontend' => 'FLUX29',
                    'backend' => 'REDIS73',
                ], JSON_THROW_ON_ERROR),
                'hint' => 'Mảnh Frontend dùng Base64; mảnh Backend dùng Hex → ASCII.',
                'prerequisite_codes' => ['CP-L3'],
                'intel_map' => [
                    'frontend' => [
                        'kind' => 'boss_rule',
                        'target_branch' => 'backend',
                        'title' => 'Quy tắc giải Mảnh khóa Backend',
                        'source' => 'Boss Core · Khóa hỗ trợ Backend',
                        'summary' => 'Gửi quy tắc Hex → ASCII này cho đồng đội Backend.',
                        'algorithm_name' => 'Hex → ASCII',
                        'steps' => [
                            'Đọc từng cặp 2 ký tự Hex từ bản mã của Backend.',
                            'Chuyển về ký tự ASCII in hoa + số.',
                        ],
                        'example' => [
                            'input' => $this->encodeHex('MEM88'),
                            'output' => 'MEM88',
                        ],
                    ],
                    'backend' => [
                        'kind' => 'boss_rule',
                        'target_branch' => 'frontend',
                        'title' => 'Quy tắc giải Mảnh khóa Frontend',
                        'source' => 'Boss Core · Khóa hỗ trợ Frontend',
                        'summary' => 'Gửi quy tắc Base64 này cho đồng đội Frontend.',
                        'algorithm_name' => 'Base64 Decode',
                        'steps' => [
                            'Giải mã chuỗi Base64 trên màn hình Frontend về ASCII.',
                        ],
                        'example' => [
                            'input' => base64_encode('CDN12'),
                            'output' => 'CDN12',
                        ],
                    ],
                ],
            ],

            // =========================================================================
            // KỊCH BẢN 5: OP-GATEWAY — Bão Rate Limit & Webhook
            // =========================================================================
            [
                'code' => 'GW-L1',
                'scenario_code' => 'OP-GATEWAY',
                'branch_code' => 'frontend',
                'order_index' => 1,
                'title' => 'Lớp 1: Giải Cứu Cổng API Bị Chặn 429',
                'topic' => 'Rate Limiting & Retry-After',
                'prompt' => "Người chơi bị chặn HTTP 429 Too Many Requests ngay khi vừa vào phòng đấu.\nHãy yêu cầu Backend kiểm tra nhật ký cấu hình `RateLimiter` xem giới hạn đang tính sai theo khóa nào và mức bao nhiêu.",
                'question_type' => 'mcq',
                'options' => [
                    ['key' => 'A', 'label' => 'RateLimiter giới hạn 5 req/min theo session_id trên toàn bộ route /api/rooms.'],
                    ['key' => 'B', 'label' => 'Nginx limit_req_zone đặt burst=2 nodelay theo User-Agent của trình duyệt.'],
                    ['key' => 'C', 'label' => 'ThrottleRequests chặn 20 req/min theo user_id nhưng tính trùng cả request OPTIONS.'],
                    ['key' => 'D', 'label' => "RateLimiter::for('api') đang giới hạn 10 req/min gộp chung theo IP proxy (\$request->ip())."],
                ],
                'workspace_config' => [
                    'mode' => 'log_diagnosis',
                    'symptom_card' => [
                        'endpoint' => 'GET /api/rooms/{code}/state',
                        'status' => 'HTTP 429 Too Many Requests',
                        'browser_error' => 'Multiple players in the same LAN/office are throttled simultaneously.',
                    ],
                ],
                'correct_answer' => 'D',
                'hint' => 'Hỏi Backend lọc nhóm CONFIG và WARN trong rate-limiter.log để xem hàm by(...) và số Limit::perMinute.',
                'prerequisite_codes' => [],
                'intel_map' => [
                    'backend' => [
                        'kind' => 'log_inspector',
                        'title' => 'Trạm phân tích Gateway Rate Limiter',
                        'source' => 'app/Providers/AppServiceProvider.php + gateway.log',
                        'summary' => 'Khoanh vùng dòng CONFIG chứa định nghĩa RateLimiter đang gây 429 cho các đội chơi chung mạng.',
                        'lines' => [
                            ['id' => 'gw-1', 'level' => 'INFO', 'text' => '[nginx] limit_req_zone off for /api/*'],
                            ['id' => 'gw-2', 'level' => 'CONFIG', 'text' => "RateLimiter::for('api') => Limit::perMinute(10)->by(\$request->ip())"],
                            ['id' => 'gw-3', 'level' => 'WARN', 'text' => '[throttle] 28 users sharing NAT IP 103.45.x.x hit 10 req/min cap'],
                            ['id' => 'gw-4', 'level' => 'INFO', 'text' => '[cors] OPTIONS preflight bypassed before throttle middleware'],
                            ['id' => 'gw-5', 'level' => 'ERR', 'text' => '[gateway] HTTP 429 Retry-After: 47 returned to polling clients'],
                            ['id' => 'gw-6', 'level' => 'INFO', 'text' => '[session] driver=database lifetime=120'],
                            ['id' => 'gw-7', 'level' => 'INFO', 'text' => '[health] /up status=200'],
                        ],
                    ],
                ],
            ],
            [
                'code' => 'GW-L2',
                'scenario_code' => 'OP-GATEWAY',
                'branch_code' => 'backend',
                'order_index' => 2,
                'title' => 'Lớp 2: Giải mã Whitelist Gateway',
                'topic' => 'Gateway Whitelist',
                'prompt' => "Lớp 1 đã mở! Mã `X-Client-Gate` dùng để mở whitelist Gateway đang được mã hóa.\nHãy gửi bản mã cho Frontend hỏi quy tắc dịch chuyển để khôi phục mã gốc.",
                'question_type' => 'cipher_decode',
                'options' => null,
                'workspace_config' => [
                    'mode' => 'cipher_decode',
                    'cipher_label' => 'Bản mã X-Client-Gate (Backend nắm giữ)',
                    'ciphertext' => $this->caesarShift('GATE-5120', 5),
                    'expected_format' => 'Mã dạng XXXX-0000',
                ],
                'correct_answer' => 'GATE-5120',
                'hint' => 'Dùng Caesar Shift (-5) trên Cipher Workbench (lùi mỗi chữ cái 5 bước).',
                'prerequisite_codes' => ['GW-L1'],
                'intel_map' => [
                    'frontend' => [
                        'kind' => 'cipher_rule',
                        'title' => 'Quy tắc giải mã Client Gate',
                        'source' => 'client/src/config/gateway.js · Policy',
                        'summary' => 'Backend đang giữ bản mã của X-Client-Gate. Hãy báo quy tắc dịch Caesar (-5) cho Backend.',
                        'algorithm_name' => 'Caesar Shift (-5)',
                        'steps' => [
                            'Dịch lùi 5 bước (-5) cho các chữ cái A–Z ở phần tiền tố.',
                            'Giữ nguyên dấu gạch ngang và 4 chữ số phía sau.',
                        ],
                        'example' => [
                            'input' => $this->caesarShift('PORT-1024', 5),
                            'output' => 'PORT-1024',
                        ],
                    ],
                ],
            ],
            [
                'code' => 'GW-L3',
                'scenario_code' => 'OP-GATEWAY',
                'branch_code' => 'frontend',
                'order_index' => 3,
                'title' => 'Lớp 3: Xác Minh Webhook Callback',
                'topic' => 'Webhook Secret',
                'prompt' => "Lớp 2 đã mở! Kênh Webhook đồng bộ trạng thái đang có nhiều endpoint đăng ký.\nHãy gửi 3 tiêu chí lọc dưới đây sang Backend để lấy đúng Challenge Secret và phiên bản API.",
                'question_type' => 'multi_field',
                'options' => null,
                'workspace_config' => [
                    'mode' => 'multi_field',
                    'criteria' => [
                        ['key' => 'event', 'label' => 'Sự kiện Webhook', 'value' => 'room.sync'],
                        ['key' => 'verified', 'label' => 'Trạng thái chữ ký', 'value' => 'ACTIVE'],
                        ['key' => 'retry_policy', 'label' => 'Chính sách Retry', 'value' => 'EXPONENTIAL'],
                    ],
                    'fields' => [
                        ['key' => 'challenge_code', 'label' => 'Signature Challenge', 'placeholder' => 'VD: HOOK-XXXX'],
                        ['key' => 'api_ver', 'label' => 'API Version', 'placeholder' => 'VD: v2.4'],
                    ],
                    'join_with' => ':',
                ],
                'correct_answer' => 'HOOK-903B:v2.4',
                'hint' => 'Lọc theo event=room.sync, verified=ACTIVE và retry_policy=EXPONENTIAL.',
                'prerequisite_codes' => ['GW-L2'],
                'intel_map' => [
                    'backend' => [
                        'kind' => 'matrix_table',
                        'title' => 'Ma trận Webhook Dispatcher Endpoints',
                        'source' => 'webhook-dispatcher / subscribers',
                        'summary' => 'Lọc theo 3 tiêu chí của Frontend để xác định đúng 1 subscriber hợp lệ.',
                        'columns' => [
                            ['key' => 'event', 'label' => 'Event'],
                            ['key' => 'verified', 'label' => 'Trạng thái'],
                            ['key' => 'retry_policy', 'label' => 'Retry'],
                            ['key' => 'challenge_code', 'label' => 'Challenge'],
                            ['key' => 'api_ver', 'label' => 'Version'],
                        ],
                        'rows' => [
                            ['id' => 'gw-r1', 'event' => 'room.sync', 'verified' => 'PAUSED', 'retry_policy' => 'EXPONENTIAL', 'challenge_code' => 'HOOK-112A', 'api_ver' => 'v2.1'],
                            ['id' => 'gw-r2', 'event' => 'room.join', 'verified' => 'ACTIVE', 'retry_policy' => 'EXPONENTIAL', 'challenge_code' => 'HOOK-404C', 'api_ver' => 'v2.4'],
                            ['id' => 'gw-r3', 'event' => 'room.sync', 'verified' => 'ACTIVE', 'retry_policy' => 'LINEAR', 'challenge_code' => 'HOOK-718F', 'api_ver' => 'v2.2'],
                            ['id' => 'gw-r4', 'event' => 'room.sync', 'verified' => 'ACTIVE', 'retry_policy' => 'EXPONENTIAL', 'challenge_code' => 'HOOK-903B', 'api_ver' => 'v2.4'],
                            ['id' => 'gw-r5', 'event' => 'boss.hit', 'verified' => 'ACTIVE', 'retry_policy' => 'EXPONENTIAL', 'challenge_code' => 'HOOK-550D', 'api_ver' => 'v3.0'],
                            ['id' => 'gw-r6', 'event' => 'room.sync', 'verified' => 'REVOKED', 'retry_policy' => 'NONE', 'challenge_code' => 'HOOK-009E', 'api_ver' => 'v1.9'],
                        ],
                    ],
                ],
            ],
            [
                'code' => 'GW-L4',
                'scenario_code' => 'OP-GATEWAY',
                'branch_code' => 'boss',
                'order_index' => 4,
                'title' => 'Lớp 4 (Boss): Khóa Kép Đóng Cổng Gatekeeper',
                'topic' => 'Dual-Key Boss Override',
                'prompt' => 'Lớp 3 đã vỡ! Hai thành viên hãy trao đổi quy tắc giải mã hai chiều để giải và khóa mảnh cổng của riêng mình.',
                'question_type' => 'dual_key_boss',
                'options' => null,
                'workspace_config' => [
                    'mode' => 'dual_key_boss',
                    'branch_tasks' => [
                        'frontend' => [
                            'label' => 'Mảnh khóa Nhánh Frontend',
                            'ciphertext' => $this->caesarShift('NGINX66', -3),
                            'expected_format' => 'Chuỗi chữ hoa + 2 số',
                        ],
                        'backend' => [
                            'label' => 'Mảnh khóa Nhánh Backend',
                            'ciphertext' => base64_encode('ROUTE18'),
                            'expected_format' => 'Chuỗi chữ hoa + 2 số',
                        ],
                    ],
                ],
                'correct_answer' => json_encode([
                    'frontend' => 'NGINX66',
                    'backend' => 'ROUTE18',
                ], JSON_THROW_ON_ERROR),
                'hint' => 'Mảnh Frontend dịch Caesar (+3); mảnh Backend giải mã Base64.',
                'prerequisite_codes' => ['GW-L3'],
                'intel_map' => [
                    'frontend' => [
                        'kind' => 'boss_rule',
                        'target_branch' => 'backend',
                        'title' => 'Quy tắc giải Mảnh khóa Backend',
                        'source' => 'Boss Core · Khóa hỗ trợ Backend',
                        'summary' => 'Gửi quy tắc Base64 này cho Backend giải mảnh cổng của họ.',
                        'algorithm_name' => 'Base64 Decode',
                        'steps' => [
                            'Đưa bản mã của Backend vào bộ giải mã Base64.',
                        ],
                        'example' => [
                            'input' => base64_encode('GATE22'),
                            'output' => 'GATE22',
                        ],
                    ],
                    'backend' => [
                        'kind' => 'boss_rule',
                        'target_branch' => 'frontend',
                        'title' => 'Quy tắc giải Mảnh khóa Frontend',
                        'source' => 'Boss Core · Khóa hỗ trợ Frontend',
                        'summary' => 'Gửi quy tắc Caesar (+3) này cho Frontend giải mảnh của họ.',
                        'algorithm_name' => 'Caesar Shift (+3)',
                        'steps' => [
                            'Dịch tiến 3 bước (+3) cho từng chữ cái A–Z trong bản mã.',
                            'Giữ nguyên các chữ số ở cuối.',
                        ],
                        'example' => [
                            'input' => $this->caesarShift('PROXY10', -3),
                            'output' => 'PROXY10',
                        ],
                    ],
                ],
            ],

            // =========================================================================
            // KỊCH BẢN 6: OP-SHADOWDNS — Chặn CSP & Bản ghi DNS
            // =========================================================================
            [
                'code' => 'SD-L1',
                'scenario_code' => 'OP-SHADOWDNS',
                'branch_code' => 'frontend',
                'order_index' => 1,
                'title' => 'Lớp 1: Gỡ Chặn Content-Security-Policy',
                'topic' => 'CSP & Connect-Src',
                'prompt' => "Trình duyệt báo lỗi `Refused to connect` khi React gọi sang API Backend dù cấu hình CORS đã hợp lệ.\nHãy nhờ đồng đội Backend rà soát header bảo mật trong log server để tìm chính xác chỉ thị CSP đang chặn.",
                'question_type' => 'mcq',
                'options' => [
                    ['key' => 'A', 'label' => "Chỉ thị default-src bị đặt 'none' trong khi thiếu script-src 'self'."],
                    ['key' => 'B', 'label' => "Chỉ thị connect-src đang đặt là 'none' nên trình duyệt chặn toàn bộ fetch/Axios gọi API."],
                    ['key' => 'C', 'label' => "Chỉ thị frame-ancestors 'none' chặn SPA gửi request từ iframe cục bộ."],
                    ['key' => 'D', 'label' => 'Chỉ thị upgrade-insecure-requests ép mọi request HTTP sang HTTPS cổng 443.'],
                ],
                'workspace_config' => [
                    'mode' => 'log_diagnosis',
                    'symptom_card' => [
                        'endpoint' => 'XHR/fetch -> http://127.0.0.1:5000/api/*',
                        'status' => 'Refused to connect (CSP Violation)',
                        'browser_error' => 'Connecting to API violates Content Security Policy directive.',
                    ],
                ],
                'correct_answer' => 'B',
                'hint' => 'Hỏi Backend lọc nhóm CONFIG và ERR trong security-headers.log để đọc nguyên chuỗi Content-Security-Policy.',
                'prerequisite_codes' => [],
                'intel_map' => [
                    'backend' => [
                        'kind' => 'log_inspector',
                        'title' => 'Trạm phân tích Security Headers',
                        'source' => 'nginx/security-headers.log',
                        'summary' => 'Tìm chuỗi Content-Security-Policy thực tế và xác định chỉ thị nào đang khóa kết nối API.',
                        'lines' => [
                            ['id' => 'sd-1', 'level' => 'INFO', 'text' => '[cors] Access-Control-Allow-Origin=http://localhost:5173 OK'],
                            ['id' => 'sd-2', 'level' => 'CONFIG', 'text' => "X-Frame-Options: DENY (frame-ancestors 'none' only for embed)"],
                            ['id' => 'sd-3', 'level' => 'CONFIG', 'text' => "Content-Security-Policy: default-src 'self'; script-src 'self'; connect-src 'none';"],
                            ['id' => 'sd-4', 'level' => 'ERR', 'text' => '[csp-report] blocked-uri=http://127.0.0.1:5000/api/me violated-directive=connect-src'],
                            ['id' => 'sd-5', 'level' => 'INFO', 'text' => '[tls] upgrade-insecure-requests NOT set in local dev profile'],
                            ['id' => 'sd-6', 'level' => 'WARN', 'text' => '[csp] external XHR/fetch disabled when connect-src is none'],
                            ['id' => 'sd-7', 'level' => 'INFO', 'text' => '[dns] internal resolver latency=1.8ms'],
                        ],
                    ],
                ],
            ],
            [
                'code' => 'SD-L2',
                'scenario_code' => 'OP-SHADOWDNS',
                'branch_code' => 'backend',
                'order_index' => 2,
                'title' => 'Lớp 2: Giải mã CSP Nonce Của Client',
                'topic' => 'CSP Nonce Verification',
                'prompt' => "Lớp 1 đã mở! Giá trị `script-nonce` của client đã được mã hóa Base64.\nHãy gửi bản mã cho Frontend hỏi quy tắc, rồi giải mã để đối chiếu đúng Nonce.",
                'question_type' => 'cipher_decode',
                'options' => null,
                'workspace_config' => [
                    'mode' => 'cipher_decode',
                    'cipher_label' => 'Bản mã CSP Nonce (Backend nắm giữ)',
                    'ciphertext' => base64_encode('NONCE-731A'),
                    'expected_format' => 'Mã gồm NONCE- kèm 4 ký tự',
                ],
                'correct_answer' => 'NONCE-731A',
                'hint' => 'Chọn chế độ Base64 trên Cipher Workbench để giải mã chuỗi.',
                'prerequisite_codes' => ['SD-L1'],
                'intel_map' => [
                    'frontend' => [
                        'kind' => 'cipher_rule',
                        'title' => 'Quy tắc giải mã CSP Nonce',
                        'source' => 'index.html · Meta Nonce Policy',
                        'summary' => 'Backend đang giữ chuỗi mã hóa của Nonce. Báo quy tắc Base64 Decode cho đồng đội.',
                        'algorithm_name' => 'Base64 Decode',
                        'steps' => [
                            'Nhận chuỗi Base64 từ màn hình Backend.',
                            'Giải mã Base64 để lấy chuỗi dạng NONCE-XXXX.',
                        ],
                        'example' => [
                            'input' => base64_encode('NONCE-100Z'),
                            'output' => 'NONCE-100Z',
                        ],
                    ],
                ],
            ],
            [
                'code' => 'SD-L3',
                'scenario_code' => 'OP-SHADOWDNS',
                'branch_code' => 'frontend',
                'order_index' => 3,
                'title' => 'Lớp 3: Xác Thực Bản Ghi DNS TXT',
                'topic' => 'DNS Record Verification',
                'prompt' => "Lớp 2 đã mở! DNS Resolver đang trả về nhiều bản ghi nội bộ cho các môi trường khác nhau.\nHãy gửi 3 tiêu chí lọc sang Backend để lấy đúng mã xác thực bản ghi TXT và giá trị TTL.",
                'question_type' => 'multi_field',
                'options' => null,
                'workspace_config' => [
                    'mode' => 'multi_field',
                    'criteria' => [
                        ['key' => 'host', 'label' => 'Tên miền', 'value' => '_hackmate.internal'],
                        ['key' => 'rtype', 'label' => 'Loại bản ghi', 'value' => 'TXT'],
                        ['key' => 'env', 'label' => 'Môi trường', 'value' => 'production'],
                    ],
                    'fields' => [
                        ['key' => 'verify_code', 'label' => 'Mã Verify TXT', 'placeholder' => 'VD: DNS-ZONE-XXX'],
                        ['key' => 'ttl', 'label' => 'TTL (giây)', 'placeholder' => 'VD: 300'],
                    ],
                    'join_with' => ':',
                ],
                'correct_answer' => 'DNS-ZONE-482:300',
                'hint' => 'Lọc theo host=_hackmate.internal, rtype=TXT và env=production.',
                'prerequisite_codes' => ['SD-L2'],
                'intel_map' => [
                    'backend' => [
                        'kind' => 'matrix_table',
                        'title' => 'Ma trận Bản ghi DNS Resolver',
                        'source' => 'dig _hackmate.internal ANY',
                        'summary' => 'Lọc bảng bản ghi DNS theo 3 tiêu chí từ Frontend để đọc đúng Verify Code + TTL.',
                        'columns' => [
                            ['key' => 'host', 'label' => 'Host'],
                            ['key' => 'rtype', 'label' => 'Type'],
                            ['key' => 'env', 'label' => 'Env'],
                            ['key' => 'verify_code', 'label' => 'Verify Code'],
                            ['key' => 'ttl', 'label' => 'TTL'],
                        ],
                        'rows' => [
                            ['id' => 'sd-r1', 'host' => '_hackmate.internal', 'rtype' => 'TXT', 'env' => 'staging', 'verify_code' => 'DNS-ZONE-109', 'ttl' => '60'],
                            ['id' => 'sd-r2', 'host' => '_hackmate.internal', 'rtype' => 'SRV', 'env' => 'production', 'verify_code' => 'DNS-ZONE-214', 'ttl' => '120'],
                            ['id' => 'sd-r3', 'host' => '_auth.internal', 'rtype' => 'TXT', 'env' => 'production', 'verify_code' => 'DNS-ZONE-355', 'ttl' => '300'],
                            ['id' => 'sd-r4', 'host' => '_hackmate.internal', 'rtype' => 'TXT', 'env' => 'production', 'verify_code' => 'DNS-ZONE-482', 'ttl' => '300'],
                            ['id' => 'sd-r5', 'host' => '_hackmate.internal', 'rtype' => 'CNAME', 'env' => 'production', 'verify_code' => 'DNS-ZONE-611', 'ttl' => '600'],
                            ['id' => 'sd-r6', 'host' => '_cdn.internal', 'rtype' => 'TXT', 'env' => 'staging', 'verify_code' => 'DNS-ZONE-790', 'ttl' => '900'],
                        ],
                    ],
                ],
            ],
            [
                'code' => 'SD-L4',
                'scenario_code' => 'OP-SHADOWDNS',
                'branch_code' => 'boss',
                'order_index' => 4,
                'title' => 'Lớp 4 (Boss): Khóa Kép Phá Shadow DNS',
                'topic' => 'Dual-Key Boss Override',
                'prompt' => 'Lớp 3 đã mở! Hai nhánh hãy trao đổi quy tắc giải mã hai chiều để giải và khóa mảnh DNS của chính mình.',
                'question_type' => 'dual_key_boss',
                'options' => null,
                'workspace_config' => [
                    'mode' => 'dual_key_boss',
                    'branch_tasks' => [
                        'frontend' => [
                            'label' => 'Mảnh khóa Nhánh Frontend',
                            'ciphertext' => strrev('ZERO88'),
                            'expected_format' => 'Chuỗi chữ hoa + 2 số',
                        ],
                        'backend' => [
                            'label' => 'Mảnh khóa Nhánh Backend',
                            'ciphertext' => $this->caesarShift('TLS409', 7),
                            'expected_format' => 'Chuỗi chữ hoa + 3 số',
                        ],
                    ],
                ],
                'correct_answer' => json_encode([
                    'frontend' => 'ZERO88',
                    'backend' => 'TLS409',
                ], JSON_THROW_ON_ERROR),
                'hint' => 'Mảnh Frontend đảo ngược chuỗi (Reverse); mảnh Backend dịch Caesar (-7).',
                'prerequisite_codes' => ['SD-L3'],
                'intel_map' => [
                    'frontend' => [
                        'kind' => 'boss_rule',
                        'target_branch' => 'backend',
                        'title' => 'Quy tắc giải Mảnh khóa Backend',
                        'source' => 'Boss Core · Khóa hỗ trợ Backend',
                        'summary' => 'Gửi quy tắc Caesar (-7) này cho Backend.',
                        'algorithm_name' => 'Caesar Shift (-7)',
                        'steps' => [
                            'Dịch lùi 7 bước (-7) đối với chữ cái A–Z.',
                            'Giữ nguyên các chữ số đứng sau.',
                        ],
                        'example' => [
                            'input' => $this->caesarShift('DNS100', 7),
                            'output' => 'DNS100',
                        ],
                    ],
                    'backend' => [
                        'kind' => 'boss_rule',
                        'target_branch' => 'frontend',
                        'title' => 'Quy tắc giải Mảnh khóa Frontend',
                        'source' => 'Boss Core · Khóa hỗ trợ Frontend',
                        'summary' => 'Gửi quy tắc Đảo chuỗi này cho Frontend.',
                        'algorithm_name' => 'Reverse String (Đảo chuỗi)',
                        'steps' => [
                            'Đảo ngược toàn bộ chuỗi từ phải sang trái.',
                        ],
                        'example' => [
                            'input' => strrev('ZONE55'),
                            'output' => 'ZONE55',
                        ],
                    ],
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

    /**
     * Dịch chuyển ký tự chữ cái ASCII theo bước Caesar, giữ nguyên chữ số và ký tự đặc biệt.
     */
    private function caesarShift(string $text, int $shift): string
    {
        $normalizedShift = (($shift % 26) + 26) % 26;
        $result = '';
        $length = strlen($text);

        for ($i = 0; $i < $length; $i++) {
            $char = $text[$i];
            $ord = ord($char);

            if ($ord >= 65 && $ord <= 90) {
                $result .= chr((($ord - 65 + $normalizedShift) % 26) + 65);
            } elseif ($ord >= 97 && $ord <= 122) {
                $result .= chr((($ord - 97 + $normalizedShift) % 26) + 97);
            } else {
                $result .= $char;
            }
        }

        return $result;
    }

    /**
     * Mã hóa chuỗi ASCII sang chuỗi Hex in hoa.
     */
    private function encodeHex(string $text): string
    {
        return strtoupper(bin2hex($text));
    }
}
