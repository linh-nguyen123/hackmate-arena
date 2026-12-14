# Tech stack — HackMate Arena (Bản Tinh gọn v1)

Web game thi đấu Hackathon theo mô hình **Co-op Escape Room & Boss Raid** chủ đề công nghệ/IT — đồ án môn Web Development.  
Trạng thái: **kiến trúc tinh gọn v1 (7 bảng, 13 API trong 3 Controllers, 6 trang UI, hỗ trợ song song Linux Docker & Windows Laragon)**.

## 1. Quyết định đã chốt

| Hạng mục | Quyết định | Phiên bản / Cấu hình |
|---|---|---|
| Backend | **Laravel** trong `server/` (kiến trúc tinh gọn **3 Controllers**, không tạo `Enums/`, `Factories/`, `Policies/`, `Services/`, `Http/Requests/`, `Http/Resources/`) | Laravel **13**, PHP **8.3+** (`pdo_mysql`) |
| Database | **MySQL 8.4** cho cả dev (`hackmate`) lẫn PHPUnit (`hackmate_testing`), không dùng SQLite | MySQL **8.4** |
| Hạ tầng đa nền tảng | **Linux/macOS:** `docker-compose.yml` (`mysql:8.4`) + `scripts/{mysql.sh, dev.sh}`<br>**Windows:** Laragon + `scripts/{mysql.ps1, dev.ps1}`<br>**Điều phối chung:** `scripts/run.mjs` qua `npm run dev` / `db:start` / `db:stop` / `db:status` | Docker Compose / Laragon |
| Truy cập DB | Eloquent + `DB::transaction` / `lockForUpdate()`; schema quản lý qua migrations, dump ra `server/sql/{schema.sql, seed.sql}` | — |
| Đồng bộ Co-op | **Polling 1 giây** bằng `setTimeout` đệ quy (`GET /api/rooms/{code}/state`) + các request **POST/PATCH trả state mới** + đồng bộ đồng hồ theo `server_now` | — |
| Xác thực | **Laravel Sanctum** personal access token (`Authorization: Bearer <token>`, lưu `localStorage`) + `active_room` trên `/api/me` | Sanctum **4** |
| Frontend | **React + Vite + React Router** trong `client/` (**6 trang**) | React 19, Vite 8 |
| CSS/UI | **Tailwind CSS 4** (`@tailwindcss/vite`) + `lucide-react`, chủ đề **Dark Cyber / War Room** | Tailwind 4 |
| Gọi API | **axios** (1 file `client/src/api/client.js`, interceptor gắn token, xử lý `401`) | — |
| Kiểm thử | PHPUnit chạy trên **MySQL `hackmate_testing`** (`server/phpunit.xml`) + Laravel Pint + Oxlint / Vite build | PHPUnit 12 |

## 2. Phạm vi chức năng (v1)

- **Auth & Tự động khôi phục phiên (`active_room`):** Đăng ký / đăng nhập / đăng xuất; `/api/me` và `/api/login` trả kèm `active_room` để tự đưa người chơi quay lại Lobby/Arena khi tải lại trang.
- **Sảnh Chiến dịch & Bảng xếp hạng:** Xem 2 chiến dịch IT (2 người & 3 người), tạo phòng (`join_code`), nhập mã tham gia phòng, xem bảng xếp hạng các đội chiến thắng (xếp theo `remaining_seconds` & `wrong_attempts`).
- **Sảnh Lập đội (Lobby):** Chọn nhánh độc lập (`frontend`, `backend`, `db_security` — cưỡng chế duy nhất bằng `UNIQUE(room_id, branch_code)`), bật/tắt sẵn sàng, rời phòng khi đang chờ, chủ phòng khởi chạy trận đấu.
- **Đấu trường Phối hợp (Arena):**
  - Đồng hồ đếm ngược chung đồng bộ theo `server_now`, trả lời sai trừ `wrong_penalty_seconds` (`30s`) của cả đội.
  - Bản đồ phân nhánh với khóa liên hoàn (`prerequisite_codes`) và bất đối xứng thông tin (`intel_map` → `held_intel` lọc riêng cho từng nhánh).
  - 2 dạng câu hỏi `mcq` và `text_flag` (hỗ trợ nhiều đáp án cách nhau bởi `|||`), kèm gợi ý `hint` miễn phí.
  - Hộp truyền tin & Nhật ký đội (`signal_clue`, `chat`, `sos`).
- **Đấu Boss 2 bước & Kết quả:** Phá khiên theo nhánh ở `boss_phase = 1` → hợp lực giải `BOSS-FINAL` (`boss_phase = 2`, nhận mảnh ghép cho từng nhánh qua `intel_map`), tổng `boss_damage === boss_max_hp` nên hạ xong `BOSS-FINAL` đưa `boss_hp` về `0` và thắng ngay → màn hình Kết quả.

