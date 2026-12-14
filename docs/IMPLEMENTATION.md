# HackMate Arena — Kiến trúc Tinh gọn & Lộ trình Triển khai 3 Phase (Bản Thu Gọn v1.1)

> Tài liệu mô tả thiết kế đồ án môn **Web Development** theo mô hình **Web Game Hackathon Co-op 2 người (Escape Room + Boss Raid)**, tối ưu để **ấn tượng khi thuyết trình** nhưng **gọn nhẹ, kiểm soát 100% từng dòng code khi vấn đáp**.
>
> **Phạm vi v1.1:** 1 kịch bản 2 người cố định (*Operation Firewall*, 3 ải), **5 bảng nghiệp vụ**, **10 API endpoints trong 3 Controllers**, **4 trang UI Dark Cyber**, đồng hồ chung `600s` + phạt sai `-30s`, Bảng xếp hạng đội thắng.

---

## 1. Tổng quan Sản phẩm & Cơ chế Gameplay Cốt lõi

**Bối cảnh (*Operation Firewall*):** Tường lửa nội bộ bị đảo cấu hình khiến ứng dụng React mất kết nối với API Laravel. Một đội **2 thành viên** (Host tự động nhận nhánh `frontend`, người tham gia sau tự động nhận nhánh `backend`) phải trao đổi dữ kiện chéo dưới áp lực **đồng hồ đếm ngược chung 10 phút (`600s`)** để mở khóa và hạ gục Boss `Gatekeeper Phantom` (`100 HP`).

### 1.1. Bốn điểm nhấn ăn điểm khi thuyết trình & vấn đáp
1. **Bất đối xứng thông tin (*Asymmetric Intel*):**
   - Cột `intel_map` (JSON) trên bảng `challenges` quy định manh mối theo dạng `{ "<target_branch>": "<nội_dung_manh_mối>" }`.
   - Đề bài thuộc nhánh A, nhưng **log lỗi / cấu hình / mảnh mã để giải** chỉ hiển thị trong hộp **"Dữ kiện giữ cho đồng đội"** (`held_intel`) của nhánh B khi ải đang `unlocked`.
   - Trên Model `Challenge`, `#[Hidden(['correct_answer', 'intel_map'])]` chặn tuyệt đối việc lộ đáp án hoặc `intel_map` qua DevTools/Network; server chỉ lọc và trả riêng dữ kiện thuộc nhánh người gọi vào `held_intel`.
2. **Khóa liên hoàn (*Cross-Unlock Gate*):**
   - Cột `prerequisite_codes` (JSON) khóa `BOSS-FINAL` (`["FE-1", "BE-1"]`). Chỉ khi cả 2 ải `FE-1` và `BE-1` đều chuyển sang `solved`, `BOSS-FINAL` mới mở khóa (`unlocked`).
3. **Đồng hồ đếm ngược chung & Phạt trừ giờ (`-30s`):**
   - Cả đội dùng chung mốc `rooms.ends_at`. Mỗi lần trả lời sai, server trừ trực tiếp `30s` vào `rooms.ends_at` của cả đội và tăng `wrong_attempts`.
   - Để đơn giản và không lệch múi giờ máy client, backend tính thẳng số nguyên `remaining_seconds = max(0, now()->diffInSeconds($room->ends_at, false))` khi `GET /api/rooms/{code}/state` và khi kết thúc (`victory` / `failed`).
4. **Đấu Boss 1 bước (*Final Co-op Override*):**
   - Kịch bản gồm đúng **3 ải** (demo trực tiếp trên lớp chỉ ~1–2 phút):
     1. **`FE-1`** (`frontend`, `mcq`, mở sẵn): *Gỡ kẹt CORS & Credentials* — manh mối `config/cors.php` hiển thị bên **`backend`**.
     2. **`BE-1`** (`backend`, `text_flag`, mở sẵn, đáp án `Authorization`): *Khôi phục Header Xác thực* — manh mối Axios interceptor hiển thị bên **`frontend`**.
     3. **`BOSS-FINAL`** (`boss`, `text_flag`, mở sau khi xong `FE-1` & `BE-1`, đáp án `KILL-CYBER404-LOCK84`): `intel_map` phát mảnh `CYBER404` cho **`frontend`** và mảnh `LOCK84` cho **`backend`**; bất kỳ thành viên nào ghép đúng 2 mảnh nhập flag sẽ hạ `boss_hp` từ `100` về `0` và chốt thắng (`victory`).

