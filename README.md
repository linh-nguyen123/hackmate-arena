# HackMate Arena

**HackMate Arena** là web game Hackathon hợp tác 2 người chơi (**Frontend** & **Backend**) theo mô hình Escape Room & Boss Raid. Hai thành viên phối hợp trao đổi dữ kiện chéo dưới áp lực đồng hồ đếm ngược chung **10 phút** để phá tuần tự **4 lớp khóa bất đối xứng** và hạ gục Boss **Gatekeeper Phantom (`100 HP`)**.

---

## Tính năng nổi bật

- **Bất đối xứng thông tin:** Đề bài của nhánh này chỉ giải được nhờ công cụ & manh mối (`held_intel`) hiển thị bên màn hình nhánh kia (`Log Inspector`, `Cipher Workbench`, `Matrix Table`). Model `Challenge` ẩn tuyệt đối `correct_answer` và `intel_map` khỏi JSON response.
- **4 lớp khóa tuần tự & Dual-Key Boss:** Lớp 1 (FE) → Lớp 2 (BE) → Lớp 3 (FE) → Lớp 4 (Boss Khóa Kép 2 nhánh cùng giải mã và khóa mảnh riêng). Hệ thống phát ngẫu nhiên 1 trong **6 bộ đề thực tế** (`OP-FIREWALL`, `OP-TOKENSTORM`, `OP-DEADLOCK`, `OP-CACHEPOISON`, `OP-GATEWAY`, `OP-SHADOWDNS`).
- **Đồng hồ chung & Phạt thời gian:** Đồng bộ từ `ends_at` trên server mỗi `1.5s`; trả lời sai trừ `-30s`, mở gợi ý chiến thuật trừ `-15s`.
- **Kênh phối hợp & Bảng xếp hạng:** Tích hợp Chat, Quick Ping và nhật ký hệ thống ngay trong phòng thi đấu; đội chiến thắng được ghi danh lên Bảng xếp hạng Top 20.

---

## Công nghệ sử dụng

| Thành phần | Công nghệ |
|---|---|
| **Frontend** | React 19, Vite 8, React Router 7, Tailwind CSS 4, Axios, Lucide React |
| **Backend** | Laravel 13 (PHP 8.3+), Laravel Sanctum 4 (Bearer Token), 3 Controllers / 12 API endpoints |
| **Database** | MySQL 8.4 (6 bảng nghiệp vụ: `users`, `challenges`, `rooms`, `room_members`, `room_challenge_states`, `room_messages`) |
| **Môi trường & Test** | Docker Compose / Laragon (Windows), PHPUnit 12, Laravel Pint, Oxlint |

---

## Cấu trúc thư mục

```text
hackathon-platform/
├─ client/               # React 19 + Vite SPA (cổng 5173)
├─ server/               # Laravel 13 API (cổng 5000)
├─ scripts/              # Script khởi động đa nền tảng (Windows/Linux/macOS) & init-db.sql
├─ docs/                 # Tài liệu kiến trúc, ERD, Flow Map
├─ docker-compose.yml    # Container MySQL 8.4 cho Linux/macOS
└─ package.json          # Lệnh quản lý chung: dev, db:start, db:stop, db:status
```

---

## Cài đặt & Chạy dự án

### Yêu cầu môi trường

- **PHP 8.3+** (có `pdo_mysql`), **Composer 2.10+**
- **Node.js 20+** & **npm**
- **MySQL 8.4** (qua Docker Compose trên Linux/macOS hoặc Laragon trên Windows)

### Bước 1: Clone repository & cấu hình Backend (BE)

```bash
git clone https://github.com/linh-nguyen123/hackmate-arena.git
cd hackmate-arena/server

composer install
cp .env.example .env
php artisan key:generate
```

Mở `server/.env` và cập nhật thông tin kết nối MySQL (nếu dùng `scripts/init-db.sql` mặc định cho local dev thì `DB_DATABASE=hackmate`, `DB_USERNAME=hackmate`, `DB_PASSWORD=hackmate123`).

### Bước 2: Cài đặt & cấu hình Frontend (FE)

```bash
cd ../client
npm install
cp .env.example .env
```

> File `client/.env.example` đã cấu hình sẵn `VITE_API_URL=/api` và `VITE_API_PROXY_TARGET=http://127.0.0.1:5000` cho Vite dev proxy.

### Bước 3: Khởi động Database, Migrate & Chạy dự án

**Cách 1 — Chạy nhanh từ thư mục gốc (`hackathon-platform/`):**

```bash
cd ..
npm run db:start

# Khởi tạo schema & dữ liệu mẫu (4 users, 6 kịch bản 24 thử thách, 2 phòng BXH mẫu)
cd server
php artisan migrate:fresh --seed

# Quay về thư mục gốc và bật đồng thời API (:5000) + FE (:5173)
cd ..
npm run dev
```

**Cách 2 — Chạy thủ công từng tiến trình:**

```bash
# Terminal 1: Backend Laravel API (http://127.0.0.1:5000)
cd server
php artisan migrate:fresh --seed
php artisan serve --host=127.0.0.1 --port=5000

# Terminal 2: Frontend React SPA (http://localhost:5173)
cd client
npm run dev
```

### Địa chỉ dịch vụ

- **Frontend:** `http://localhost:5173`
- **Backend API:** `http://127.0.0.1:5000/api` (Health check: `http://127.0.0.1:5000/up`)
- **MySQL:** `127.0.0.1:3306` (`hackmate` / `hackmate_testing`)

---

## Tài khoản Demo

Token được lưu theo từng tab bằng `sessionStorage`, vì vậy bạn có thể mở **2 tab trình duyệt bình thường** tại `http://localhost:5173` để test đầy đủ luồng Co-op 2 người:

| Email | Mật khẩu | Vai trò gợi ý |
|---|---|---|
| `fe@hackmate.vn` | `password` | Người chơi 1 — Chủ phòng (**Frontend**) |
| `be@hackmate.vn` | `password` | Người chơi 2 — Đồng đội (**Backend**) |

---

## Kiểm tra Build & Test

```bash
# Frontend: Lint & Production Build
cd client
npm run lint
npm run build

# Backend: PHPUnit & Laravel Pint
cd ../server
php artisan test --compact
vendor/bin/pint --test
```
