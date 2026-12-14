# HackMate Arena — Kiến trúc Tinh gọn & Lộ trình Triển khai 4 Phase (Bản Tinh gọn v1)

> Tài liệu hướng dẫn triển khai đồ án môn **Web Development** theo mô hình **Web Game Hackathon Co-op (Escape Room + Boss Raid)**, giữ triết lý **tinh gọn, ít file trung gian, đọc một nơi hiểu trọn luồng** từ Giao diện (React) → API Client (Axios) → Route & Controller (Laravel) → Database (MySQL) để sinh viên nắm chắc 100% khi trả lời vấn đáp.
>
> **Phạm vi v1:** Auth + tự khôi phục phòng (`active_room`), Chọn Chiến dịch IT & Tạo/Vào/Rời Phòng Co-op, Bảng xếp hạng đội thắng, Đấu trường phân nhánh với Bất đối xứng thông tin (`intel_map` → `held_intel`) & Khóa liên hoàn (`prerequisite_codes`), Đồng hồ đếm ngược chung + Phạt trừ giờ `-30s`, Đấu Boss 2 bước (`boss_phase` 1 & 2).

---

## 1. Tổng quan Sản phẩm & Cơ chế Gameplay Cốt lõi

**Bối cảnh (*Hackathon Crisis / System Override*):** Một hệ thống hạ tầng công nghệ cốt lõi gặp sự cố dây chuyền. Đội thi (2 hoặc 3 thành viên) đảm nhận các phân khu chuyên môn khác nhau (`frontend`, `backend`, `db_security`) và phải phối hợp giải các thử thách kỹ thuật dưới áp lực một đồng hồ đếm ngược chung để mở khóa từng tầng, phá khiên và tiêu diệt Boss cuối.

### 1.1. Bốn trụ cột phối hợp bắt buộc
1. **Bất đối xứng thông tin (*Asymmetric Intel*):**
   - Cột `intel_map` (JSON) trên bảng `challenges` quy định bản đồ phân phối manh mối theo dạng `{ "<target_branch>": "<nội_dung_manh_mối>" }`.
   - Đề bài thuộc nhánh A, nhưng **log lỗi / cấu hình / mảnh mã để giải** được đẩy sang hộp **"📡 Dữ kiện giữ cho đồng đội"** (`held_intel`) của nhánh nhận tương ứng khi ải đó đang ở trạng thái `unlocked`.
   - Trên `Challenge`, thuộc tính `#[Hidden(['correct_answer', 'intel_map'])]` chặn tuyệt đối việc lộ đáp án hoặc toàn bộ `intel_map` qua JSON.
2. **Khóa liên hoàn (*Cross-Unlock Gates*):**
   - Cột `prerequisite_codes` (JSON) quy định các mã ải điều kiện phải đạt `solved` trước khi ải tiếp theo chuyển sang `unlocked` (ví dụ `FE-2` cần `['FE-1', 'BE-1']`; các ải `boss_phase = 1` cần xong toàn bộ ải tầng 2 của các nhánh).
3. **Áp lực thời gian & Hình phạt chung (*Shared Countdown & Penalty*):**
   - Cả đội dùng chung 1 mốc `rooms.ends_at` do server quản lý và trả kèm `server_now` để tránh lệch giờ client.
   - Mỗi lần trả lời sai, server trừ trực tiếp `wrong_penalty_seconds` (`30s`) vào `rooms.ends_at` của **cả đội**, tăng `wrong_attempts`, ghi sự kiện `wrong_penalty`. Khi kết thúc trận (`victory` / `failed`), server lưu `remaining_seconds` vào bảng `rooms` để phục vụ Bảng xếp hạng.
4. **Đấu Boss 2 bước (*Co-op Boss Raid v1*):**
   - **Bước 1 (`boss_phase = 1`) — Phá khiên từng nhánh:** Mỗi nhánh giải 1 thử thách Boss riêng đúng chuyên môn của mình (`BOSS-1FE`, `BOSS-1BE`, `BOSS-1DB` — mỗi ải mang `branch_code` riêng và `boss_phase = 1`) để trừ HP khiên Boss và thu thập mảnh dữ kiện chéo.
   - **Bước 2 (`boss_phase = 2`) — Đòn Kết Liễu Tổng Hợp (`BOSS-FINAL`):** Khi toàn bộ ải `boss_phase = 1` đã giải, `BOSS-FINAL` (`branch_code = 'boss'`, `boss_phase = 2`) mở khóa và `intel_map` phát mỗi nhánh một mảnh ghép riêng. Cả đội ghép đủ các mảnh để nhập flag kết liễu — vì **tổng `boss_damage === boss_max_hp`**, hạ `BOSS-FINAL` đưa `boss_hp` về `0` và chiến thắng (`victory`) ngay lập tức!

