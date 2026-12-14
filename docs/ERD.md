# HackMate Arena — Thiết kế Cơ sở dữ liệu & Sơ đồ ERD (Bản Tinh gọn v1)

Tài liệu mô tả cấu trúc cơ sở dữ liệu MySQL `8.4` (database dev `hackmate` và database kiểm thử `hackmate_testing`, charset `utf8mb4`, collation `utf8mb4_unicode_ci`) được quản lý qua Laravel Migrations tại [server/database/migrations](../server/database/migrations) và xuất schema chuẩn tại [schema.sql](../server/sql/schema.sql) cùng dữ liệu mẫu tại [seed.sql](../server/sql/seed.sql).

> [!NOTE]
> Bản Tinh gọn v1 sử dụng đúng **7 bảng nghiệp vụ** tinh gọn, tập trung trọn vẹn vào vòng lặp Co-op Hackathon Escape & Boss Raid (không tạo các bảng hồ sơ/kỹ năng mở rộng ở v1).

---

## 1. Sơ đồ Thực thể — Quan hệ (Mermaid `erDiagram`)

```mermaid
erDiagram
    users ||--o{ rooms : "chủ phòng (host_id)"
    campaigns ||--o{ challenges : "gồm các ải và Boss"
    campaigns ||--o{ rooms : "được chơi trong"
    rooms ||--o{ room_members : "có thành viên"
    users ||--o{ room_members : "tham gia"
    rooms ||--o{ room_challenge_states : "theo dõi tiến độ"
    challenges ||--o{ room_challenge_states : "trạng thái mở khóa"
    users ||--o{ room_challenge_states : "giải xong (solved_by_user_id)"
    rooms ||--o{ room_events : "nhật ký và tín hiệu"
    users ||--o{ room_events : "phát tín hiệu"

    users {
        bigint id PK
        varchar name
        varchar email UK
        timestamp email_verified_at
        varchar password
        varchar preferred_role "IDX"
        varchar remember_token
        timestamps created_at_updated_at
    }

    campaigns {
        bigint id PK
        varchar title
        varchar slug UK
        text description
        varchar difficulty "IDX"
        tinyint required_players
        json branches
        int time_limit_seconds
        smallint wrong_penalty_seconds
        varchar boss_name
        int boss_max_hp
        timestamps created_at_updated_at
    }

    challenges {
        bigint id PK
        bigint campaign_id FK,UK
        varchar code UK
        varchar branch_code "IDX"
        tinyint order_index
        varchar title
        varchar topic
        text prompt
        varchar question_type
        json options
        text correct_answer
        text hint
        json prerequisite_codes
        json intel_map
        tinyint boss_phase "IDX"
        int boss_damage
        timestamps created_at_updated_at
    }

    rooms {
        bigint id PK
        bigint campaign_id FK
        bigint host_id FK
        varchar join_code UK
        varchar team_name
        varchar status
        int boss_hp
        tinyint boss_phase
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
        tinyint is_ready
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

    room_events {
        bigint id PK
        bigint room_id FK
        bigint user_id FK
        varchar type "IDX"
        text message
        json meta
        timestamp created_at
    }
```

