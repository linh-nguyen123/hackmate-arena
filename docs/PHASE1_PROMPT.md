# Prompt bắt đầu Phase 1 — HackMate Arena (Bản Tinh gọn v1)

Hãy triển khai **Phase 1** cho dự án **HackMate Arena — Bản Tinh gọn v1 (Co-op Hackathon Escape & Boss Raid)** theo đúng kiến trúc đã chốt dưới đây. Chỉ làm gọn trong phạm vi **Phase 1** (không viết Controller/Route Phase 2 hay UI Phase 3–4).

### Nguyên tắc bắt buộc
- **Ghi đè `server/CLAUDE.md`:** Tuân thủ kiến trúc tinh gọn (KHÔNG tạo `Enums/`, `Factories/`, `Policies/`, `Services/`, `Http/Requests/`, `Http/Resources/`).
- **100% MySQL 8.4** cho cả dev (`hackmate`) lẫn PHPUnit (`hackmate_testing`), không dùng SQLite.
- Hỗ trợ song song **Linux (Docker MySQL 8.4 + bash scripts)** và **Windows (Laragon — giữ nguyên `scripts/*.ps1`)**.

### Bước 1: Hạ tầng Cross-Platform & Vệ sinh Repo
1. Xóa các file tàn dư: `.env` ở thư mục gốc repo (tàn dư Node/JWT), `.example`, `server/database/database.sqlite`, và xóa symlink hỏng `server/public/storage` (v1 không dùng upload ảnh).
2. Tạo `.gitattributes` chuẩn hóa `* text=auto eol=lf` và `*.ps1 text eol=crlf`.
3. Cập nhật `scripts/init-db.sql`: tạo cả 2 database `hackmate` và `hackmate_testing` (`utf8mb4` / `utf8mb4_unicode_ci`) và cấp toàn quyền trên cả 2 DB cho `'hackmate'@'localhost'`, `'hackmate'@'127.0.0.1'`, `'hackmate'@'%'`.
4. Tạo `docker-compose.yml` chạy `mysql:8.4` ở `127.0.0.1:3306`, mount `./scripts/init-db.sql:/docker-entrypoint-initdb.d/init-db.sql:ro` và named volume cho data.
5. Tạo `scripts/mysql.sh` (`start|stop|status` dùng `docker compose`), `scripts/dev.sh` (khởi động MySQL Docker + chạy Laravel `:5000` + Vite `:5173`, trap Ctrl+C), và `scripts/run.mjs` tự chọn `.ps1` trên `win32` hoặc `.sh` trên Linux/macOS.
6. Cập nhật `package.json` ở root: đổi `description` sang HackMate Arena và trỏ `dev`, `db:start`, `db:stop`, `db:status` qua `node scripts/run.mjs <cmd>`.
7. Cập nhật `server/phpunit.xml`: đổi `DB_CONNECTION=mysql`, `DB_HOST=127.0.0.1`, `DB_PORT=3306`, `DB_DATABASE=hackmate_testing`, `DB_USERNAME=hackmate`, `DB_PASSWORD=hackmate123`.

