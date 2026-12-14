# HackMate Arena — Operation Firewall

> **Co-op 2-Player Hackathon Escape Room & Boss Raid Web Game (Bản Thu Gọn v1.1)**

![Laravel](https://img.shields.io/badge/Laravel-13-FF2D20?style=flat-square&logo=laravel&logoColor=white)
![PHP](https://img.shields.io/badge/PHP-8.3%2B-777BB4?style=flat-square&logo=php&logoColor=white)
![React](https://img.shields.io/badge/React-19-61DAFB?style=flat-square&logo=react&logoColor=black)
![Tailwind CSS](https://img.shields.io/badge/Tailwind_CSS-4-06B6D4?style=flat-square&logo=tailwindcss&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-8.4-4479A1?style=flat-square&logo=mysql&logoColor=white)
![Status](https://img.shields.io/badge/Version-v1.1_Ready-10B981?style=flat-square)

**HackMate Arena** là web game thi đấu Hackathon theo mô hình **Escape Room & Boss Raid hợp tác 2 người chơi** (nhánh **Frontend** & **Backend**). Trong bối cảnh *Operation Firewall*, hai thành viên phải trao đổi dữ kiện chéo dưới áp lực **đồng hồ đếm ngược chung 10 phút** để mở khóa tầng bảo mật liên hoàn và hạ gục Boss **Gatekeeper Phantom**.

---

## Mục lục

- [Cơ chế Gameplay nổi bật](#cơ-chế-gameplay-nổi-bật)
- [Kiến trúc & Công nghệ](#kiến-trúc--công-nghệ)
- [Cấu trúc dự án](#cấu-trúc-dự-án)
- [Cài đặt & Chạy dự án](#cài-đặt--chạy-dự-án)
- [Tài khoản Demo & Kịch bản 2 Tab](#tài-khoản-demo--kịch-bản-2-tab)
- [Tóm tắt 10 API Endpoints](#tóm-tắt-10-api-endpoints)
- [Kiểm thử & Chất lượng mã nguồn](#kiểm-thử--chất-lượng-mã-nguồn)
- [Tài liệu kỹ thuật & Tiến độ](#tài-liệu-kỹ-thuật--tiến-độ)

---

## Cơ chế Gameplay nổi bật

1. **Bất đối xứng thông tin (*Asymmetric Intel*):**
   Đề bài của nhánh A chỉ có thể giải bằng manh mối (`intel_map`) hiển thị trong hộp **"Dữ kiện giữ cho đồng đội"** (`held_intel`) trên màn hình của nhánh B. Model `Challenge` áp dụng `#[Hidden(['correct_answer', 'intel_map'])]` để chặn tuyệt đối việc soi đáp án qua DevTools / Network.
2. **Khóa liên hoàn (*Cross-Unlock Gate*):**
   Cột `prerequisite_codes` khóa `BOSS-FINAL` (`["FE-1", "BE-1"]`). Boss chỉ tự động mở khóa (`unlocked`) khi cả 2 ải nhánh **Frontend (`FE-1`)** và **Backend (`BE-1`)** đều đã giải xong (`solved`).
3. **Đồng hồ đếm ngược chung & Phạt `-30s`:**
   Cả đội dùng chung mốc `rooms.ends_at` (`600s`). Trả lời sai trừ thẳng `30s` của cả đội và tăng `wrong_attempts`; backend tính và trả thẳng số nguyên `remaining_seconds` để giao diện 2 người không bị lệch giờ thiết bị.
4. **Đấu Boss 1 bước (*Final Co-op Override*):**
   Khi `BOSS-FINAL` mở khóa, khung Boss **Gatekeeper Phantom (`100 HP`)** kích hoạt: `intel_map` phát mảnh ghép riêng cho Frontend và Backend để ghép mã kết liễu, hạ `boss_hp` về `0` và ghi danh lên Bảng xếp hạng (`ORDER BY remaining_seconds DESC, wrong_attempts ASC`).

---

## Kiến trúc & Công nghệ

```mermaid
flowchart LR
    UI["React 19 SPA (4 trang Dark Cyber)"] -->|"Axios + Bearer Token + Polling 2s"| API["Laravel 13 API (3 Controllers / 10 Endpoints)"]
    API -->|"DB::transaction + lockForUpdate()"| DB["MySQL 8.4 (5 bảng nghiệp vụ)"]
```

| Lớp | Công nghệ & Quy mô |
|---|---|
| **Backend** | Laravel 13 (PHP 8.3+), Sanctum 4 (Bearer Token), **3 Controllers / 10 API endpoints**, chống race condition bằng `DB::transaction` + `lockForUpdate()` |
| **Database** | MySQL 8.4 — **5 bảng nghiệp vụ** (`users`, `challenges`, `rooms`, `room_members`, `room_challenge_states`), tách riêng DB dev `hackmate` và DB test `hackmate_testing` |
| **Frontend** | React 19 + Vite 8 + React Router 7 + Axios (1 file `client/src/api/client.js`, 4 trang giao diện *Dark Cyber / War Room*) |
| **Giao diện** | Tailwind CSS 4 + `lucide-react` (bảng màu phân nhánh: Frontend `cyan-400`, Backend `violet-400`, Boss/Cảnh báo `rose-500`, Hoàn thành `emerald-400`) |
| **Đa nền tảng** | Hỗ trợ song song **Linux/macOS** (Docker Compose `mysql:8.4` + `scripts/*.sh`) và **Windows** (Laragon MySQL 8.4 + `scripts/*.ps1`) qua `scripts/run.mjs` |
| **Kiểm thử** | PHPUnit 12 (chạy trên MySQL thật `hackmate_testing`), Laravel Pint, Oxlint, Vite build |

---

## Cấu trúc dự án

```text
hackmate-arena/
├─ server/                        # Laravel 13 API
│  ├─ app/Models/                 # 5 Models: User, Challenge, Room, RoomMember, RoomChallengeState
│  ├─ app/Http/Controllers/       # 3 Controllers: AuthController, RoomController, GameplayController
│  ├─ routes/api.php              # 10 API endpoints
│  ├─ config/                     # cors.php, sanctum.php (SANCTUM_TOKEN_TTL)
│  ├─ database/
│  │  ├─ migrations/              # 5 bảng nghiệp vụ + bảng hệ thống Laravel/Sanctum
│  │  └─ seeders/                 # UserSeeder, ChallengeSeeder, RoomSeeder, DatabaseSeeder
│  ├─ sql/                        # schema.sql, seed.sql (MySQL 8.4 dump)
│  └─ tests/                      # Phase 1 & Phase 2 PHPUnit suite (37 tests)
├─ client/                        # React 19 + Vite SPA (4 trang Dark Cyber)
│  └─ src/
│     ├─ api/client.js            # Axios instance, Bearer interceptor, xử lý 401 & 10 hàm API
│     ├─ context/AuthContext.jsx  # Quản lý phiên đăng nhập & khôi phục /api/me
│     ├─ components/              # Navbar.jsx, ProtectedRoute.jsx
│     └─ pages/                   # LoginPage.jsx, RegisterPage.jsx, HomePage.jsx, RoomPage.jsx
├─ docs/                          # IMPLEMENTATION.md, ERD.md, tech-stack.md, FLOW_MAP.md
├─ scripts/                       # run.mjs, mysql.{sh,ps1}, dev.{sh,ps1}, init-db.sql
├─ docker-compose.yml             # MySQL 8.4 container (127.0.0.1:3306) cho Linux/macOS
└─ package.json                   # npm run dev / db:start / db:stop / db:status
```

---

## Cài đặt & Chạy dự án

### Yêu cầu môi trường
- **Linux / macOS:** Docker + Docker Compose (`mysql:8.4`), PHP 8.3+ (`pdo_mysql`), Composer 2.10+, Node.js 20+ / npm.
- **Windows (Laragon):** PHP 8.3+, Composer 2.10+, MySQL 8.4 (data dir `.mysql/data`), Node.js 20+ / npm.

### Các bước cài đặt lần đầu

```bash
# 1. Clone repository
git clone https://github.com/linh-nguyen123/hackmate-arena.git
cd hackmate-arena

# 2. Cài đặt Backend (Laravel API)
cd server
composer install
cp .env.example .env
php artisan key:generate

# 3. Cài đặt Frontend (React SPA)
cd ../client
npm install
cp .env.example .env

# 4. Quay về thư mục gốc, khởi động MySQL 8.4 + Laravel (:5000) + Vite (:5173)
cd ..
npm run dev

# 5. Khởi tạo schema & nạp dữ liệu mẫu (4 users, 3 ải, 2 phòng BXH mẫu)
cd server
php artisan migrate:fresh --seed
```

### Địa chỉ dịch vụ & Lệnh quản lý Database

| Dịch vụ | Địa chỉ |
|---|---|
| **Client (React + Vite)** | `http://localhost:5173` *(và `http://127.0.0.1:5173`)* |
| **API (Laravel 13)** | `http://localhost:5000/api` |
| **Health Check** | `http://localhost:5000/up` |
| **MySQL 8.4** | `127.0.0.1:3306` (`hackmate` / `hackmate_testing`) |

Quản lý riêng dịch vụ MySQL từ thư mục gốc (tự nhận diện Windows / Linux / macOS):

```bash
npm run db:start    # Bật MySQL và đảm bảo tạo đủ 2 DB hackmate & hackmate_testing
npm run db:status   # Kiểm tra trạng thái MySQL
npm run db:stop     # Dừng MySQL
```

---

## Tài khoản Demo & Kịch bản 2 Tab

| Tài khoản | Mật khẩu | Vai trò gợi ý |
|---|---|---|
| `fe@hackmate.vn` | `password` | Người chơi 1 — Chủ phòng (**Frontend**) |
| `be@hackmate.vn` | `password` | Người chơi 2 — Đồng đội (**Backend**) |

> **Lưu ý khi demo trên cùng máy:** Token lưu trong `localStorage`. Hãy mở **Tab 1** tại `http://localhost:5173` và **Tab 2** tại `http://127.0.0.1:5173` (hoặc dùng 1 cửa sổ thường + 1 cửa sổ Ẩn danh) để không đè phiên nhau.

1. **Đăng nhập & Ghép phòng:** Tab 1 bấm nút **DEMO FRONTEND**, tạo phòng mới và chia sẻ mã mời `HM-XXXX`. Tab 2 bấm **DEMO BACKEND**, nhập mã mời để vào sảnh chờ (`2/2`), Tab 1 bấm **Bắt đầu Operation Firewall**.
2. **Thử cơ chế phạt `-30s`:** Nộp thử 1 đáp án sai ở `FE-1` — cả 2 màn hình cùng giảm `30s` và tăng bộ đếm sai sau nhịp poll `2s`.
3. **Trao đổi dữ kiện chéo:**
   - Tab 2 đọc manh mối `config/cors.php` trong hộp **Dữ kiện giữ cho đồng đội** cho Tab 1 giải **`FE-1`** (`A`).
   - Tab 1 đọc manh mối Axios interceptor cho Tab 2 giải **`BE-1`** (`Authorization`).
4. **Hạ Boss `Gatekeeper Phantom`:** `BOSS-FINAL` mở khóa (`100 HP`), Tab 1 nhận mảnh **`CYBER404`**, Tab 2 nhận mảnh **`LOCK84`**. Nhập **`KILL-CYBER404-LOCK84`** để đưa Boss về `0 HP`.
5. **Tổng kết & Bảng xếp hạng:** Cả 2 tab chuyển sang màn hình **Chiến thắng** và đội vừa hoàn thành xuất hiện trên Bảng xếp hạng tại `/`.

---

## Tóm tắt 10 API Endpoints

| Method | Endpoint | Xác thực | Chức năng chính |
|---|---|---|---|
| `POST` | `/api/register` | Public | Đăng ký tài khoản mới và cấp Sanctum Bearer token |
| `POST` | `/api/login` | Public | Đăng nhập bằng email/mật khẩu (trả `422` nếu sai thông tin) |
| `POST` | `/api/logout` | `auth:sanctum` | Thu hồi token hiện tại |
| `GET` | `/api/me` | `auth:sanctum` | Lấy thông tin người dùng đang đăng nhập |
| `GET` | `/api/leaderboard` | Public | Top 20 đội `victory` (`remaining_seconds DESC, wrong_attempts ASC`) |
| `POST` | `/api/rooms` | `auth:sanctum` | Tạo phòng mới, tự gán Host vào nhánh `frontend` |
| `POST` | `/api/rooms/join` | `auth:sanctum` | Tham gia phòng theo `join_code` (`lockForUpdate`), tự gán `backend` |
| `POST` | `/api/rooms/{code}/start` | `auth:sanctum` | Host khởi chạy trận đấu khi đủ `2/2` thành viên (`600s`) |
| `GET` | `/api/rooms/{code}/state` | `auth:sanctum` | Lấy state phòng, `held_intel` riêng theo nhánh, tự chốt `failed` nếu hết giờ |
| `POST` | `/api/rooms/{code}/challenges/{challenge}/submit` | `auth:sanctum` | Chấm `mcq`/`text_flag`, phạt `-30s` khi sai, mở khóa liên hoàn & hạ Boss |

---

## Kiểm thử & Chất lượng mã nguồn

```bash
# Backend: PHPUnit trên MySQL thật (hackmate_testing) & Laravel Pint
cd server
php artisan test --compact    # 37 tests, 671 assertions passed
vendor/bin/pint --test        # Passed

# Frontend: Oxlint & Vite production build
cd ../client
npm run lint                  # 0 warnings, 0 errors
npm run build                 # Production bundle dist/
```

---

## Tài liệu kỹ thuật & Tiến độ

- [docs/IMPLEMENTATION.md](docs/IMPLEMENTATION.md) — Kiến trúc tinh gọn & lộ trình triển khai 3 Phase (v1.1)
- [docs/ERD.md](docs/ERD.md) — Sơ đồ thực thể quan hệ (5 bảng nghiệp vụ), khóa ngoại & chỉ mục
- [docs/tech-stack.md](docs/tech-stack.md) — Quyết định công nghệ, cấu hình môi trường & hướng mở rộng v2
- [docs/FLOW_MAP.md](docs/FLOW_MAP.md) — Bản đồ luồng chạy đầy đủ UI → API → Controller → Database (Phase 1–3)

**Tiến độ hoàn thành (v1.1):**

- [x] Chốt phạm vi & đồng bộ 5 tài liệu **Bản Thu Gọn v1.1** (5 bảng, 3 ải, 10 API / 3 Controllers, 4 trang UI)
- [x] **Phase 1:** DB **5 bảng nghiệp vụ**, 5 Models, 3 Seeders, SQL dump & PHPUnit trên `hackmate_testing`
- [x] **Phase 2:** **10 API endpoints** trong 3 Controllers + CORS, `SANCTUM_TOKEN_TTL` & PHPUnit kiểm chứng toàn luồng
- [x] **Phase 3:** **4 trang UI Dark Cyber** + Axios client + Polling 2s + Kiểm thử E2E 2 tab (`fe@` & `be@hackmate.vn`)