### 1.2. Đồng bộ dữ liệu, Dạng câu hỏi & Giao diện
- **Đồng bộ dữ liệu:** Polling **2 giây/lần** bằng `setTimeout` đệ quy tại duy nhất `RoomPage.jsx` (`GET /api/rooms/{code}/state`), kết hợp mọi request `POST` trả luôn state mới nhất. Các thao tác ghi cạnh tranh (`join`, `submit`) dùng `DB::transaction(...)` + `lockForUpdate()`.
- **2 dạng câu hỏi & gợi ý miễn phí:** `mcq` (`options: [{"key":"A","label":"..."}]`) và `text_flag` (so sánh 1 đáp án duy nhất sau khi chuẩn hóa `strtolower(trim($answer))`); mỗi ải có `hint` miễn phí.
- **Thẩm mỹ *Dark Cyber / War Room*:** Nền tối sâu (`bg-slate-950`), panel viền mảnh (`bg-slate-900/80 border-slate-800`), font `font-mono` cho đồng hồ, mã phòng, câu lệnh; màu nhánh nhất quán: `frontend` (`cyan-400`), `backend` (`violet-400`), Boss & cảnh báo `< 3 phút` / `-30s` (`rose-500`).

---

## 2. Nguyên tắc Kiến trúc Tinh gọn (Bắt buộc)

### 2.1. Backend (`server/`)
- **Không tạo tầng trung gian:** Không tạo `Enums/`, `Factories/`, `Policies/`, `Services/`, `Http/Requests/` hay `Http/Resources/`.
- **5 bảng nghiệp vụ & 5 Models:** `users` (`User`), `challenges` (`Challenge`), `rooms` (`Room`), `room_members` (`RoomMember`), `room_challenge_states` (`RoomChallengeState`). Thông số kịch bản cố định (`REQUIRED_PLAYERS = 2`, `TIME_LIMIT_SECONDS = 600`, `WRONG_PENALTY_SECONDS = 30`, `BOSS_MAX_HP = 100`) đặt bằng hằng số/config, không tạo bảng chiến dịch hay bảng log chat.
- **Đúng 3 Controllers — 10 API endpoints:**
  - `AuthController` (4 endpoints)
  - `RoomController` (5 endpoints)
  - `GameplayController` (1 endpoint)
- **Dùng chuỗi (`string`) thuần** thay PHP Enum; **4 trạng thái phòng:** `waiting`, `playing`, `victory`, `failed`.
- **100% MySQL 8.4** cho cả dev (`hackmate`) lẫn PHPUnit (`hackmate_testing`), không dùng SQLite.

### 2.2. Frontend (`client/`)
- **1 file API duy nhất:** `client/src/api/client.js` chứa Axios instance, interceptor gắn `Authorization: Bearer <token>`, xử lý `401` và hàm gọi 10 API endpoints.
- **4 trang giao diện trong `client/src/pages/`:** `LoginPage.jsx`, `RegisterPage.jsx`, `HomePage.jsx` (Tạo/Vào phòng + Bảng xếp hạng), `RoomPage.jsx` (1 route `/rooms/:code`, tự đổi UI theo `room.status`: Sảnh chờ `waiting` → Đấu trường 3 ải `playing` → Kết quả `victory`/`failed`), kèm `AuthContext.jsx`, `Navbar.jsx`, `ProtectedRoute.jsx`.

---

## 3. Cơ chế Quản lý Hiểu biết Bắt buộc (`docs/FLOW_MAP.md`)

> **Quy tắc Definition of Done của MỌI Phase:**
> Sau khi kết thúc từng Phase (Phase 1 → Phase 3), phải cập nhật nối tiếp vào [docs/FLOW_MAP.md](FLOW_MAP.md) với bảng **4 cột**:
> `| Thành phần / Nút bấm UI | Hàm gọi API ở Client | Route & Hàm Controller | Bảng Database bị tác động |`
> kèm mục **"Giải thích thiết kế (phục vụ vấn đáp)"** ngay bên dưới.

---

## 4. Tổng quan Lộ trình 3 Phase