> [!NOTE]
> Ngoài **7 bảng nghiệp vụ** trên, MySQL còn có các bảng hạ tầng mặc định của Laravel & Sanctum: `personal_access_tokens` (lưu Bearer token API), `sessions`, `password_reset_tokens`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs` và `migrations`.

---

## 2. Chi tiết 7 bảng nghiệp vụ

| Bảng | Model tương ứng | Mô tả vai trò | Khóa chính & Ràng buộc nổi bật |
|---|---|---|---|
| `users` | [User.php](../server/app/Models/User.php) | Tài khoản người chơi và nhánh sở trường hiển thị gợi ý (`preferred_role`). | `PK(id)`, `UK(email)`, `IDX(preferred_role)` |
| `campaigns` | [Campaign.php](../server/app/Models/Campaign.php) | Kịch bản trận đấu Co-op (số người yêu cầu, danh sách `branches`, giới hạn thời gian, phạt trừ giây, tên & HP tối đa của Boss). | `PK(id)`, `UK(slug)`, `IDX(difficulty)` |
| `challenges` | [Challenge.php](../server/app/Models/Challenge.php) | Kho ải IT theo nhánh (`frontend`, `backend`, `db_security`) và ải Boss (`boss`), kèm `prerequisite_codes`, `intel_map` (JSON phân phối manh mối chéo), `boss_phase` và `boss_damage`. | `PK(id)`, `UK(campaign_id, code)`, `IDX(branch_code)`, `IDX(boss_phase)`, `IDX(campaign_id, order_index)` |
| `rooms` | [Room.php](../server/app/Models/Room.php) | Phiên chơi Co-op của một đội: `join_code`, trạng thái trận đấu, máu/phase Boss hiện tại, số lần sai, `remaining_seconds` phục vụ BXH, mốc thời gian `started_at`, `ends_at`, `finished_at`. | `PK(id)`, `UK(join_code)`, `IDX(status, remaining_seconds, wrong_attempts)` |
| `room_members` | [RoomMember.php](../server/app/Models/RoomMember.php) | Thành viên trong phòng, nhánh đảm nhận (`branch_code`, cho phép `NULL` khi mới vào sảnh) và trạng thái sẵn sàng (`is_ready`). | `PK(id)`, `UK(room_id, user_id)`, `UK(room_id, branch_code)` |
| `room_challenge_states` | [RoomChallengeState.php](../server/app/Models/RoomChallengeState.php) | Tiến độ mở khóa (`locked`, `unlocked`, `solved`), số lần thử và người giải từng ải trong từng phòng. | `PK(id)`, `UK(room_id, challenge_id)`, `IDX(status)` |
| `room_events` | [RoomEvent.php](../server/app/Models/RoomEvent.php) | Nhật ký trận đấu, cảnh báo trừ giờ `-30s`, log đánh Boss, tín hiệu manh mối (`signal_clue`), chat nhanh và `sos` (`public $timestamps = false`). | `PK(id)`, `IDX(type)`, `IDX(room_id, created_at)` |

---

## 3. Khóa ngoại & Ràng buộc toàn vẹn

### 3.1. Hành vi khóa ngoại (`ON DELETE CASCADE` & `ON DELETE SET NULL`)
- **Dọn sạch dữ liệu phụ thuộc khi xóa bản ghi cha (`ON DELETE CASCADE`):**
  - `challenges.campaign_id` → `campaigns.id`
  - `rooms.campaign_id` → `campaigns.id`
  - `room_members.room_id` → `rooms.id`
  - `room_members.user_id` → `users.id`
  - `room_challenge_states.room_id` → `rooms.id`
  - `room_challenge_states.challenge_id` → `challenges.id`
  - `room_events.room_id` → `rooms.id`
- **Bảo toàn lịch sử trận đấu & Bảng xếp hạng khi user bị xóa (`ON DELETE SET NULL`):**
  - `rooms.host_id` → `users.id` (`nullable`, `nullOnDelete`) — tránh xóa user làm xóa dây chuyền phòng đã thắng trên BXH.
  - `room_challenge_states.solved_by_user_id` → `users.id` (`nullable`, `nullOnDelete`)
  - `room_events.user_id` → `users.id` (`nullable`, `nullOnDelete`) — đồng thời hỗ trợ sự kiện hệ thống không gắn với user cụ thể.

### 3.2. Các ràng buộc duy nhất (`UNIQUE`)
1. `users(email)` — Mỗi email chỉ đăng ký 1 tài khoản.
2. `campaigns(slug)` — Không trùng slug chiến dịch.
3. `challenges(campaign_id, code)` — Mã ải (`FE-1`, `BE-2`, `BOSS-1FE`, `BOSS-FINAL`...) là duy nhất trong phạm vi một chiến dịch.
4. `rooms(join_code)` — Mã mời vào phòng là duy nhất trên toàn hệ thống.
5. `room_members(room_id, user_id)` — Một người dùng chỉ vào một phòng tối đa 1 lần.
6. `room_members(room_id, branch_code)` — Mỗi nhánh trong một phòng chỉ do tối đa 1 thành viên đảm nhận. Trong MySQL 8.4, ràng buộc `UNIQUE` cho phép nhiều giá trị `NULL`, nên nhiều thành viên mới vào sảnh có thể giữ `branch_code = NULL` cùng lúc trước khi chọn nhánh mà không xung đột.
7. `room_challenge_states(room_id, challenge_id)` — Mỗi ải chỉ có đúng 1 bản ghi tiến độ trong mỗi phòng.

---

## 4. Quy ước giá trị chuỗi (`string`)

Hệ thống dùng chuỗi thuần (`VARCHAR`) thay cho PHP Enum để giữ backend gọn nhẹ và dễ đọc khi vấn đáp:

| Trường | Bảng | Giá trị hợp lệ | Ý nghĩa |
|---|---|---|---|
| `preferred_role` | `users` | `frontend`, `backend`, `db_security` | Nhánh sở trường gợi ý trên giao diện |
| `difficulty` | `campaigns` | `easy`, `medium`, `hard` | Mức độ thử thách của chiến dịch |
| `branch_code` | `challenges` / `room_members` | `frontend`, `backend`, `db_security`, `boss` *(chỉ trong `challenges`)* | Phân khu chuyên môn của ải / thành viên |
| `question_type` | `challenges` | `mcq`, `text_flag` | Trắc nghiệm (`options`) / Nhập chuỗi Flag (hỗ trợ nhiều đáp án cách nhau bởi `\|\|\|`) |
| `status` | `rooms` | `waiting`, `playing`, `boss_fight`, `victory`, `failed` | Sảnh chờ / Đang phá nhánh / Đang đấu Boss / Thắng / Hết giờ thua |
| `status` | `room_challenge_states` | `locked`, `unlocked`, `solved` | Đang khóa / Đã mở để giải / Đã giải xong |
| `type` | `room_events` | `system`, `solve`, `wrong_penalty`, `boss_hit`, `chat`, `signal_clue`, `sos` | Hệ thống / Giải ải / Phạt `-30s` / Trừ HP Boss / Chat / Đẩy manh mối / Khẩn cấp |
