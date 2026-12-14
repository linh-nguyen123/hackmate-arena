# HackMate Arena — Bản đồ Luồng chạy UI → API → Controller → Database (Bản Thu Gọn v1.1)

> Tài liệu này được cập nhật nối tiếp **ngay sau khi hoàn thành từng Phase (Phase 1 → Phase 3)** theo quy tắc Definition of Done trong [IMPLEMENTATION.md](IMPLEMENTATION.md).  
> Hiện trạng: **Đã chốt tài liệu Bản Thu Gọn v1.1 (5 bảng nghiệp vụ, 3 ải, 10 API / 3 Controllers, 4 trang UI)** — sẵn sàng refactor code **Phase 1**.

---

## Phase 1: Cơ sở dữ liệu (5 bảng), 5 Models & 3 Seeders (Mục tiêu refactor)

| Thành phần / Nút bấm UI | Hàm gọi API ở Client | Route & Hàm Controller | Bảng Database bị tác động |
|---|---|---|---|
| — *(chưa có ở Phase 1)* | — *(chưa có ở Phase 1)* | — *(chưa có ở Phase 1)* | `users` (`UserSeeder`: 2 tài khoản demo `fe@hackmate.vn`, `be@hackmate.vn` + 2 user mẫu cho BXH, giữ nguyên schema Laravel) |
| — *(chưa có ở Phase 1)* | — *(chưa có ở Phase 1)* | — *(chưa có ở Phase 1)* | `challenges` (`ChallengeSeeder`: 3 ải cố định `FE-1` [`mcq`], `BE-1` [`text_flag`], `BOSS-FINAL` [`text_flag`], kèm `prerequisite_codes` và `intel_map` chéo) |
| — *(chưa có ở Phase 1)* | — *(chưa có ở Phase 1)* | — *(chưa có ở Phase 1)* | `rooms` (`RoomSeeder`: 2 phòng `victory` mẫu `HM-V001`, `HM-V002` với `boss_hp = 0`, `remaining_seconds`, `wrong_attempts` phục vụ BXH) |
| — *(chưa có ở Phase 1)* | — *(chưa có ở Phase 1)* | — *(chưa có ở Phase 1)* | `room_members` (`RoomSeeder`: 2 thành viên `frontend` & `backend` cho mỗi phòng mẫu) |
| — *(chưa có ở Phase 1)* | — *(chưa có ở Phase 1)* | — *(chưa có ở Phase 1)* | `room_challenge_states` (`RoomSeeder`: trạng thái `solved` và `solved_by_user_id` của cả 3 ải trong 2 phòng mẫu) |

**Giải thích thiết kế (phục vụ vấn đáp):**
1. **Kiến trúc 5 bảng vừa đủ độ sâu, không thừa:** Giữ đúng 5 bảng cốt lõi (`users`, `challenges`, `rooms`, `room_members`, `room_challenge_states`), loại bỏ các bảng phụ trợ (`campaigns`, `room_events`) và không dùng lớp trung gian (`Enums`, `Factories`, `Policies`, `Services`, `Requests`, `Resources`) để đọc trọn luồng từ React → API → Controller → DB trong vài phút.
2. **Chống soi đáp án F12 bằng `#[Hidden]` + lọc `held_intel`:** Trên Model `Challenge`, `#[Hidden(['correct_answer', 'intel_map'])]` chặn tuyệt đối việc lộ đáp án và manh mối nhánh khác khi serialize JSON; Controller chỉ đọc `intel_map[$myMember->branch_code]` cho các ải đang `unlocked` để trả vào trường `held_intel`.
3. **Tự động gán nhánh + khóa `UNIQUE(room_id, branch_code)`:** Host tạo phòng nhận `frontend`, người thứ hai vào bằng `join_code` nhận `backend`; ràng buộc `UNIQUE(room_id, branch_code)` kết hợp `DB::transaction` + `lockForUpdate()` ở `join` đảm bảo ở cả tầng code lẫn tầng MySQL không thể vào quá 2 người hoặc trùng nhánh.
4. **Bảo toàn & tối ưu Bảng xếp hạng (`ON DELETE SET NULL` + Composite Index):** Cột `rooms.host_id` và `room_challenge_states.solved_by_user_id` dùng `nullable()->nullOnDelete()` để xóa tài khoản user không làm mất dữ liệu đội thắng trên BXH; composite index `rooms(status, remaining_seconds, wrong_attempts)` khớp thẳng truy vấn `WHERE status = 'victory' ORDER BY remaining_seconds DESC, wrong_attempts ASC`.
5. **Đồng bộ thời gian đơn giản qua `remaining_seconds`:** Backend giữ chuẩn múi giờ `Asia/Ho_Chi_Minh` (`+07:00`) ở cả Laravel và MySQL, tính sẵn số nguyên `remaining_seconds` từ `ends_at - now()` khi trả state để Frontend không bị lệch giờ máy cá nhân.
6. **Kiểm thử trên MySQL thật (`hackmate_testing`):** PHPUnit chạy trực tiếp trên MySQL 8.4 `hackmate_testing` (cùng InnoDB với dev `hackmate`, không dùng SQLite `:memory:`) để kiểm chứng chính xác hành vi `lockForUpdate()`, `JSON`, khóa ngoại và ràng buộc `UNIQUE`.