## 3. Cấu trúc thư mục

```text
hackathon-platform/
├─ server/                        # Laravel 13 (API)
│  ├─ app/Models                  # 7 Models: User, Campaign, Challenge, Room, RoomMember, RoomChallengeState, RoomEvent
│  ├─ app/Http/Controllers        # 3 Controllers (Phase 2): AuthController, RoomController, GameplayController
│  ├─ routes/api.php              # 13 API endpoints (Phase 2)
│  ├─ database/migrations         # 7 bảng nghiệp vụ + bảng hệ thống Laravel/Sanctum
│  ├─ database/seeders            # UserSeeder, CampaignSeeder, RoomSeeder, DatabaseSeeder
│  ├─ sql/{schema.sql, seed.sql}  # dump MySQL 8.4
│  └─ phpunit.xml                 # cấu hình DB_DATABASE=hackmate_testing (MySQL)
├─ client/                        # React + Vite (Dark Cyber UI, 6 trang)
│  └─ src/
│     ├─ api/client.js            # Axios client & hàm gọi 13 API
│     ├─ context/AuthContext.jsx
│     ├─ components/              # Navbar.jsx, ProtectedRoute.jsx
│     └─ pages/                   # LoginPage, RegisterPage, HomePage, LobbyPage, ArenaPage, ResultPage
├─ docs/                          # IMPLEMENTATION.md, ERD.md, FLOW_MAP.md, tech-stack.md
├─ scripts/
│  ├─ run.mjs                     # tự chọn .ps1 (Windows) hoặc .sh (Linux/macOS)
│  ├─ mysql.sh / dev.sh           # script Linux/macOS dùng Docker MySQL 8.4
│  ├─ mysql.ps1 / dev.ps1         # script Windows dùng Laragon
│  └─ init-db.sql                 # tạo 2 DB hackmate & hackmate_testing + cấp quyền user hackmate
├─ docker-compose.yml             # MySQL 8.4 ở 127.0.0.1:3306
└─ package.json                   # npm run dev / db:start / db:stop / db:status
```

## 4. Cấu hình môi trường & Lệnh chạy

`server/.env`:
```dotenv
APP_NAME=HackMate
APP_URL=http://localhost:5000
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=hackmate
DB_USERNAME=hackmate
DB_PASSWORD=hackmate123
CLIENT_URL=http://localhost:5173
SANCTUM_TOKEN_TTL=10080
```

`server/phpunit.xml`: dùng `DB_CONNECTION=mysql`, `DB_HOST=127.0.0.1`, `DB_PORT=3306`, `DB_DATABASE=hackmate_testing`, `DB_USERNAME=hackmate`, `DB_PASSWORD=hackmate123`.

```bash
# Chạy toàn bộ (MySQL + Laravel :5000 + Vite :5173) trên cả Linux và Windows
npm run dev

# Quản lý riêng MySQL
npm run db:start
npm run db:stop
npm run db:status

# Migrate, seed và chạy PHPUnit
cd server
php artisan migrate:fresh --seed
php artisan test --compact
```

## 5. Hướng phát triển v2

- **Boss Phase 3 (Synchronized Override):** Thêm `override_pressed_at` vào `room_members` và API kích hoạt đồng bộ 15s sau `BOSS-FINAL`.
- **WebSocket / Laravel Reverb:** Nâng cấp từ polling 1s sang push real-time.
- **Hồ sơ & Kỹ năng:** Bổ sung `skills`, `skill_user`, upload avatar, thêm dạng câu hỏi `code_line` và giao diện Admin tạo chiến dịch.

## 6. Lộ trình 4 Phase

1. ✅ **Phase 1:** Hạ tầng cross-platform, 7 bảng nghiệp vụ, 7 Models, Seeders (2 chiến dịch IT + 3 phòng thắng mẫu), `server/sql/{schema.sql, seed.sql}`, đồng bộ 5 tài liệu & cập nhật [docs/FLOW_MAP.md](FLOW_MAP.md).
2. ⏳ **Phase 2:** 13 API endpoints trong 3 Controllers + PHPUnit kiểm chứng trên `hackmate_testing`.
3. ⏳ **Phase 3:** Giao diện Dark Cyber cho Auth, Resume `active_room`, Sảnh Chiến dịch, Bảng xếp hạng & Lobby.
4. ⏳ **Phase 4:** Giao diện Đấu trường Mở khóa, Hộp Manh mối đồng đội, Đấu Boss 2 bước, Màn hình Kết quả & kiểm thử E2E nhiều tab.
