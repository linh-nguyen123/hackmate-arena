# HackMate Arena — Bản đồ Luồng chạy UI → API → Controller → Database (Bản Thu Gọn v1.1)

> Tài liệu này được cập nhật nối tiếp **ngay sau khi hoàn thành từng Phase (Phase 1 → Phase 3)** theo quy tắc Definition of Done trong [IMPLEMENTATION.md](IMPLEMENTATION.md).  
> Hiện trạng: **Đã hoàn tất & kiểm thử toàn diện cả 3 Phase — HackMate Arena Bản Thu Gọn v1.1** (MySQL 8.4 5 bảng nghiệp vụ, Laravel 13 với 10 API endpoints trong 3 Controllers, React 19 + Tailwind 4 với 4 trang UI Dark Cyber, Oxlint + Vite build sạch, PHPUnit pass trên `hackmate_testing`, và demo E2E 2 phiên live `fe@hackmate.vn` & `be@hackmate.vn` pass trọn luồng).

---

## Phase 1: Cơ sở dữ liệu (5 bảng), 5 Models & 3 Seeders (Đã hoàn tất)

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

## Phase 2: Backend API (10 Endpoints trong 3 Controllers) (Đã hoàn tất)

| Thành phần / Nút bấm UI | Hàm gọi API ở Client | Route & Hàm Controller | Bảng Database bị tác động |
|---|---|---|---|
| `RegisterPage`: Form đăng ký tài khoản *(chờ nối ở Phase 3)* | `register()` *(chờ nối ở Phase 3)* | `POST /api/register` → `AuthController@register` | `users` (tạo mới user), `personal_access_tokens` (cấp Bearer token) |
| `LoginPage`: Form đăng nhập & 2 nút demo *(chờ nối ở Phase 3)* | `login()` *(chờ nối ở Phase 3)* | `POST /api/login` → `AuthController@login` | `users` (đọc kiểm tra `Hash::check`), `personal_access_tokens` (tạo token) |
| `Navbar`: Nút Đăng xuất *(chờ nối ở Phase 3)* | `logout()` *(chờ nối ở Phase 3)* | `POST /api/logout` (`auth:sanctum`) → `AuthController@logout` | `personal_access_tokens` (xóa token hiện tại) |
| `AuthContext`: Khôi phục phiên khi reload *(chờ nối ở Phase 3)* | `getMe()` *(chờ nối ở Phase 3)* | `GET /api/me` (`auth:sanctum`) → `AuthController@me` | `personal_access_tokens`, `users` (đọc user hiện tại) |
| `HomePage`: Bảng xếp hạng đội thắng *(chờ nối ở Phase 3)* | `getLeaderboard()` *(chờ nối ở Phase 3)* | `GET /api/leaderboard` → `RoomController@leaderboard` | `rooms` (`status = 'victory'`, dùng composite index), `room_members`, `users` |
| `HomePage`: Form Tạo phòng mới *(chờ nối ở Phase 3)* | `createRoom()` *(chờ nối ở Phase 3)* | `POST /api/rooms` (`auth:sanctum`) → `RoomController@store` | `rooms` (`waiting`, `boss_hp = 100`), `room_members` (gán Host = `frontend`) |
| `HomePage`: Form Nhập mã vào phòng *(chờ nối ở Phase 3)* | `joinRoom()` *(chờ nối ở Phase 3)* | `POST /api/rooms/join` (`auth:sanctum`) → `RoomController@join` | `rooms` (`lockForUpdate`), `room_members` (tự gán nhánh `backend`, idempotent) |
| `RoomPage` (`waiting`): Nút Bắt đầu trận đấu *(chờ nối ở Phase 3)* | `startRoom()` *(chờ nối ở Phase 3)* | `POST /api/rooms/{code}/start` (`auth:sanctum`) → `RoomController@start` | `rooms` (`playing`, `started_at`, `ends_at = +600s`), `challenges` (đọc 3 ải), `room_challenge_states` (`FE-1`/`BE-1` `unlocked`, `BOSS-FINAL` `locked`) |
| `RoomPage`: Polling 2s đồng bộ sảnh & đấu trường *(chờ nối ở Phase 3)* | `getRoomState()` *(chờ nối ở Phase 3)* | `GET /api/rooms/{code}/state` (`auth:sanctum`) → `RoomController@state` | `rooms` (chốt `failed` nếu hết giờ), `room_members`, `room_challenge_states`, `challenges`, `users` |
| `RoomPage` (`playing`): Nút Gửi đáp án ải / Boss *(chờ nối ở Phase 3)* | `submitChallenge()` *(chờ nối ở Phase 3)* | `POST /api/rooms/{code}/challenges/{challenge}/submit` (`auth:sanctum`) → `GameplayController@submit` | `rooms` (`wrong_attempts`, trừ `-30s` `ends_at`, hoặc `boss_hp = 0` & `victory`/`failed`), `room_challenge_states` (`attempts`, `solved`, mở `unlocked` theo `prerequisite_codes`), `room_members`, `challenges` |

