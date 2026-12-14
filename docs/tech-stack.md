# Tech stack — HackMate Arena (Bản Thu Gọn v1.1)

Web game thi đấu Hackathon theo mô hình **Co-op Escape Room & Boss Raid** cho **2 người chơi** — đồ án môn Web Development.  
Trạng thái: **Bản Thu Gọn v1.1 (5 bảng nghiệp vụ, 3 ải cố định, 10 API trong 3 Controllers, 4 trang UI, hỗ trợ song song Linux Docker & Windows Laragon)**.

## 1. Quyết định đã chốt

| Hạng mục | Quyết định | Phiên bản / Cấu hình |
|---|---|---|
| Backend | **Laravel** trong `server/` (kiến trúc tinh gọn **3 Controllers — 10 API**, không tạo `Enums/`, `Factories/`, `Policies/`, `Services/`, `Http/Requests/`, `Http/Resources/`) | Laravel **13**, PHP **8.3+** (`pdo_mysql`) |
| Database | **MySQL 8.4** cho cả dev (`hackmate`) lẫn PHPUnit (`hackmate_testing`), không dùng SQLite (**5 bảng nghiệp vụ**) | MySQL **8.4** |
| Hạ tầng đa nền tảng | **Linux/macOS:** `docker-compose.yml` (`mysql:8.4`) + `scripts/{mysql.sh, dev.sh}`<br>**Windows:** Laragon + `scripts/{mysql.ps1, dev.ps1}`<br>**Điều phối chung:** `scripts/run.mjs` qua `npm run dev` / `db:start` / `db:stop` / `db:status` | Docker Compose / Laragon |
| Truy cập DB | Eloquent + `DB::transaction` / `lockForUpdate()`; schema quản lý qua migrations, dump ra `server/sql/{schema.sql, seed.sql}` | — |
| Đồng bộ Co-op | **Polling 2 giây** bằng `setTimeout` đệ quy (`GET /api/rooms/{code}/state`) tại duy nhất `RoomPage` + các request **POST trả state mới** + server trả thẳng số nguyên `remaining_seconds` | — |
| Xác thực | **Laravel Sanctum** personal access token (`Authorization: Bearer <token>`, lưu `localStorage`) | Sanctum **4** |
| Frontend | **React + Vite + React Router** trong `client/` (**4 trang**) | React 19, Vite 8 |
| CSS/UI | **Tailwind CSS 4** (`@tailwindcss/vite`) + `lucide-react`, chủ đề **Dark Cyber / War Room** | Tailwind 4 |
| Gọi API | **axios** (1 file `client/src/api/client.js`, interceptor gắn token, xử lý `401`) | — |
| Kiểm thử | PHPUnit chạy trên **MySQL `hackmate_testing`** (`server/phpunit.xml`) + Laravel Pint + Oxlint / Vite build | PHPUnit 12 |

## 2. Phạm vi chức năng (v1.1)

- **Auth:** Đăng ký / đăng nhập / đăng xuất / lấy thông tin user (`/api/me`). Trang đăng nhập có sẵn 2 nút điền nhanh tài khoản demo (`fe@hackmate.vn`, `be@hackmate.vn`).
- **Trang chủ & Bảng xếp hạng (`HomePage`):** Nhập tên đội tạo phòng mới (sinh `join_code`), nhập mã tham gia phòng đang chờ, xem bảng xếp hạng top đội chiến thắng (`ORDER BY remaining_seconds DESC, wrong_attempts ASC`).
- **Trang Phòng chơi hợp nhất (`RoomPage` — `/rooms/:code`, 4 trạng thái):**
  - `waiting` (**Sảnh chờ**): Tự động gán nhánh (`Host = frontend`, người vào sau = `backend`), hiển thị mã mời + danh sách 2 thành viên, đủ 2 người là Host bấm **Bắt đầu**.
  - `playing` (**Đấu trường 3 ải**): Đồng hồ đếm ngược chung (`600s`, sai `-30s`), bản đồ 3 ải (`FE-1`, `BE-1` → `BOSS-FINAL`), modal giải đề `mcq` / `text_flag` + `hint` miễn phí, hộp **"Dữ kiện giữ cho đồng đội"** (`held_intel` lọc riêng cho từng nhánh), khung Boss `Gatekeeper Phantom` (`100 HP → 0 HP`) bật lên khi `BOSS-FINAL` mở khóa.
  - `victory` / `failed` (**Kết quả tích hợp**): Hiển thị ngay thành tích (thời gian còn lại, số lần sai, người giải từng ải) và nút về Trang chủ / BXH.

## 3. Cấu trúc thư mục

```text
hackathon-platform/
├─ server/                        # Laravel 13 (API)
│  ├─ app/Models                  # 5 Models: User, Challenge, Room, RoomMember, RoomChallengeState
│  ├─ app/Http/Controllers        # 3 Controllers (Phase 2): AuthController, RoomController, GameplayController
│  ├─ routes/api.php              # 10 API endpoints (Phase 2)
│  ├─ database/migrations         # 5 bảng nghiệp vụ + bảng hệ thống Laravel/Sanctum
│  ├─ database/seeders            # UserSeeder, ChallengeSeeder, RoomSeeder, DatabaseSeeder
│  ├─ sql/{schema.sql, seed.sql}  # dump MySQL 8.4
│  └─ phpunit.xml                 # cấu hình DB_DATABASE=hackmate_testing (MySQL)
├─ client/                        # React + Vite (Dark Cyber UI, 4 trang)
│  └─ src/
│     ├─ api/client.js            # Axios client & hàm gọi 10 API
│     ├─ context/AuthContext.jsx
│     ├─ components/              # Navbar.jsx, ProtectedRoute.jsx
│     └─ pages/                   # LoginPage, RegisterPage, HomePage, RoomPage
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

`server/.env` (tạo từ `server/.env.example`, sau đó chạy `php artisan key:generate`):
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

`client/.env` (tạo từ `client/.env.example`):
```dotenv
VITE_API_URL=http://localhost:5000/api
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

## 5. Hướng phát triển v2 (Mở rộng sau môn học)

- **Đa chiến dịch & 3 người (`campaigns`):** Bổ sung bảng `campaigns` hỗ trợ nhiều kịch bản, độ khó và nhánh thứ 3 (`db_security`).
- **Nhật ký & Chat live (`room_events` / WebSocket):** Thêm chat nhanh, `SOS`, log sự kiện và nâng cấp từ polling 2s sang Laravel Reverb.
- **Lobby & Boss nâng cao:** Chọn nhánh tự do ở sảnh, `is_ready`, `active_room` auto-resume và Boss nhiều giai đoạn (`boss_phase` 1 & 2).

## 6. Lộ trình 3 Phase

1. ✅ **Phase 1:** Refactor xuống **5 bảng nghiệp vụ**, **5 Models**, **3 Seeders** (4 users, 3 ải IT, 2 phòng thắng mẫu), dump `server/sql/{schema.sql, seed.sql}` & PHPUnit trên `hackmate_testing`.
2. ✅ **Phase 2:** **10 API endpoints** trong 3 Controllers (`AuthController`, `RoomController`, `GameplayController`) + PHPUnit kiểm chứng trên `hackmate_testing`.
3. ✅ **Phase 3:** Giao diện Dark Cyber **4 trang** (`LoginPage`, `RegisterPage`, `HomePage`, `RoomPage`) & kiểm thử E2E 2 tab (`fe@` & `be@hackmate.vn`).