### 1.2. Đồng bộ dữ liệu & Thẩm mỹ Giao diện
- **Đồng bộ dữ liệu:** Dùng REST API + **Polling 1 giây/lần bằng `setTimeout` đệ quy** (`GET /api/rooms/{code}/state`) kết hợp với việc mọi thao tác **POST/PATCH trả luôn state mới nhất** giúp giao diện cập nhật tức thì mà không bị chồng request. Mọi xử lý ghi cạnh tranh trong PHP dùng `DB::transaction(...)` + `lockForUpdate()`.
- **Hỗ trợ 2 dạng câu hỏi & gợi ý miễn phí:** Chỉ dùng `mcq` (`options: [{"key":"A","label":"..."}]`) và `text_flag` (hỗ trợ nhiều đáp án đúng cách nhau bởi `|||`); mỗi ải có `hint` miễn phí không trừ thời gian.
- **Phong cách giao diện (*Dark Cyber / War Room*):**
  - Nền tối sâu (`bg-slate-950` / `#070B14`), panel bán trong suốt (`bg-slate-900/80 border-slate-800`), font `font-mono` cho đồng hồ, mã phòng, log và code snippet.
  - Màu nhánh nhất quán: `frontend` (`cyan-400`), `backend` (`violet-400`), `db_security` (`emerald-400`), Boss & cảnh báo `< 3 phút` / `-30s` (`rose-500`).

---

## 2. Nguyên tắc Kiến trúc Tinh gọn (Bắt buộc)

### 2.1. Đơn giản hóa Backend (`server/`)
- **Không tạo tầng trung gian:** Tuyệt đối không tạo `Enums/`, `Factories/`, `Policies/`, `Services/`, `Http/Requests/` hay `Http/Resources/`.
- **Gom logic vào đúng 3 Controllers:**
  - `AuthController` (4 endpoints)
  - `RoomController` (7 endpoints)
  - `GameplayController` (2 endpoints)
- **Không lộ đáp án & manh mối ra Client:** Model `Challenge` khai báo `#[Hidden(['correct_answer', 'intel_map'])]`; API chỉ trả `held_intel` đã lọc đúng `$myMember->branch_code` cho các ải đang `unlocked`.
- **Dùng chuỗi (`string`) thuần** thay PHP Enum.
- **100% MySQL 8.4** cho cả môi trường dev (`hackmate`) lẫn PHPUnit (`hackmate_testing` cấu hình trong `server/phpunit.xml`), không dùng SQLite.

### 2.2. Đơn giản hóa Frontend (`client/`)
- **1 file API duy nhất:** `client/src/api/client.js` chứa Axios instance, interceptor `Authorization: Bearer <token>`, xử lý `401` và các hàm gọi 13 API endpoints.
- **6 trang giao diện trong `client/src/pages/`:** `LoginPage.jsx`, `RegisterPage.jsx`, `HomePage.jsx`, `LobbyPage.jsx`, `ArenaPage.jsx`, `ResultPage.jsx`, kèm `AuthContext.jsx`, `Navbar.jsx`, `ProtectedRoute.jsx`.

---

## 3. Cơ chế Quản lý Hiểu biết Bắt buộc (`docs/FLOW_MAP.md`)

> **Quy tắc Definition of Done của MỌI Phase:**
> Sau khi kết thúc từng Phase (Phase 1 → Phase 4), Executor **bắt buộc** phải cập nhật nối tiếp vào [docs/FLOW_MAP.md](FLOW_MAP.md) với bảng **4 cột** đúng thứ tự:
> `| Thành phần / Nút bấm UI | Hàm gọi API ở Client | Route & Hàm Controller | Bảng Database bị tác động |`
> kèm mục **"Giải thích thiết kế (phục vụ vấn đáp)"** ngay bên dưới.

---

## 4. Tổng quan Lộ trình 4 Phase

```text
Phase 1: Hạ tầng Linux/Windows, 7 bảng nghiệp vụ, 7 Models & Seeders 2 Chiến dịch IT
   └─► Phase 2: 13 API Endpoints trong 3 Controllers + Logic Co-op & Boss 2 bước
          └─► Phase 3: UI Dark Cyber — Auth, Resume active_room, Sảnh Chiến dịch, BXH & Lobby
                 └─► Phase 4: UI Đấu trường Mở khóa, Giải đề Chéo, Đấu Boss 2 bước & Kết quả E2E
```