**Giải thích thiết kế (phục vụ vấn đáp):**
1. **Kiến trúc tinh gọn 3 Controllers — 10 endpoints:** Validate trực tiếp bằng `$request->validate(...)` trong Controller, gán tường minh từng thuộc tính trên Model (tuyệt đối không dùng `$request->all()`), đặt 4 hằng số kịch bản trên Model `Room` (`REQUIRED_PLAYERS = 2`, `TIME_LIMIT_SECONDS = 600`, `WRONG_PENALTY_SECONDS = 30`, `BOSS_MAX_HP = 100`) mà không sinh thêm `Enums/`, `Factories/`, `Policies/`, `Services/`, `Http/Requests/` hay `Http/Resources/`.
2. **Sanctum Bearer Token & CORS chuẩn SPA:** `server/config/sanctum.php` đọc `SANCTUM_TOKEN_TTL` (mặc định `10080` phút = 7 ngày); `server/config/cors.php` tắt `supports_credentials` (`false`) vì xác thực bằng header `Authorization: Bearer <token>` và giới hạn `allowed_origins` theo `CLIENT_URL` / `localhost:5173` / `127.0.0.1:5173`. `login` trả `422` khi sai email/mật khẩu để tránh nhầm với `401` hết phiên token.
3. **Chống race condition bằng `DB::transaction` + `lockForUpdate()`:** Các thao tác ghi cạnh tranh (`join`, `start`, `submit` và chốt hết giờ tại `state`) đều bọc transaction kèm khóa bi quan dòng `rooms` (và `room_challenge_states`), ngăn triệt để lỗi lọt 3 người vào phòng 2 chỗ, trừ trùng phạt `-30s` hoặc nộp trùng ải đã giải.
4. **Chống gian lận F12 & Bất đối xứng thông tin (`held_intel`):** `RoomController::buildRoomStatePayload()` xây JSON trả về tường minh (kết hợp `#[Hidden]` trên Model `Challenge`) để không bao giờ lộ `correct_answer` và `intel_map`; server lọc duy nhất các ải đang `unlocked` mà `intel_map` có key khớp `branch_code` của người gọi để đưa vào `held_intel`.
5. **Chống IDOR, sai nhánh & đồng bộ đồng hồ server:** `state` và `submit` chặn người ngoài phòng (`403`), `start` chỉ cho Host (`403`), `submit` chỉ cho phép đúng nhánh (`boss` cho cả 2, `frontend`/`backend` đúng chủ sở hữu — `403` nếu giải hộ), chuẩn hóa `join_code = strtoupper(trim($code))`, tự chốt `failed` (`remaining_seconds = 0`) khi `now()->gte($room->ends_at)`, và trả thẳng số nguyên `remaining_seconds` cho client.

---