```text
Phase 1: Refactor DB 5 bảng, 5 Models & 3 Seeders (3 ải + 2 phòng BXH)
   └─► Phase 2: 10 API Endpoints trong 3 Controllers + PHPUnit trên hackmate_testing
          └─► Phase 3: 4 trang UI Dark Cyber (Login, Register, Home + BXH, RoomPage) & Demo E2E 2 tab
```

| Phase | Lớp | Phạm vi chính | Tiêu chí hoàn thành (DoD) |
|---|---|---|---|
| **Phase 1** | Hạ tầng & DB | Refactor xuống **5 bảng nghiệp vụ** (bỏ `preferred_role`, `campaigns`, `room_events`, `boss_phase`, `boss_damage`, `is_ready`), **5 Models**, **3 Seeders** (`UserSeeder` 4 users, `ChallengeSeeder` 3 ải, `RoomSeeder` 2 phòng `victory`) | `php artisan migrate:fresh --seed` chạy sạch trên MySQL 8.4; `vendor/bin/pint --dirty` sạch; `php artisan test --compact` pass trên `hackmate_testing`; dump `server/sql/{schema.sql, seed.sql}`; cập nhật Phase 1 trong `docs/FLOW_MAP.md` |
| **Phase 2** | Backend API | Nối `SANCTUM_TOKEN_TTL` & cấu hình CORS; viết **10 endpoints** trong `server/routes/api.php` và **3 Controllers** (`AuthController`, `RoomController`, `GameplayController`) | `php artisan route:list --path=api` đúng 10 endpoints; PHPUnit pass đủ luồng Auth, tạo/vào phòng tự gán nhánh (`frontend`/`backend`), start 3 ải, polling ẩn `correct_answer` & `intel_map`, sai `-30s`, mở khóa `BOSS-FINAL`, hạ Boss `0 HP` chốt `victory` & BXH; Pint sạch; cập nhật `docs/FLOW_MAP.md` |
| **Phase 3** | Frontend SPA | Dark Cyber theme, `client/src/api/client.js`, `AuthContext`, `Navbar`, `ProtectedRoute`, `LoginPage` (2 nút demo `fe@`/`be@`), `RegisterPage`, `HomePage` (Tạo/Vào phòng + BXH), `RoomPage` (polling 2s bằng `setTimeout` đệ quy, tự chuyển 4 trạng thái `waiting` / `playing` / `victory` / `failed`, modal `mcq`/`text_flag` + `hint`, hộp `held_intel`, khung Boss) | Test E2E trên 2 tab `fe@hackmate.vn` & `be@hackmate.vn`: tạo/vào phòng → thử sai `-30s` → giải chéo `FE-1` & `BE-1` → mở `BOSS-FINAL` → ghép 2 mảnh hạ Boss về `0 HP` → xem Kết quả & BXH trên Home; `npm run lint` & `npm run build` pass; hoàn thiện `docs/FLOW_MAP.md` |

---

## 5. Chi tiết 10 API Endpoints mục tiêu (Phase 2 — tham chiếu kiến trúc)

