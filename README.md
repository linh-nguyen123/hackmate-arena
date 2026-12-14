# HackMate Arena — Co-op Hackathon Escape & Boss Raid (Bản Tinh gọn v1)

Web game hackathon theo mô hình **Co-op Escape Room & Boss Raid** chủ đề IT/Công nghệ: các thành viên trong đội đảm nhận các nhánh chuyên môn khác nhau (**Frontend**, **Backend**, **DB & Security**), buộc phải phối hợp qua cơ chế **bất đối xứng thông tin (`intel_map`)** và **khóa liên hoàn (`prerequisite_codes`)** dưới áp lực **đồng hồ đếm ngược chung** (trả lời sai bị trừ `-30s` thời gian của cả đội) để phá khiên và hạ gục Boss.

## Công nghệ

| Lớp | Công nghệ |
|---|---|
| Backend | Laravel 13 (PHP 8.3+) — `server/` (kiến trúc tinh gọn **3 Controllers**, **13 API endpoints**, `DB::transaction` + `lockForUpdate()`) |
| Database | MySQL 8.4 — **7 bảng nghiệp vụ** (`hackmate` cho dev, `hackmate_testing` cho PHPUnit) |
| Đồng bộ Co-op | Polling **1s** bằng `setTimeout` đệ quy + POST/PATCH trả state mới, đồng bộ đồng hồ theo `server_now` |
| Xác thực | Laravel Sanctum (Bearer token) + `active_room` trên `/api/me` |
| Frontend | React 19 + Vite + React Router — `client/` (6 trang Dark Cyber / War Room UI) |
| CSS | Tailwind CSS 4 + `lucide-react` |

Chi tiết kiến trúc, CSDL và lộ trình: [docs/IMPLEMENTATION.md](docs/IMPLEMENTATION.md), [docs/ERD.md](docs/ERD.md), [docs/tech-stack.md](docs/tech-stack.md), [docs/FLOW_MAP.md](docs/FLOW_MAP.md).

## Yêu cầu môi trường

- **Linux / macOS:** Docker + Docker Compose (`mysql:8.4`), PHP 8.3+ (`pdo_mysql`), Composer 2.10+, Node.js 20+ / npm.
- **Windows (Laragon):** PHP 8.3+, Composer 2.10+, MySQL 8.4 (data dir `.mysql/data`), Node.js 20+ / npm.

## Chạy dự án (Linux & Windows)

```bash
# 1. Cài dependency (lần đầu)
cd server && composer install
cd ../client && npm install

# 2. Chạy tất cả: MySQL 8.4 + Laravel (:5000) + Vite (:5173) — từ thư mục gốc
npm run dev

# 3. Khởi tạo / nạp lại DB mẫu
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
server/             Laravel API (routes/api.php, 3 Controllers, 7 Models, 7 bảng nghiệp vụ)
client/             React SPA (Vite + Tailwind Dark Cyber UI, 6 trang)
docs/               IMPLEMENTATION.md, ERD.md, FLOW_MAP.md, tech-stack.md
scripts/            run.mjs, mysql.sh, dev.sh (Linux/macOS), mysql.ps1, dev.ps1 (Windows), init-db.sql
docker-compose.yml  Container MySQL 8.4 (127.0.0.1:3306) cho Linux/macOS
```

## Tiến độ

- [x] Chốt tech stack & kiến trúc Co-op Hackathon Escape & Boss Raid (Bản Tinh gọn v1)
- [x] **Phase 1:** Hạ tầng cross-platform (Linux Docker + Windows Laragon), 7 bảng nghiệp vụ, 7 Models, Seeders 2 chiến dịch IT + 3 phòng BXH, SQL dump & `docs/FLOW_MAP.md`
- [ ] **Phase 2:** 13 API endpoints trong 3 Controllers (`AuthController`, `RoomController`, `GameplayController`) + PHPUnit trên `hackmate_testing`
- [ ] **Phase 3:** UI Dark Cyber — Auth, Sảnh Chiến dịch, Bảng xếp hạng, Resume `active_room` & Lobby
- [ ] **Phase 4:** UI Đấu trường Mở khóa, Giải đề Chéo (`mcq`/`text_flag`), Đấu Boss 2 bước & Kết quả E2E
