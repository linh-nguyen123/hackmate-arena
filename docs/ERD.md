# HackMate Arena — Thiết kế Cơ sở dữ liệu & Sơ đồ ERD (Bản Thu Gọn v1.1)

Tài liệu mô tả cấu trúc cơ sở dữ liệu MySQL `8.4` (database dev `hackmate` và database kiểm thử `hackmate_testing`, charset `utf8mb4`, collation `utf8mb4_unicode_ci`) được quản lý qua Laravel Migrations tại [server/database/migrations](../server/database/migrations) và xuất schema chuẩn tại [schema.sql](../server/sql/schema.sql) cùng dữ liệu mẫu tại [seed.sql](../server/sql/seed.sql).

> [!NOTE]
> Bản Thu Gọn v1.1 sử dụng đúng **5 bảng nghiệp vụ** tinh gọn cho 1 kịch bản Co-op 2 người cố định (*Operation Firewall*), giữ trọn tính chặt chẽ của CSDL quan hệ nhưng loại bỏ các bảng phụ trợ (`campaigns`, `room_events`) để dễ kiểm soát khi thuyết trình và vấn đáp.

---

## 1. Sơ đồ Thực thể — Quan hệ (Mermaid `erDiagram`)

```mermaid
erDiagram
    users ||--o{ rooms : "chu phong (host_id)"
    rooms ||--o{ room_members : "co 2 thanh vien"
    users ||--o{ room_members : "tham gia"
    rooms ||--o{ room_challenge_states : "tien do 3 ai"
    challenges ||--o{ room_challenge_states : "trang thai mo khoa"
    users ||--o{ room_challenge_states : "giai xong (solved_by_user_id)"

    users {
        bigint id PK
        varchar name
        varchar email UK
        timestamp email_verified_at
        varchar password
        varchar remember_token
        timestamps created_at_updated_at
    }

    challenges {
        bigint id PK
        varchar code UK
        varchar branch_code "IDX"
        tinyint order_index "IDX"
        varchar title
        varchar topic
        text prompt
        varchar question_type
        json options
        text correct_answer
        text hint
        json prerequisite_codes
        json intel_map
        timestamps created_at_updated_at
    }

    rooms {
        bigint id PK
        bigint host_id FK
        varchar join_code UK
        varchar team_name
        varchar status
        int boss_hp
        int wrong_attempts
        int remaining_seconds
        timestamp started_at
        timestamp ends_at
        timestamp finished_at
        timestamps created_at_updated_at
    }

    room_members {
        bigint id PK
        bigint room_id FK,UK
        bigint user_id FK,UK
        varchar branch_code UK
        timestamp joined_at
        timestamps created_at_updated_at
    }

    room_challenge_states {
        bigint id PK
        bigint room_id FK,UK
        bigint challenge_id FK,UK
        varchar status "IDX"
        int attempts
        timestamp unlocked_at
        bigint solved_by_user_id FK
        timestamp solved_at
        timestamps created_at_updated_at
    }
```

