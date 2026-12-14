# HackMate Arena — Co-op Hackathon Escape & Boss Raid (Bản Thu Gọn v1.1)

Web game thi đấu hackathon theo mô hình **Co-op Escape Room & Boss Raid** cho **2 người chơi** (nhánh **Frontend** & **Backend**), phối hợp qua cơ chế **bất đối xứng thông tin (`intel_map` → `held_intel`)** và **khóa liên hoàn (`prerequisite_codes`)** dưới áp lực **đồng hồ đếm ngược chung 10 phút** (trả lời sai bị trừ `-30s` thời gian của cả đội) để mở khóa và hạ gục Boss cuối.

## Công nghệ & Phạm vi (v1.1)

| Lớp | Công nghệ & Quy mô |
|---|---|
| Backend | Laravel 13 (PHP 8.3+) — `server/` (**3 Controllers**, **10 API endpoints**, `DB::transaction` + `lockForUpdate()`) |
| Database | MySQL 8.4 — **5 bảng nghiệp vụ** (`hackmate` cho dev, `hackmate_testing` cho PHPUnit) |
| Kịch bản | 1 kịch bản 2 người cố định (*Operation Firewall*): **3 ải** (`FE-1`, `BE-1` → `BOSS-FINAL`), thời lượng `600s`, phạt sai `-30s`, Boss `Gatekeeper Phantom` (`100 HP`) |
| Đồng bộ Co-op | Polling **2s** bằng `setTimeout` đệ quy + POST trả state mới; server trả thẳng số nguyên `remaining_seconds` |
| Xác thực | Laravel Sanctum (Bearer token) |
| Frontend | React 19 + Vite + React Router — `client/` (**4 trang** Dark Cyber: `LoginPage`, `RegisterPage`, `HomePage`, `RoomPage`) |
| CSS | Tailwind CSS 4 + `lucide-react` |

Chi tiết kiến trúc, CSDL và lộ trình: [docs/IMPLEMENTATION.md](docs/IMPLEMENTATION.md), [docs/ERD.md](docs/ERD.md), [docs/tech-stack.md](docs/tech-stack.md), [docs/FLOW_MAP.md](docs/FLOW_MAP.md).

## Yêu cầu môi trường

- **Linux (Arch / Ubuntu / macOS):** Docker + Docker Compose (`mysql:8.4`), PHP 8.3+ (`pdo_mysql`), Composer 2.10+, Node.js 20+ / npm.
- **Windows (Laragon):** PHP 8.3+, Composer 2.10+, MySQL 8.4 (data dir `.mysql/data`), Node.js 20+ / npm.

## Chạy dự án (Linux & Windows)

```bash
# 1. Cài dependency & tạo file .env (lần đầu khi mới clone)
cd server && composer install
cp .env.example .env
php artisan key:generate

cd ../client && npm install
cp .env.example .env

# 2. Chạy tất cả: MySQL 8.4 + Laravel (:5000) + Vite (:5173) — từ thư mục gốc
cd .. && npm run dev

# 3. Khởi tạo / nạp lại DB mẫu (3 ải + 2 phòng BXH mẫu)
cd server && php artisan migrate:fresh --seed

# 4. Chạy PHPUnit trên MySQL 8.4 (hackmate_testing)
cd server && php artisan test --compact
```

- Client: http://localhost:5173
- API: http://localhost:5000/api
- Health check: http://localhost:5000/up

Quản lý MySQL riêng (tự động chọn `scripts/*.sh` trên Linux/macOS hoặc `scripts/*.ps1` trên Windows qua `scripts/run.mjs`):
`npm run db:start` · `npm run db:stop` · `npm run db:status`.

## Cấu trúc

```text
server/             Laravel API (routes/api.php, 3 Controllers, 5 Models, 5 bảng nghiệp vụ, 3 Seeders)
client/             React SPA (Vite + Tailwind Dark Cyber UI, 4 trang)
docs/               IMPLEMENTATION.md, ERD.md, FLOW_MAP.md, tech-stack.md
scripts/            run.mjs, mysql.sh, dev.sh (Linux/macOS), mysql.ps1, dev.ps1 (Windows), init-db.sql
docker-compose.yml  Container MySQL 8.4 (127.0.0.1:3306) cho Linux/macOS
```

## Tiến độ

- [x] Chốt phạm vi & đồng bộ 5 tài liệu **Bản Thu Gọn v1.1** (5 bảng, 3 ải, 10 API / 3 Controllers, 4 trang UI)
- [x] **Phase 1:** Refactor DB xuống **5 bảng nghiệp vụ** (`users`, `challenges`, `rooms`, `room_members`, `room_challenge_states`), 5 Models, 3 Seeders (`UserSeeder`, `ChallengeSeeder`, `RoomSeeder`), SQL dump & PHPUnit trên `hackmate_testing`
- [x] **Phase 2:** **10 API endpoints** trong 3 Controllers (`AuthController`, `RoomController`, `GameplayController`) + CORS & `SANCTUM_TOKEN_TTL` + PHPUnit kiểm chứng toàn luồng
- [x] **Phase 3:** **4 trang UI Dark Cyber** (`LoginPage`, `RegisterPage`, `HomePage` + BXH, `RoomPage` tích hợp Sảnh chờ / Đấu trường 3 ải / Kết quả) + Demo E2E 2 tab (`fe@` & `be@hackmate.vn`)