---

## Phase 2: Backend API (10 Endpoints trong 3 Controllers)

| Thành phần / Nút bấm UI | Hàm gọi API ở Client | Route & Hàm Controller | Bảng Database bị tác động |
|---|---|---|---|
| — *(chờ triển khai ở Phase 2)* | — *(chờ triển khai ở Phase 2)* | *(Sẽ điền đủ 10 endpoints trong `AuthController`, `RoomController`, `GameplayController` sau khi hoàn tất Phase 2)* | *(Sẽ điền sau khi hoàn tất Phase 2)* |

**Giải thích thiết kế (phục vụ vấn đáp):**
- *(Sẽ cập nhật sau khi hoàn tất Phase 2.)*

---

## Phase 3: Giao diện Dark Cyber (4 trang) & Kịch bản Demo 2 Tab

| Thành phần / Nút bấm UI | Hàm gọi API ở Client | Route & Hàm Controller | Bảng Database bị tác động |
|---|---|---|---|
| *(Sẽ điền đủ 4 trang `LoginPage`, `RegisterPage`, `HomePage`, `RoomPage` sau khi hoàn tất Phase 3)* | | | |

**Kịch bản demo thuyết trình (~1–2 phút với 2 tab trình duyệt):**
1. Mở 2 tab: Tab 1 bấm nút demo **`fe@hackmate.vn`**, Tab 2 bấm nút demo **`be@hackmate.vn`**.
2. Tab 1 tạo phòng trên `HomePage` → nhận `join_code`, tự vào `RoomPage` (`waiting`, nhánh `Frontend`).
3. Tab 2 nhập `join_code` → vào chung `RoomPage` (`waiting`, nhánh `Backend`); Tab 1 thấy đủ 2 người và bấm **Bắt đầu**.
4. Cả 2 tab tự chuyển sang đấu trường `playing`: thử nộp sai 1 lần để trình diễn **trừ `-30s` đồng loạt** trên cả 2 tab, sau đó trao đổi dữ kiện từ hộp `held_intel` để giải xong `FE-1` và `BE-1`.
5. `BOSS-FINAL` tự mở khóa (`unlocked`): mỗi tab thấy 1 mảnh mã (`CYBER404` / `LOCK84`), ghép lại nhập `KILL-CYBER404-LOCK84` → Boss giảm `100 → 0 HP`, cả 2 tab chuyển sang màn hình **Kết quả chiến thắng** và đội mới xuất hiện trên **Bảng xếp hạng** tại `HomePage`.

**Giải thích thiết kế (phục vụ vấn đáp):**
- *(Sẽ cập nhật sau khi hoàn tất Phase 3.)*