> [!NOTE]
> Ngoài **5 bảng nghiệp vụ** trên, MySQL còn có các bảng hạ tầng mặc định của Laravel & Sanctum: `personal_access_tokens` (lưu Bearer token API), `sessions`, `password_reset_tokens`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs` và `migrations`.

---

## 2. Chi tiết 5 bảng nghiệp vụ

| Bảng | Model tương ứng | Mô tả vai trò | Khóa chính & Ràng buộc nổi bật |
|---|---|---|---|
| `users` | [User.php](../server/app/Models/User.php) | Tài khoản người chơi (giữ nguyên cấu trúc chuẩn của Laravel). | `PK(id)`, `UK(email)` |
| `challenges` | [Challenge.php](../server/app/Models/Challenge.php) | Kho 3 ải IT (`FE-1`, `BE-1`, `BOSS-FINAL`), kèm `prerequisite_codes` và `intel_map` (JSON phân phối manh mối chéo). | `PK(id)`, `UK(code)`, `IDX(branch_code)`, `IDX(order_index)` |
| `rooms` | [Room.php](../server/app/Models/Room.php) | Phiên chơi Co-op của một đội 2 người: `join_code`, trạng thái trận đấu, máu Boss (`100 → 0`), số lần sai, `remaining_seconds` phục vụ BXH, mốc `started_at`, `ends_at`, `finished_at`. | `PK(id)`, `UK(join_code)`, `IDX(status, remaining_seconds, wrong_attempts)` |
| `room_members` | [RoomMember.php](../server/app/Models/RoomMember.php) | Thành viên trong phòng và nhánh được gán tự động (`frontend` cho Host, `backend` cho người thứ 2). | `PK(id)`, `UK(room_id, user_id)`, `UK(room_id, branch_code)` |
| `room_challenge_states` | [RoomChallengeState.php](../server/app/Models/RoomChallengeState.php) | Tiến độ mở khóa (`locked`, `unlocked`, `solved`), số lần thử và người giải từng ải trong từng phòng. | `PK(id)`, `UK(room_id, challenge_id)`, `IDX(status)` |

---

## 3. Khóa ngoại & Ràng buộc toàn vẹn

### 3.1. Hành vi khóa ngoại (`ON DELETE CASCADE` & `ON DELETE SET NULL`)
- **Dọn sạch dữ liệu phụ thuộc khi xóa bản ghi cha (`ON DELETE CASCADE`):**
  - `room_members.room_id` → `rooms.id`
  - `room_members.user_id` → `users.id`
  - `room_challenge_states.room_id` → `rooms.id`
  - `room_challenge_states.challenge_id` → `challenges.id`
- **Bảo toàn lịch sử trận đấu & Bảng xếp hạng khi user bị xóa (`ON DELETE SET NULL`):**
  - `rooms.host_id` → `users.id` (`nullable`, `nullOnDelete`) — tránh xóa user làm xóa dây chuyền phòng đã thắng trên Bảng xếp hạng.
  - `room_challenge_states.solved_by_user_id` → `users.id` (`nullable`, `nullOnDelete`) — giữ nguyên trạng thái đã giải của phòng lịch sử.

### 3.2. Các ràng buộc duy nhất (`UNIQUE`) & Chỉ mục BXH
1. `users(email)` — Mỗi email chỉ đăng ký 1 tài khoản.
2. `challenges(code)` — Mã ải (`FE-1`, `BE-1`, `BOSS-FINAL`) là duy nhất.
3. `rooms(join_code)` — Mã mời vào phòng là duy nhất trên toàn hệ thống.
4. `room_members(room_id, user_id)` — Một người dùng chỉ vào một phòng tối đa 1 lần.
5. `room_members(room_id, branch_code)` — Trong mỗi phòng, mỗi nhánh (`frontend`, `backend`) chỉ do đúng 1 thành viên đảm nhận ở tầng vật lý.
6. `room_challenge_states(room_id, challenge_id)` — Mỗi ải chỉ có đúng 1 bản ghi tiến độ trong mỗi phòng.
7. **Composite Index BXH:** `rooms(status, remaining_seconds, wrong_attempts)` khớp trực tiếp truy vấn `WHERE status = 'victory' ORDER BY remaining_seconds DESC, wrong_attempts ASC`.

---

## 4. Quy ước giá trị chuỗi (`string`)

Hệ thống dùng chuỗi thuần (`VARCHAR`) thay cho PHP Enum để giữ backend gọn nhẹ và dễ đọc khi vấn đáp:

| Trường | Bảng | Giá trị hợp lệ | Ý nghĩa |
|---|---|---|---|
| `branch_code` | `challenges` / `room_members` | `frontend`, `backend`, `boss` *(chỉ trong `challenges`)* | Phân khu chuyên môn của ải / thành viên |
| `question_type` | `challenges` | `mcq`, `text_flag` | Trắc nghiệm (`options`) / Nhập chuỗi đáp án chuẩn hóa (`strtolower(trim())`) |
| `status` | `rooms` | `waiting`, `playing`, `victory`, `failed` | Sảnh chờ / Đang chơi / Thắng / Hết giờ thua |
| `status` | `room_challenge_states` | `locked`, `unlocked`, `solved` | Đang khóa / Đã mở để giải / Đã giải xong |
