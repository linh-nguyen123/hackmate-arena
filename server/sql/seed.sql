-- MySQL dump 10.13  Distrib 8.4.3, for Win64 (x86_64)
--
-- Host: 127.0.0.1    Database: hackmate
-- ------------------------------------------------------
-- Server version	8.4.3

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!50503 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Dumping data for table `cache`
--

LOCK TABLES `cache` WRITE;
/*!40000 ALTER TABLE `cache` DISABLE KEYS */;
/*!40000 ALTER TABLE `cache` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping data for table `cache_locks`
--

LOCK TABLES `cache_locks` WRITE;
/*!40000 ALTER TABLE `cache_locks` DISABLE KEYS */;
/*!40000 ALTER TABLE `cache_locks` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping data for table `challenges`
--

LOCK TABLES `challenges` WRITE;
/*!40000 ALTER TABLE `challenges` DISABLE KEYS */;
INSERT INTO `challenges` VALUES (1,'FE-1','frontend',1,'Gỡ kẹt CORS & Credentials','CORS & Preflight','Ứng dụng Vite React (http://localhost:5173) gửi request kèm `withCredentials: true` sang API Laravel nhưng bị trình duyệt chặn hoàn toàn.\nHãy hỏi đồng đội Backend xem file `config/cors.php` hiện tại đang cấu hình sai ở điểm nào?','mcq','[{\"key\": \"A\", \"label\": \"Không được đặt allowed_origins là \'*\' khi supports_credentials đang bật true; phải khai báo rõ origin (vd: http://localhost:5173).\"}, {\"key\": \"B\", \"label\": \"Phải đổi mọi request GET thành POST trong Axios để trình duyệt bỏ qua kiểm tra CORS.\"}, {\"key\": \"C\", \"label\": \"Trình duyệt chặn localhost ở cổng 5173 nếu không bật chứng chỉ HTTPS.\"}, {\"key\": \"D\", \"label\": \"Thiếu header Content-Length trong phản hồi từ Laravel.\"}]','A','Hỏi Backend đối chiếu cặp cấu hình allowed_origins và supports_credentials trong config/cors.php.','[]','{\"backend\": \"[MANH MỐI CHO FE-1] Trích config/cors.php hiện tại của Backend:\\n\'allowed_origins\' => [\'*\'],\\n\'supports_credentials\' => true,\\n\'allowed_methods\' => [\'*\']\"}','2026-12-14 07:10:57','2026-12-14 07:10:57'),(2,'BE-1','backend',2,'Khôi phục Header Xác thực','HTTP Bearer Auth','API Gateway đang lọc nhầm header xác thực nên Sanctum trả về 401 hàng loạt.\nHãy hỏi đồng đội Frontend xem Axios interceptor ở client đang đính kèm token qua tên HTTP Header nào?','text_flag',NULL,'Authorization','Tên header HTTP chuẩn dùng cho Bearer token (bắt đầu bằng Auth...).','[]','{\"frontend\": \"[MANH MỐI CHO BE-1] Đoạn interceptor trong client/src/api/client.js:\\nconst token = localStorage.getItem(\'token\');\\nconfig.headers.Authorization = `Bearer ${token}`;\\n(Client gửi token theo chuẩn HTTP Bearer RFC 6750).\"}','2026-12-14 07:10:57','2026-12-14 07:10:57'),(3,'BOSS-FINAL','boss',3,'Đòn Kết Liễu: Khóa Lõi Gatekeeper','Final Co-op Override','Cả 2 lớp tường lửa đã mở! Lõi Gatekeeper Phantom yêu cầu mã lệnh kết liễu theo mẫu:\nKILL-<MẢNH_FRONTEND>-<MẢNH_BACKEND>\nHai thành viên hãy đọc mảnh mã của nhánh mình trong hộp Dữ kiện đồng đội và ghép lại để hạ Boss (100 HP → 0 HP)!','text_flag',NULL,'KILL-CYBER404-LOCK84','Ghép đúng mẫu KILL-<MẢNH_FE>-<MẢNH_BE> từ 2 mảnh ghép phát riêng cho Frontend và Backend.','[\"FE-1\", \"BE-1\"]','{\"backend\": \"[MẢNH KẾT LIỄU #2 - BACKEND] Mảnh mã của nhánh Backend là: LOCK84 (ghép vào vị trí <MẢNH_BACKEND>).\", \"frontend\": \"[MẢNH KẾT LIỄU #1 - FRONTEND] Mảnh mã của nhánh Frontend là: CYBER404 (ghép vào vị trí <MẢNH_FRONTEND>).\"}','2026-12-14 07:10:57','2026-12-14 07:10:57');
/*!40000 ALTER TABLE `challenges` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping data for table `failed_jobs`
--

LOCK TABLES `failed_jobs` WRITE;
/*!40000 ALTER TABLE `failed_jobs` DISABLE KEYS */;
/*!40000 ALTER TABLE `failed_jobs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping data for table `job_batches`
--

LOCK TABLES `job_batches` WRITE;
/*!40000 ALTER TABLE `job_batches` DISABLE KEYS */;
/*!40000 ALTER TABLE `job_batches` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping data for table `jobs`
--

LOCK TABLES `jobs` WRITE;
/*!40000 ALTER TABLE `jobs` DISABLE KEYS */;
/*!40000 ALTER TABLE `jobs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping data for table `migrations`
--

LOCK TABLES `migrations` WRITE;
/*!40000 ALTER TABLE `migrations` DISABLE KEYS */;
INSERT INTO `migrations` VALUES (1,'0001_01_01_000000_create_users_table',1),(2,'0001_01_01_000001_create_cache_table',1),(3,'0001_01_01_000002_create_jobs_table',1),(4,'2026_11_16_043805_create_personal_access_tokens_table',1),(5,'2026_12_10_000003_create_challenges_table',1),(6,'2026_12_10_000004_create_rooms_table',1),(7,'2026_12_10_000005_create_room_members_table',1),(8,'2026_12_10_000006_create_room_challenge_states_table',1);
/*!40000 ALTER TABLE `migrations` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping data for table `password_reset_tokens`
--

LOCK TABLES `password_reset_tokens` WRITE;
/*!40000 ALTER TABLE `password_reset_tokens` DISABLE KEYS */;
/*!40000 ALTER TABLE `password_reset_tokens` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping data for table `personal_access_tokens`
--

LOCK TABLES `personal_access_tokens` WRITE;
/*!40000 ALTER TABLE `personal_access_tokens` DISABLE KEYS */;
/*!40000 ALTER TABLE `personal_access_tokens` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping data for table `room_challenge_states`
--

LOCK TABLES `room_challenge_states` WRITE;
/*!40000 ALTER TABLE `room_challenge_states` DISABLE KEYS */;
INSERT INTO `room_challenge_states` VALUES (1,1,1,'solved',2,'2026-12-14 01:10:57',1,'2026-12-14 01:11:57','2026-12-14 07:10:57','2026-12-14 07:10:57'),(2,1,2,'solved',1,'2026-12-14 01:10:57',2,'2026-12-14 01:12:57','2026-12-14 07:10:57','2026-12-14 07:10:57'),(3,1,3,'solved',1,'2026-12-14 01:13:17',1,'2026-12-14 01:16:22','2026-12-14 07:10:57','2026-12-14 07:10:57'),(4,2,1,'solved',1,'2026-12-14 03:10:57',3,'2026-12-14 03:11:57','2026-12-14 07:10:57','2026-12-14 07:10:57'),(5,2,2,'solved',1,'2026-12-14 03:10:57',4,'2026-12-14 03:12:57','2026-12-14 07:10:57','2026-12-14 07:10:57'),(6,2,3,'solved',1,'2026-12-14 03:13:17',3,'2026-12-14 03:15:47','2026-12-14 07:10:57','2026-12-14 07:10:57');
/*!40000 ALTER TABLE `room_challenge_states` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping data for table `room_members`
--

LOCK TABLES `room_members` WRITE;
/*!40000 ALTER TABLE `room_members` DISABLE KEYS */;
INSERT INTO `room_members` VALUES (1,1,1,'frontend','2026-12-14 01:07:57','2026-12-14 07:10:57','2026-12-14 07:10:57'),(2,1,2,'backend','2026-12-14 01:07:57','2026-12-14 07:10:57','2026-12-14 07:10:57'),(3,2,3,'frontend','2026-12-14 03:07:57','2026-12-14 07:10:57','2026-12-14 07:10:57'),(4,2,4,'backend','2026-12-14 03:07:57','2026-12-14 07:10:57','2026-12-14 07:10:57');
/*!40000 ALTER TABLE `room_members` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping data for table `rooms`
--

LOCK TABLES `rooms` WRITE;
/*!40000 ALTER TABLE `rooms` DISABLE KEYS */;
INSERT INTO `rooms` VALUES (1,1,'HM-V001','Cyber Ducks','victory',0,1,245,'2026-12-14 01:10:57','2026-12-14 01:20:27','2026-12-14 01:16:22','2026-12-14 07:10:57','2026-12-14 07:10:57'),(2,3,'HM-V002','NullPointer Squad','victory',0,0,310,'2026-12-14 03:10:57','2026-12-14 03:20:57','2026-12-14 03:15:47','2026-12-14 07:10:57','2026-12-14 07:10:57');
/*!40000 ALTER TABLE `rooms` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping data for table `sessions`
--

LOCK TABLES `sessions` WRITE;
/*!40000 ALTER TABLE `sessions` DISABLE KEYS */;
/*!40000 ALTER TABLE `sessions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (1,'Nguyễn Minh Khôi','fe@hackmate.vn','2026-12-14 07:10:57','$2y$12$28hSozq/3C.rkQAVRmONMeXJGHhpVjEDz0wHmyMpJORE8b8GBYY6.',NULL,'2026-12-14 07:10:57','2026-12-14 07:10:57'),(2,'Lê Quang Huy','be@hackmate.vn','2026-12-14 07:10:57','$2y$12$28hSozq/3C.rkQAVRmONMeXJGHhpVjEDz0wHmyMpJORE8b8GBYY6.',NULL,'2026-12-14 07:10:57','2026-12-14 07:10:57'),(3,'Phạm Ngọc Ánh','anh.pham@hackmate.vn','2026-12-14 07:10:57','$2y$12$28hSozq/3C.rkQAVRmONMeXJGHhpVjEDz0wHmyMpJORE8b8GBYY6.',NULL,'2026-12-14 07:10:57','2026-12-14 07:10:57'),(4,'Võ Hoàng Nam','nam.vo@hackmate.vn','2026-12-14 07:10:57','$2y$12$28hSozq/3C.rkQAVRmONMeXJGHhpVjEDz0wHmyMpJORE8b8GBYY6.',NULL,'2026-12-14 07:10:57','2026-12-14 07:10:57');
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-12-14 14:11:30