## Phase 3: Giao diện Dark Cyber (4 trang) & Kịch bản Demo 2 Tab (Đã hoàn tất)

| Thành phần / Nút bấm UI | Hàm gọi API ở Client | Route & Hàm Controller | Bảng Database bị tác động |
|---|---|---|---|
| `RegisterPage`: Form đăng ký (`name`, `email`, `password`, `password_confirmation`) → nút **Đăng ký** | `register()` trong `client/src/api/client.js` (qua `AuthContext.register()`) | `POST /api/register` → `AuthController@register` | `users` (tạo mới), `personal_access_tokens` (cấp Bearer token) |
| `LoginPage`: Form đăng nhập & 2 nút **Demo Frontend (`fe@`) / Demo Backend (`be@`)** | `login()` trong `client/src/api/client.js` (qua `AuthContext.login()`) | `POST /api/login` → `AuthController@login` | `users` (đọc kiểm tra `Hash::check`), `personal_access_tokens` (tạo token) |
| `Navbar`: Nút **Đăng xuất** | `logout()` trong `client/src/api/client.js` (qua `AuthContext.logout()`) | `POST /api/logout` (`auth:sanctum`) → `AuthController@logout` | `personal_access_tokens` (thu hồi token hiện tại) |
| `AuthContext` + `ProtectedRoute`: Khôi phục phiên khi reload/mở app | `getMe()` trong `client/src/api/client.js` | `GET /api/me` (`auth:sanctum`) → `AuthController@me` | `personal_access_tokens`, `users` (đọc user hiện tại) |
| `HomePage`: Bảng xếp hạng đội thắng & nút **Làm mới BXH** | `getLeaderboard()` trong `client/src/api/client.js` | `GET /api/leaderboard` → `RoomController@leaderboard` | `rooms` (`status = 'victory'`), `room_members`, `users` |
| `HomePage`: Form **Tạo phòng mới** (`team_name`) → nút **Tạo phòng & Nhận mã mời** | `createRoom()` trong `client/src/api/client.js` | `POST /api/rooms` (`auth:sanctum`) → `RoomController@store` | `rooms` (`waiting`, `boss_hp = 100`), `room_members` (gán Host = `frontend`) |
| `HomePage`: Form **Tham gia phòng** (`join_code`) → nút **Vào phòng tác chiến** | `joinRoom()` trong `client/src/api/client.js` | `POST /api/rooms/join` (`auth:sanctum`) → `RoomController@join` | `rooms` (`lockForUpdate`), `room_members` (tự gán nhánh `backend`) |
| `RoomPage` (`waiting`): Nút **Bắt đầu Operation Firewall** (chỉ Host khi đủ 2/2) | `startRoom()` trong `client/src/api/client.js` | `POST /api/rooms/{code}/start` (`auth:sanctum`) → `RoomController@start` | `rooms` (`playing`, `started_at`, `ends_at`), `challenges`, `room_challenge_states` |
| `RoomPage`: Polling 2s bằng `setTimeout` đệ quy (tự dừng khi `victory`/`failed` hoặc `403`/`404`) | `getRoomState()` trong `client/src/api/client.js` | `GET /api/rooms/{code}/state` (`auth:sanctum`) → `RoomController@state` | `rooms` (chốt `failed` nếu hết giờ), `room_members`, `room_challenge_states`, `challenges`, `users` |
| `RoomPage` (`playing`): Modal giải `mcq` / `text_flag` + `hint` miễn phí → nút **Gửi đáp án** (ải nhánh hoặc `BOSS-FINAL`) | `submitChallenge()` trong `client/src/api/client.js` | `POST /api/rooms/{code}/challenges/{challenge}/submit` (`auth:sanctum`) → `GameplayController@submit` | `rooms` (`wrong_attempts`, `-30s` `ends_at`, hoặc `boss_hp = 0` & `victory`), `room_challenge_states` (`attempts`, `solved`, mở khóa liên hoàn), `room_members`, `challenges` |

