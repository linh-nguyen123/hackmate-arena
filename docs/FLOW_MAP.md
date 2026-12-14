# HackMate Arena — Bản đồ Luồng chạy UI → API → Controller → Database

> Tài liệu này được cập nhật nối tiếp **ngay sau khi hoàn thành từng Phase (Phase 1 → Phase 4)** theo quy tắc Definition of Done trong [IMPLEMENTATION.md](IMPLEMENTATION.md).  
> Hiện trạng: **Hoàn tất Phase 1 (Database 7 bảng nghiệp vụ, Models, Seeders, Hạ tầng Cross-Platform & SQL Dump)** — sẵn sàng chuyển sang **Phase 2**.

---

## Phase 1: Cơ sở dữ liệu (7 bảng), Models & Seeders Kịch bản IT

| Thành phần / Nút bấm UI | Hàm gọi API ở Client | Route & Hàm Controller | Bảng Database bị tác động |
|---|---|---|---|
| — *(chưa có ở Phase 1)* | — *(chưa có ở Phase 1)* | — *(chưa có ở Phase 1)* | `users` (bổ sung `preferred_role` + `UserSeeder`: 3 tài khoản demo `fe@`, `be@`, `db@hackmate.vn` và 5 sinh viên VN) |
| — *(chưa có ở Phase 1)* | — *(chưa có ở Phase 1)* | — *(chưa có ở Phase 1)* | `campaigns` (`CampaignSeeder`: `operation-firewall-2p` [2 người, 600s, 500 HP] và `zero-day-core-3p` [3 người, 900s, 900 HP]) |
| — *(chưa có ở Phase 1)* | — *(chưa có ở Phase 1)* | — *(chưa có ở Phase 1)* | `challenges` (`CampaignSeeder`: 7 ải chiến dịch 1 + 10 ải chiến dịch 2; dùng `mcq` / `text_flag`, `prerequisite_codes`, `intel_map`, `boss_phase`, `boss_damage`) |
| — *(chưa có ở Phase 1)* | — *(chưa có ở Phase 1)* | — *(chưa có ở Phase 1)* | `rooms` (`RoomSeeder`: 3 phòng `victory` mẫu `HM-V001`, `HM-V002`, `HM-V003` kèm `boss_hp = 0`, `remaining_seconds`, `wrong_attempts` cho BXH) |
| — *(chưa có ở Phase 1)* | — *(chưa có ở Phase 1)* | — *(chưa có ở Phase 1)* | `room_members` (`RoomSeeder`: thành viên đủ nhánh `frontend` / `backend` / `db_security` cho 3 phòng mẫu) |
| — *(chưa có ở Phase 1)* | — *(chưa có ở Phase 1)* | — *(chưa có ở Phase 1)* | `room_challenge_states` (`RoomSeeder`: trạng thái `solved` và `solved_by_user_id` của toàn bộ ải trong 3 phòng mẫu) |
| — *(chưa có ở Phase 1)* | — *(chưa có ở Phase 1)* | — *(chưa có ở Phase 1)* | `room_events` (`RoomSeeder`: nhật ký mẫu `system`, `signal_clue`, `solve`, `wrong_penalty`, `boss_hit`) |