| Phase | Lớp | Phạm vi chính | Tiêu chí hoàn thành (DoD) |
|---|---|---|---|
| **Phase 1** | Hạ tầng & DB | Vệ sinh file thừa; chuẩn hóa `.gitattributes`, `docker-compose.yml`, `scripts/{mysql.sh, dev.sh, run.mjs}`, `scripts/init-db.sql`, `phpunit.xml` (`hackmate_testing`); 7 migrations + 7 models + 4 seeders (2 chiến dịch 7 & 10 ải, 3 phòng thắng mẫu) | `php artisan migrate:fresh --seed` chạy sạch trên MySQL 8.4; `vendor/bin/pint --dirty` sạch; `php artisan test --compact` pass trên `hackmate_testing`; dump `server/sql/{schema.sql, seed.sql}`; đồng bộ 5 tài liệu & hoàn tất mục Phase 1 trong `docs/FLOW_MAP.md` |
| **Phase 2** | Backend API | Nối `SANCTUM_TOKEN_TTL`; viết **13 endpoints** trong `server/routes/api.php` và **3 Controllers** (`AuthController`, `RoomController`, `GameplayController`) | `php artisan route:list --path=api` đúng 13 endpoints; PHPUnit pass đủ luồng Auth (`active_room`), tạo/vào/rời/bắt đầu phòng, polling ẩn `correct_answer` & `intel_map`, lọc `held_intel`, sai `-30s`, mở khóa liên hoàn, Boss 2 bước về `0 HP`; Pint sạch; cập nhật `docs/FLOW_MAP.md` |
| **Phase 3** | Frontend Sảnh | Dark Cyber theme, `client/src/api/client.js`, `AuthContext`, `Navbar`, `ProtectedRoute`, `LoginPage` (3 nút demo), `RegisterPage`, `HomePage` (chọn chiến dịch, tạo/vào phòng, resume `active_room`, BXH), `LobbyPage` (polling 1s, chọn nhánh, sẵn sàng, rời phòng, bắt đầu) | Test 2–3 tab `fe@`/`be@`/`db@hackmate.vn` tạo → vào → chọn nhánh → bắt đầu đồng loạt sang `/rooms/:code/play`; `npm run lint` & `build` pass; cập nhật `docs/FLOW_MAP.md` |
| **Phase 4** | Frontend Arena | `ArenaPage` (HUD đồng hồ theo `server_now` + cảnh báo `< 3 phút`, bản đồ nhánh 🔒/🔓/✅, modal `mcq`/`text_flag` + `hint` miễn phí, Boss 2 bước, hộp `held_intel`, nhật ký/chat/SOS, polling 1s `setTimeout`), `ResultPage` | Test trọn vòng đời E2E trên 2–3 tab: giải chéo → mở cổng Boss → phá phase 1 → ghép mảnh `BOSS-FINAL` hạ Boss về `0 HP` → trang Kết quả & BXH; `npm run lint` & `build` pass; hoàn thiện `docs/FLOW_MAP.md` |

---

## 5. Chi tiết 13 API Endpoints mục tiêu (Phase 2 — tham chiếu kiến trúc)