**Kịch bản demo thuyết trình (~1–2 phút với 2 tab trình duyệt):**
1. Mở 2 cửa sổ/origin tách `localStorage` (hoặc 1 tab thường + 1 tab Ẩn danh): Tab 1 bấm nút **`DEMO FRONTEND` (`fe@hackmate.vn`)**, Tab 2 bấm nút **`DEMO BACKEND` (`be@hackmate.vn`)**.
2. Tab 1 tạo phòng trên `HomePage` → nhận `join_code`, tự vào `RoomPage` (`waiting`, nhánh `Frontend`).
3. Tab 2 nhập `join_code` → vào chung `RoomPage` (`waiting`, nhánh `Backend`); Tab 1 thấy đủ `2/2` thành viên và bấm **Bắt đầu Operation Firewall**.
4. Cả 2 tab tự chuyển sang đấu trường `playing`: thử nộp sai 1 lần để trình diễn **trừ `-30s` đồng loạt** trên cả 2 tab, sau đó trao đổi dữ kiện từ hộp **"Dữ kiện giữ cho đồng đội"** (`held_intel`) để giải xong `FE-1` và `BE-1`.
5. `BOSS-FINAL` tự mở khóa (`unlocked`), khung Boss `Gatekeeper Phantom` (`100 / 100 HP`) hiện lên: mỗi tab thấy 1 mảnh mã (`CYBER404` / `LOCK84`), ghép lại nhập `KILL-CYBER404-LOCK84` → Boss giảm `100 → 0 HP`, cả 2 tab chuyển sang màn hình **Kết quả chiến thắng** và đội mới xuất hiện trên **Bảng xếp hạng** tại `HomePage`.

**Giải thích thiết kế (phục vụ vấn đáp):**
1. **1 file API duy nhất (`client/src/api/client.js`) khớp trực tiếp manh mối `BE-1`:** Tập trung toàn bộ cấu hình Axios, 10 hàm gọi API và 2 interceptor vào 1 file; request interceptor đọc `localStorage.getItem('token')` gắn `Authorization: Bearer ${token}` trùng khớp hoàn toàn đoạn mã manh mối của ải `BE-1`.
2. **Xử lý `401` bằng CustomEvent tránh reload loop:** Response interceptor khi gặp HTTP `401` chỉ xóa `token` và phát sự kiện `hackmate:unauthorized` để `AuthContext` reset state về `/login`, không gọi `window.location.reload()` nên không gây vòng lặp tải lại trang và không xung đột với lỗi đăng nhập sai (`422`).
3. **Polling 2s bằng `setTimeout` đệ quy chống chồng request:** Thay vì `setInterval` dễ dồn request nếu mạng chậm, `RoomPage` hẹn nhịp poll kế tiếp (`2000ms`) sau khi request trước hoàn tất, dọn sạch qua cờ `cancelled` + `clearTimeout` khi rời phòng, và tự dừng hẳn khi phòng vào `victory`, `failed` hoặc lỗi `403`/`404`.
4. **Đồng hồ mượt từ `remaining_seconds` không lệch giờ máy client:** Mỗi lần nhận payload từ `GET`/`POST`, `displaySeconds` đồng bộ trực tiếp theo số nguyên `room.remaining_seconds` của server; ở giữa các nhịp poll 2s, `setInterval` 1s giảm dần từng giây và theo dõi `wrong_attempts` tăng lên để kích hoạt hiệu ứng nháy đỏ `-30s` đồng bộ trên cả 2 màn hình.
5. **Modal giải đề neo theo `selectedChallengeId` tránh stale state:** Modal không lưu bản sao object `challenge` tách rời mà truy xuất trực tiếp từ `roomState.challenges` khi phòng còn `playing` và ải vẫn `unlocked`, nên tự động đóng ngay nếu đồng đội vừa kết liễu Boss trước hoặc hết giờ.