**Giải thích thiết kế (phục vụ vấn đáp):**
1. **Kiến trúc tinh gọn 7 bảng nghiệp vụ:** Loại bỏ hoàn toàn các bảng hồ sơ/kỹ năng ngoài luồng game (`skills`, `skill_user`, `projects`, `project_members`, `applications`) để tập trung 100% vào vòng lặp Co-op Escape & Boss Raid (`users`, `campaigns`, `challenges`, `rooms`, `room_members`, `room_challenge_states`, `room_events`), đồng thời loại bỏ các lớp trung gian (`Enums`, `Factories`, `Policies`, `Services`, `Requests`, `Resources`) giúp dễ đọc trọn luồng khi bảo vệ đồ án. Tách `campaigns` (luật trận đấu) và `challenges` (các ải) để một chiến dịch có thể tạo nhiều phòng chơi độc lập qua `room_challenge_states`.
2. **Tách `boss_phase` khỏi `branch_code`:** Trong `challenges`, các ải Boss Phase 1 (`BOSS-1FE`, `BOSS-1BE`, `BOSS-1DB`) mang `boss_phase = 1` **và** giữ đúng `branch_code` chuyên môn (`frontend`, `backend`, `db_security`) để Controller/UI khóa đúng người giải theo nhánh; riêng ải kết liễu `BOSS-FINAL` mới dùng `branch_code = 'boss'` và `boss_phase = 2`. Nhờ tách 2 cột này, dữ liệu vừa biểu diễn được nhánh phụ trách vừa phân tầng được giai đoạn đấu Boss mà không phải suy đoán từ mã ải.
3. **JSON `intel_map` + `#[Hidden(['correct_answer', 'intel_map'])]`:** Thay vì 2 cột phẳng chỉ gửi manh mối cho 1 nhánh, cột `intel_map` (JSON dạng `{"backend": "...", "frontend": "..."}`) cho phép 1 ải phát manh mối riêng cho **nhiều nhánh cùng lúc** (đặc biệt ở `BOSS-FINAL`, mỗi nhánh nhận một mảnh khóa riêng để hợp lực giải). Trên Model `Challenge`, `#[Hidden(['correct_answer', 'intel_map'])]` ngăn tuyệt đối việc lộ đáp án và manh mối nhánh khác khi serialize JSON; API chỉ lọc và trả đúng dữ kiện thuộc nhánh của người gọi vào trường `held_intel`.
4. **Lưu cột `remaining_seconds` & Composite Indexes cho Polling 1s + BXH:** Khi đội thắng/thua, `remaining_seconds` lưu sẵn giá trị `ends_at - finished_at` (kể cả khi đã bị trừ `-30s` nhiều lần). Thay vì tạo các index đơn lẻ gây `Using filesort`, schema dùng 3 composite index khớp đúng truy vấn nóng: `rooms(status, remaining_seconds, wrong_attempts)` cho BXH (`WHERE status = 'victory' ORDER BY remaining_seconds DESC, wrong_attempts ASC`), `room_events(room_id, created_at)` cho Polling 1s lấy 30 log gần nhất, và `challenges(campaign_id, order_index)` cho `Campaign::challenges()`.
5. **Bảo toàn lịch sử với `rooms.host_id ON DELETE SET NULL`:** Cùng với `room_challenge_states.solved_by_user_id` và `room_events.user_id`, cột `rooms.host_id` dùng `nullable()->nullOnDelete()` thay vì `cascadeOnDelete()` để việc xóa tài khoản user không làm mất dây chuyền các phòng chiến thắng trên Bảng xếp hạng.
6. **Đồng bộ Timezone `Asia/Ho_Chi_Minh` (`+07:00`):** Cấu hình đồng nhất `'timezone' => 'Asia/Ho_Chi_Minh'` trong `server/config/app.php`, `'timezone' => '+07:00'` trên phiên kết nối MySQL trong `server/config/database.php` và `TZ: Asia/Ho_Chi_Minh` trong `docker-compose.yml` để `CURRENT_TIMESTAMP` của MySQL (`joined_at`, `created_at`) khớp tuyệt đối với `now()` của Laravel trên cả Linux Docker lẫn Windows Laragon.
7. **Ràng buộc `UNIQUE(room_id, branch_code)` kết hợp giá trị `NULL`:** Trong MySQL 8.4, chỉ mục `UNIQUE` không coi các giá trị `NULL` là trùng nhau. Vì vậy nhiều thành viên mới vào phòng chờ (`waiting`) đều có thể giữ `branch_code = NULL` cùng lúc trước khi chọn nhánh, nhưng ngay khi 1 người chọn `'frontend'` thì database đảm bảo ở tầng vật lý không thành viên thứ hai nào trong cùng phòng chọn trùng `'frontend'` (kể cả khi 2 request gửi đồng thời).
8. **Tách riêng database `hackmate_testing` trên MySQL 8.4 cho PHPUnit:** Cấu hình `server/phpunit.xml` chạy thẳng trên MySQL `hackmate_testing` (cùng engine InnoDB 8.4 với dev `hackmate`, không dùng SQLite `:memory:`) và tự nạp idempotent `scripts/init-db.sql` ở cả `scripts/mysql.sh` lẫn `scripts/mysql.ps1` để kiểm chứng chính xác hành vi `DB::transaction` + `lockForUpdate()`, `JSON` và `UNIQUE` + `NULL`.
9. **Thiết kế mở cho hướng phát triển v2:** Bảng và schema v1 giữ cấu trúc gọn (Boss 2 bước với `sum(boss_damage) === boss_max_hp`, polling 1s, `mcq`/`text_flag`), nhưng hoàn toàn mở rộng được sang v2 mà không phá dữ liệu cũ — ví dụ: thêm cột `override_pressed_at` trên `room_members` cho Boss Phase 3 đồng bộ 15s, bổ sung bảng kỹ năng hoặc nâng cấp kênh phát tín hiệu từ polling lên Laravel Reverb/WebSocket.

---

## Phase 2: Backend API (13 Endpoints trong 3 Controllers)

| Thành phần / Nút bấm UI | Hàm gọi API ở Client | Route & Hàm Controller | Bảng Database bị tác động |
|---|---|---|---|
| — *(chưa triển khai ở Phase 2)* | — *(chưa triển khai ở Phase 2)* | *(Sẽ điền đủ 13 endpoints trong `AuthController`, `RoomController`, `GameplayController` sau khi hoàn tất Phase 2)* | *(Sẽ điền sau khi hoàn tất Phase 2)* |

**Giải thích thiết kế (phục vụ vấn đáp):**
- *(Sẽ cập nhật sau khi hoàn tất Phase 2.)*

---

## Phase 3: Giao diện Dark Cyber — Auth, Resume `active_room`, Sảnh Chiến dịch & Lobby

| Thành phần / Nút bấm UI | Hàm gọi API ở Client | Route & Hàm Controller | Bảng Database bị tác động |
|---|---|---|---|
| *(Sẽ điền đủ màn hình Phase 3 sau khi hoàn tất)* | | | |

**Giải thích thiết kế (phục vụ vấn đáp):**
- *(Sẽ cập nhật sau khi hoàn tất Phase 3.)*

---

## Phase 4: Giao diện War Room — Đấu trường Mở khóa, Đấu Boss 2 bước & Kết quả

| Thành phần / Nút bấm UI | Hàm gọi API ở Client | Route & Hàm Controller | Bảng Database bị tác động |
|---|---|---|---|
| *(Sẽ điền đủ màn hình Phase 4 sau khi hoàn tất)* | | | |

**Giải thích thiết kế (phục vụ vấn đáp):**
- *(Sẽ cập nhật sau khi hoàn tất Phase 4 + tóm tắt ôn tập nhanh trước buổi vấn đáp.)*