| STT | Method & Endpoint | Middleware | Controller @ Method | Chức năng chính |
|---|---|---|---|---|
| 1 | `POST /api/register` | Public | `AuthController@register` | Đăng ký user mới (`name`, `email`, `password`), cấp Sanctum token |
| 2 | `POST /api/login` | Public | `AuthController@login` | Đăng nhập, kiểm tra mật khẩu và trả `user` + Sanctum token |
| 3 | `POST /api/logout` | `auth:sanctum` | `AuthController@logout` | Thu hồi token hiện tại |
| 4 | `GET /api/me` | `auth:sanctum` | `AuthController@me` | Trả thông tin user hiện tại để giữ phiên khi reload |
| 5 | `GET /api/leaderboard` | Public | `RoomController@leaderboard` | Trả danh sách top phòng `victory` (`ORDER BY remaining_seconds DESC, wrong_attempts ASC`) kèm thành viên |
| 6 | `POST /api/rooms` | `auth:sanctum` | `RoomController@store` | Tạo phòng (`join_code`, `status = 'waiting'`, `boss_hp = 100`), tự thêm Host vào `room_members` với `branch_code = 'frontend'`, trả state phòng |
| 7 | `POST /api/rooms/join` | `auth:sanctum` | `RoomController@join` | `DB::transaction` + `lockForUpdate()` trên `Room`: chuẩn hóa `join_code`, kiểm tra phòng `waiting` chưa đủ 2 người, tự gán `branch_code = 'backend'`, trả state phòng |
| 8 | `POST /api/rooms/{code}/start` | `auth:sanctum` | `RoomController@start` | Chỉ Host; kiểm tra phòng đang `waiting` và đã đủ 2 thành viên; khởi tạo 3 `room_challenge_states` (`FE-1`, `BE-1` `unlocked`; `BOSS-FINAL` `locked`), đặt `started_at = now()`, `ends_at = now()->addSeconds(600)`, `status = 'playing'`, trả state mới |
| 9 | `GET /api/rooms/{code}/state` | `auth:sanctum` | `RoomController@state` | Kiểm tra thành viên (`403` nếu ngoài phòng); nếu đang `playing` và `now()->gte($room->ends_at)` thì tự chốt `status = 'failed'`, `remaining_seconds = 0`, `finished_at`; trả `room` (kèm số nguyên `remaining_seconds`), `members`, `my_member`, `challenges` (ẩn `correct_answer` & `intel_map`), `held_intel` |
| 10 | `POST /api/rooms/{code}/challenges/{challenge}/submit` | `auth:sanctum` | `GameplayController@submit` | `DB::transaction` + `lockForUpdate()` trên `Room` & `RoomChallengeState`: kiểm tra thành viên, phòng `playing`, trạng thái `unlocked`, đúng nhánh (`boss` cho phép cả 2); chấm `mcq` hoặc `text_flag` (`strtolower(trim())`); sai trừ `30s` vào `ends_at`, tăng `wrong_attempts` (hết giờ chốt `failed`); đúng cập nhật `solved`, mở `BOSS-FINAL` nếu xong `FE-1` & `BE-1`, hạ `boss_hp = 0` & chốt `victory` + lưu `remaining_seconds` khi giải `BOSS-FINAL`; trả state mới |

### 5.1. Quy ước chuyển giao bắt buộc cho Phase 2
1. **Không lệch giờ client:** Backend luôn trả trường `remaining_seconds` là số nguyên tính từ `now()` và `ends_at` (hoặc giá trị đã chốt khi `victory`/`failed`); Frontend chỉ hiển thị và đếm lùi mượt giữa các lần poll 2s.
2. **An toàn Mass Assignment:** Giữ `#[Fillable]` trên Model nhưng trong 3 Controllers luôn gán tường minh từng trường, tuyệt đối không truyền `$request->all()` vào `Room` hoặc `RoomChallengeState`.
3. **Chống race condition & gian lận:** Dùng `DB::transaction` + `lockForUpdate()` khi `join` (tránh 3 người lọt vào phòng 2 chỗ) và khi `submit` (tránh trừ trùng phạt `-30s` hoặc giải trùng ải); chuẩn hóa `join_code = strtoupper(trim($code))`; chặn tuyệt đối việc trả `correct_answer` và toàn bộ `intel_map` ra JSON.

---

## 6. Hướng phát triển mở rộng (v2 — Ngoài phạm vi môn học hiện tại)

Sau khi bảo vệ xong Bản Thu Gọn v1.1, hệ thống có thể mở rộng tự nhiên lên v2:
1. **Bảng `campaigns` đa kịch bản:** Hỗ trợ nhiều chiến dịch 2–3 người với độ khó, thời gian giới hạn và cấu hình Boss khác nhau.
2. **Bảng `room_events` & Giao tiếp Live:** Lưu nhật ký trận đấu, cảnh báo `-30s`, chat nhanh, nút `SOS` và tín hiệu manh mối; có thể nâng cấp từ polling lên Laravel Reverb / WebSocket.
3. **Lobby linh hoạt & Auto-resume:** Cho phép tự chọn nhánh ở sảnh, bật/tắt `is_ready`, rời phòng chuyển quyền Host và trả `active_room` trên `/api/me` để tự khôi phục phòng khi reload.
4. **Đấu Boss nhiều giai đoạn:** Tách `boss_phase` 1 (phá khiên từng nhánh) và `boss_phase` 2 (đòn kết liễu đồng bộ).