### Bước 2: Migrations (7 bảng nghiệp vụ)
1. Xóa toàn bộ **7 migration cũ** `2026_11_29_000001` đến `2026_11_29_000007` (`add_profile_fields_to_users`, `skills`, `skill_user`, `projects`, `project_skill`, `project_members`, `applications`). Giữ `0001_*` và `personal_access_tokens`.
2. Tạo **7 migrations mới** theo đúng thứ tự khóa ngoại (đủ `up()` và `down()`):
   - `add_preferred_role_to_users_table`: thêm `preferred_role` (`string(30)`, nullable, index, after `password`).
   - `create_campaigns_table`: `id`, `title(160)`, `slug(180)` unique, `description` (text), `difficulty(20)` default `'medium'` index, `required_players` (unsignedTinyInteger, default `2`), `branches` (json), `time_limit_seconds` (unsignedInteger, default `600`), `wrong_penalty_seconds` (unsignedSmallInteger, default `30`), `boss_name(120)`, `boss_max_hp` (unsignedInteger, default `500`), `timestamps()`.
   - `create_challenges_table`: `id`, `campaign_id` (FK cascade), `code(30)`, `branch_code(30)` index, `order_index` (unsignedTinyInteger), `title(160)`, `topic(80)`, `prompt` (text), `question_type(20)`, `options` (json, nullable), `correct_answer` (text), `hint` (text, nullable), `prerequisite_codes` (json, nullable), `intel_map` (json, nullable), `boss_phase` (unsignedTinyInteger, nullable, index), `boss_damage` (unsignedInteger, default `0`), `timestamps()`, `unique(['campaign_id', 'code'])`.
   - `create_rooms_table`: `id`, `campaign_id` (FK cascade), `host_id` (FK → `users`, cascade), `join_code(10)` unique, `team_name(120)`, `status(20)` default `'waiting'` index, `boss_hp` (unsignedInteger), `boss_phase` (unsignedTinyInteger, default `0`), `wrong_attempts` (unsignedInteger, default `0`), `remaining_seconds` (unsignedInteger, nullable, index), `started_at`, `ends_at`, `finished_at` (timestamp nullable), `timestamps()`.
   - `create_room_members_table`: `id`, `room_id` (FK cascade), `user_id` (FK cascade), `branch_code(30)` nullable, `is_ready` (boolean, default `false`), `joined_at` (timestamp `useCurrent()`), `timestamps()`, `unique(['room_id', 'user_id'])`, `unique(['room_id', 'branch_code'])`.
   - `create_room_challenge_states_table`: `id`, `room_id` (FK cascade), `challenge_id` (FK cascade), `status(20)` default `'locked'` index, `attempts` (unsignedInteger, default `0`), `unlocked_at` (timestamp nullable), `solved_by_user_id` (FK → `users`, nullable, `nullOnDelete`), `solved_at` (timestamp nullable), `timestamps()`, `unique(['room_id', 'challenge_id'])`.
   - `create_room_events_table`: `id`, `room_id` (FK cascade), `user_id` (FK → `users`, nullable, `nullOnDelete`), `type(30)` index, `message` (text), `meta` (json, nullable), `created_at` (timestamp `useCurrent()`, index).

### Bước 3: Models (`server/app/Models/`)
1. Xóa 4 Models cũ: `Skill.php`, `Project.php`, `ProjectMember.php`, `Application.php`.
2. Cập nhật `User.php`: `#[Fillable(['name', 'email', 'password', 'preferred_role'])]`, `#[Hidden(['password', 'remember_token'])]`, casts `email_verified_at => 'datetime'`, `password => 'hashed'`; quan hệ `hostedRooms()`, `roomMemberships()`, `rooms()` (pivot `['branch_code', 'is_ready', 'joined_at']`).
3. Tạo 6 Models mới với `#[Fillable([...])]` và `casts()` đầy đủ: `Campaign`, `Challenge` (**bắt buộc `#[Hidden(['correct_answer', 'intel_map'])]`**, casts `options`, `prerequisite_codes`, `intel_map` => `'array'`), `Room`, `RoomMember`, `RoomChallengeState`, `RoomEvent` (`public $timestamps = false;`).