| STT | Method & Endpoint | Middleware | Controller @ Method | Chức năng chính |
|---|---|---|---|---|
| 1 | `POST /api/register` | Public | `AuthController@register` | Đăng ký user (`preferred_role` tùy chọn), cấp Sanctum token |
| 2 | `POST /api/login` | Public | `AuthController@login` | Đăng nhập, cấp token + trả `active_room` (nếu đang trong phòng chưa kết thúc) |
| 3 | `POST /api/logout` | `auth:sanctum` | `AuthController@logout` | Thu hồi token hiện tại |
| 4 | `GET /api/me` | `auth:sanctum` | `AuthController@me` | Trả thông tin user hiện tại kèm `active_room` để tự điều hướng khi reload |
| 5 | `GET /api/campaigns` | Public | `RoomController@campaigns` | Danh sách chiến dịch kèm số ải + top phòng `victory` cho Bảng xếp hạng |
| 6 | `POST /api/rooms` | `auth:sanctum` | `RoomController@store` | Tạo phòng (`join_code`, `boss_hp = boss_max_hp`), thêm host vào `room_members`, trả state mới |
| 7 | `POST /api/rooms/join` | `auth:sanctum` | `RoomController@join` | Nhập `join_code` vào phòng `waiting` chưa đầy, trả state mới |
| 8 | `PATCH /api/rooms/{code}/branch` | `auth:sanctum` | `RoomController@updateBranch` | Chọn/đổi `branch_code` (chặn trùng nhánh) và bật/tắt `is_ready`, trả state mới |
| 9 | `POST /api/rooms/{code}/leave` | `auth:sanctum` | `RoomController@leave` | Rời phòng khi đang `waiting` (chuyển quyền host hoặc giải tán nếu trống) |
| 10 | `POST /api/rooms/{code}/start` | `auth:sanctum` | `RoomController@start` | Chủ phòng khởi chạy trận đấu khi đủ người, đủ nhánh & tất cả sẵn sàng; khởi tạo `room_challenge_states` & `ends_at`, trả state mới |
| 11 | `GET /api/rooms/{code}/state` | `auth:sanctum` | `RoomController@state` | Kiểm tra thành viên (`403`), tự chốt `failed` nếu hết giờ, trả `server_now`, `room`, `campaign`, `members`, `my_member`, `challenges` (ẩn `correct_answer` & `intel_map`), `held_intel`, `events` |
| 12 | `POST /api/rooms/{code}/challenges/{challenge}/submit` | `auth:sanctum` | `GameplayController@submit` | Transaction + `lockForUpdate()`: kiểm tra nhánh, chấm `mcq` hoặc `text_flag` (tách `\|\|\|`); sai trừ `wrong_penalty_seconds`; đúng mở khóa liên hoàn, kích hoạt `boss_fight` / trừ `boss_damage`, nâng `boss_phase` 1 → 2, hạ `0 HP` chốt `victory` & `remaining_seconds`, trả state mới |
| 13 | `POST /api/rooms/{code}/signals` | `auth:sanctum` | `GameplayController@signal` | Gửi sự kiện `chat`, `signal_clue` hoặc `sos`, ghi `room_events` và trả state mới |

### 5.1. Quy ước chuyển giao bắt buộc cho Phase 2
1. **Timestamp API chuẩn ISO-8601:** Mọi trường ngày giờ (`server_now`, `started_at`, `ends_at`, `finished_at`, `created_at`) phải trả về theo chuẩn ISO-8601 có offset/UTC để Frontend tính `clockOffset` chính xác, không phụ thuộc múi giờ máy người dùng.
2. **An toàn Mass Assignment:** Giữ `#[Fillable]` tinh gọn trên Model nhưng trong 3 Controllers luôn gán từng field tường minh, tuyệt đối không truyền `$request->all()` vào `Room` hoặc `RoomChallengeState`.
3. **Rule `active_room`, khóa dòng `User` & xử lý `leave`:** Mỗi user chỉ được ở tối đa **1 phòng đang hoạt động** (`waiting`, `playing`, `boss_fight`); khóa dòng `User` bằng `lockForUpdate()` trong `DB::transaction` khi tạo hoặc vào phòng để chặn race condition; luôn chuẩn hóa `join_code = strtoupper(trim($code))`; khi host rời phòng `waiting` (`leave`) thì tự chuyển `host_id` sang thành viên kế tiếp hoặc xóa phòng nếu không còn thành viên nào.

---

## 6. Hướng phát triển v2 (Ngoài phạm vi v1)

Sau khi hoàn thiện v1 ổn định, kiến trúc hiện tại có thể mở rộng tự nhiên lên v2:
1. **Boss Phase 3 — Đòn Kết Liễu Đồng Bộ 15s:** Bổ sung cột `override_pressed_at` trên `room_members` và endpoint `POST /api/rooms/{code}/override` để yêu cầu tất cả thành viên cùng bấm kích hoạt trong cửa sổ 15 giây sau `BOSS-FINAL`.
2. **Real-time WebSocket:** Thay thế polling 1s bằng Laravel Reverb / Echo phát sự kiện thay đổi phòng tức thời khi triển khai trên hạ tầng hỗ trợ WebSocket.
3. **Hồ sơ & Kỹ năng mở rộng:** Bổ sung bảng `skills`, `skill_user`, trang Profile chỉnh sửa kỹ năng và upload avatar.
4. **Dạng đề nâng cao & Admin:** Thêm dạng câu hỏi `code_line` hoặc sandbox thực thi code an toàn, cùng trang quản trị tạo chiến dịch và bộ ải mới từ giao diện.