### Bước 4: Seeders (`server/database/seeders/`)
1. Xóa 3 Seeders cũ: `SkillSeeder.php`, `ProjectSeeder.php`, `ApplicationSeeder.php`.
2. Cập nhật `UserSeeder.php`: seed 3 tài khoản demo cố định (`fe@hackmate.vn` → `frontend`, `be@hackmate.vn` → `backend`, `db@hackmate.vn` → `db_security`, mật khẩu `password`) + 5 tài khoản sinh viên VN mẫu.
3. Tạo `CampaignSeeder.php` với **2 chiến dịch IT gọn, thực chiến** (chỉ dùng 2 dạng `mcq` với `options: [{"key":"A","label":"..."}]` và `text_flag` hỗ trợ nhiều đáp án cách nhau bởi `|||`; có `hint` miễn phí; có `intel_map` chéo thực sự; **tổng `boss_damage === boss_max_hp`** để hạ Boss về `0 HP` thắng ngay sau `BOSS-FINAL`):
   - **Chiến dịch 1 (`operation-firewall-2p`, 2 người, 600s, phạt -30s, Boss `Gatekeeper Phantom`, 500 HP — 7 ải):**
     - 4 ải nhánh: `FE-1`, `FE-2` (`frontend`), `BE-1`, `BE-2` (`backend`) — tầng 1 mở sẵn với `intel_map` chéo 1-1; tầng 2 khóa liên hoàn `['FE-1', 'BE-1']` + `intel_map` chéo.
     - 3 ải Boss: `BOSS-1FE` (`branch_code: 'frontend'`, `boss_phase: 1`, `boss_damage: 150`, `prereq: ['FE-2', 'BE-2']`, `intel_map: {'backend': '...'}`), `BOSS-1BE` (`branch_code: 'backend'`, `boss_phase: 1`, `boss_damage: 150`, `prereq: ['FE-2', 'BE-2']`, `intel_map: {'frontend': '...'}`), `BOSS-FINAL` (`branch_code: 'boss'`, `boss_phase: 2`, `boss_damage: 200`, `prereq: ['BOSS-1FE', 'BOSS-1BE']`, `intel_map` phát 2 mảnh ghép cho cả `frontend` và `backend`).
   - **Chiến dịch 2 (`zero-day-core-3p`, 3 người, 900s, phạt -30s, Boss `Zero-Day Core`, 900 HP — 10 ải):**
     - 6 ải nhánh (2 tầng × 3 nhánh): `FE-1..2`, `BE-1..2`, `DB-1..2`, khóa liên hoàn chéo tầng 2 + `intel_map` xoay vòng 3 nhánh.
     - 4 ải Boss: `BOSS-1FE` (`frontend`, `boss_phase: 1`, `damage: 200`), `BOSS-1BE` (`backend`, `boss_phase: 1`, `damage: 200`), `BOSS-1DB` (`db_security`, `boss_phase: 1`, `damage: 200`) với `intel_map` chéo; `BOSS-FINAL` (`branch_code: 'boss'`, `boss_phase: 2`, `damage: 300`, `prereq: ['BOSS-1FE', 'BOSS-1BE', 'BOSS-1DB']`, `intel_map` phát 3 mảnh ghép cho cả `frontend`, `backend`, `db_security`).
4. Tạo `RoomSeeder.php`: seed 3 phòng mẫu `status = 'victory'` (`boss_hp = 0`, `boss_phase = 2`, có `remaining_seconds`, `wrong_attempts`, `started_at`, `ends_at`, `finished_at`, `room_members`, `room_events`) để Bảng xếp hạng có dữ liệu ngay.
5. Cập nhật `DatabaseSeeder.php` gọi tuần tự: `UserSeeder`, `CampaignSeeder`, `RoomSeeder`.

### Bước 5: Đồng bộ Tài liệu v1, Dump SQL & Kiểm chứng
1. Cập nhật đồng nhất 5 file tài liệu (`README.md`, `docs/ERD.md`, `docs/IMPLEMENTATION.md`, `docs/tech-stack.md`, `docs/FLOW_MAP.md`) khớp 100% Bản Tinh gọn v1 (7 bảng, 13 API trong 3 Controllers, 6 trang UI, Boss 2 bước, `mcq`/`text_flag`, Polling 1s `setTimeout` + POST trả state mới, `active_room`, `hackmate_testing`, Linux + Windows, mục Hướng phát triển v2) và đổi toàn bộ link `file:///e:/...` thành link tương đối.
2. Kiểm tra PHP có `pdo_mysql` và MySQL 8.4 đang chạy (`npm run db:start`); chạy `cd server && php artisan migrate:fresh --seed` và `vendor/bin/pint --dirty`.
3. Dump lại `server/sql/schema.sql` và `server/sql/seed.sql` (trên Linux dùng `docker compose exec -T mysql mysqldump -u hackmate -phackmate123 ...`).
4. **Definition of Done bắt buộc:** Cập nhật bảng 4 cột và mục *"Giải thích thiết kế (phục vụ vấn đáp)"* cho **Phase 1** trong `docs/FLOW_MAP.md` (giải thích 7 bảng, tách `boss_phase` khỏi `branch_code`, JSON `intel_map` + `#[Hidden]`, `remaining_seconds`, `UNIQUE(room_id, branch_code)` với `NULL`, `hackmate_testing`, và cách thiết kế mở cho v2). Báo cáo kết quả kiểm chứng và dừng lại trước khi sang Phase 2.
