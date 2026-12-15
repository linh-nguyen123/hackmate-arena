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
INSERT INTO `challenges` VALUES (1,'FW-L1','OP-FIREWALL','frontend',1,'Lớp 1: Gỡ kẹt CORS & Credentials','CORS & Preflight','Ứng dụng Vite React (http://localhost:5173) gửi request sang API Laravel nhưng bị chặn ngay từ preflight.\nCả 4 lỗi dưới đây đều có thể làm hỏng CORS, hãy hỏi đồng đội Backend xem file `config/cors.php` thực tế đang cấu hình sai đúng cặp thông số nào?','mcq','[{\"key\": \"A\", \"label\": \"allowed_origins đang để [\'*\'] trong khi supports_credentials bật true.\"}, {\"key\": \"B\", \"label\": \"paths thiếu tiền tố \'api/*\' nên route /api/login không nhận header CORS.\"}, {\"key\": \"C\", \"label\": \"allowed_methods chỉ cho phép [\'GET\'] nên preflight OPTIONS và POST bị từ chối.\"}, {\"key\": \"D\", \"label\": \"allowed_headers bị bỏ trống [] nên header Authorization không được phép gửi.\"}]','A','Hỏi Backend đối chiếu 4 dòng paths, allowed_methods, allowed_origins, supports_credentials trong config/cors.php.','[]','{\"backend\": \"[MANH MỐI LỚP 1 — CHO FW-L1]\\nTrích config/cors.php hiện tại của Backend:\\n\'paths\' => [\'api/*\', \'sanctum/csrf-cookie\'],\\n\'allowed_methods\' => [\'*\'],\\n\'allowed_origins\' => [\'*\'],\\n\'allowed_headers\' => [\'*\'],\\n\'supports_credentials\' => true\\n(Đối chiếu từng khóa để báo cho Frontend chọn đúng lỗi đang mắc phải).\"}','2026-12-14 15:28:14','2026-12-14 15:37:44'),(2,'FW-L2','OP-FIREWALL','backend',2,'Lớp 2: Khôi phục Header Xác thực','HTTP Bearer Auth','Lớp 1 đã mở! API Gateway vẫn đang lọc nhầm header xác thực khiến Sanctum trả về 401 hàng loạt.\nHãy hỏi đồng đội Frontend xem Axios interceptor ở client đang đính kèm Bearer token qua tên HTTP Header nào?','text_flag',NULL,'Authorization','Tên HTTP header chuẩn RFC 6750 chứa Bearer token (bắt đầu bằng Auth...).','[\"FW-L1\"]','{\"frontend\": \"[MANH MỐI LỚP 2 — CHO FW-L2]\\nĐoạn interceptor trong client/src/api/client.js:\\nconst token = getStoredToken();\\nconfig.headers.Authorization = `Bearer ${token}`;\\n(Đáp án cần nhập chính xác tên header: Authorization).\"}','2026-12-14 15:28:14','2026-12-14 15:28:14'),(3,'FW-L3','OP-FIREWALL','frontend',3,'Lớp 3: Xác minh Tunnel Reverse Proxy','Reverse Proxy Routing','Lớp 2 đã mở! Lưu lượng SPA sang API vẫn đi qua cổng dự phòng chưa mở khóa.\nHãy hỏi đồng đội Backend mã định danh Tunnel Proxy (`X-Tunnel-Gate`) đang ghi trong log nội bộ để phá Lớp khóa 3 (-25 HP).','text_flag',NULL,'PROXY-5409','Mã gồm tiền tố PROXY- kèm 4 chữ số trong nhật ký Nginx/Backend.','[\"FW-L2\"]','{\"backend\": \"[MANH MỐI LỚP 3 — CHO FW-L3]\\n[nginx-ingress] upstream=127.0.0.1:5000 status=STANDBY\\nX-Tunnel-Gate: PROXY-5409\\n(Đọc nguyên mã PROXY-5409 cho Frontend phá Lớp 3).\"}','2026-12-14 15:28:14','2026-12-14 15:28:14'),(4,'FW-L4','OP-FIREWALL','boss',4,'Lớp 4 (Boss): Khóa Lõi Gatekeeper Phantom','Final Co-op Override','Cả 3 lớp tường lửa đã vỡ (Boss còn 25/100 HP)! Lõi Gatekeeper Phantom yêu cầu mã lệnh kết liễu theo mẫu:\nKILL-<MẢNH_FRONTEND>-<MẢNH_BACKEND>\nHai thành viên hãy đọc mảnh mã riêng của nhánh mình trong hộp Dữ kiện và ghép lại để hạ Boss về 0 HP!','text_flag',NULL,'KILL-CYBER404-LOCK84','Ghép đúng mẫu KILL-<MẢNH_FE>-<MẢNH_BE> từ 2 mảnh khóa phát riêng cho Frontend và Backend.','[\"FW-L3\"]','{\"backend\": \"[MẢNH KẾT LIỄU LỚP 4 — BACKEND] Mảnh mã của nhánh Backend là: LOCK84 (đặt vào <MẢNH_BACKEND>).\", \"frontend\": \"[MẢNH KẾT LIỄU LỚP 4 — FRONTEND] Mảnh mã của nhánh Frontend là: CYBER404 (đặt vào <MẢNH_FRONTEND>).\"}','2026-12-14 15:28:14','2026-12-14 15:37:44'),(5,'TS-L1','OP-TOKENSTORM','frontend',1,'Lớp 1: Ngắt bão Refresh Token 401','Auth Interceptor Loop','Trang Dashboard đang gọi `/api/me` liên tục hàng trăm lần/giây kèm mã lỗi xác thực.\nHãy hỏi đồng đội Backend đọc log `sanctum.log` xem mã lỗi và cơ chế vòng lặp thực sự nằm ở nguyên nhân nào?','mcq','[{\"key\": \"A\", \"label\": \"Server trả 403 Forbidden vì user thiếu quyền admin trên middleware role:host.\"}, {\"key\": \"B\", \"label\": \"Sanctum trả 401 TOKEN_EXPIRED_OR_REVOKED nhưng client retry vô hạn trên /api/me thay vì dọn token.\"}, {\"key\": \"C\", \"label\": \"Server trả 419 CSRF Token Mismatch do hết hạn cookie laravel_session.\"}, {\"key\": \"D\", \"label\": \"Server trả 429 Too Many Requests vì SANCTUM_TOKEN_TTL đặt bằng 0 phút.\"}]','B','Hỏi Backend đọc chính xác HTTP status và reason trong sanctum.log.','[]','{\"backend\": \"[MANH MỐI LỚP 1 — CHO TS-L1]\\n[sanctum.log] endpoint=/api/me status=401\\nreason=TOKEN_EXPIRED_OR_REVOKED (SANCTUM_TOKEN_TTL=10080)\\nclient_retry_burst=412 req/s (client cần xóa token ngay khi gặp 401).\"}','2026-12-14 15:28:14','2026-12-14 15:37:44'),(6,'TS-L2','OP-TOKENSTORM','backend',2,'Lớp 2: Đồng bộ Khóa Tiền tố Token','Token Storage Key','Lớp 1 đã mở! Middleware xác thực cần đối chiếu đúng tên key lưu phiên đang được SPA sử dụng.\nHãy hỏi đồng đội Frontend xem tên khóa lưu trữ phiên (`SESSION_STORAGE_KEY`) trong cấu hình client là gì?','text_flag',NULL,'hm_rt_992','Tên key viết thường dạng hm_rt_... ở màn hình Frontend.','[\"TS-L1\"]','{\"frontend\": \"[MANH MỐI LỚP 2 — CHO TS-L2]\\n// client/src/auth/session.ts\\nexport const SESSION_STORAGE_KEY = \'hm_rt_992\';\\n(Đọc chính xác chuỗi hm_rt_992 cho Backend nhập ở Lớp 2).\"}','2026-12-14 15:28:14','2026-12-14 15:28:14'),(7,'TS-L3','OP-TOKENSTORM','frontend',3,'Lớp 3: Xác thực Chữ ký HMAC Gateway','HMAC Signature','Lớp 2 đã mở! Phiên bản chữ ký `X-HMAC-Version` phía server vừa được xoay vòng.\nHãy hỏi đồng đội Backend mã chữ ký hợp lệ mới nhất để Frontend gắn vào header gửi đi.','text_flag',NULL,'SIG-8821-V2','Chuỗi chữ ký bắt đầu bằng SIG- và kết thúc bằng -V2.','[\"TS-L2\"]','{\"backend\": \"[MANH MỐI LỚP 3 — CHO TS-L3]\\n[hmac-rotator] active_key_id=SIG-8821-V2 status=VERIFIED\\n(Đọc mã SIG-8821-V2 cho Frontend nhập để phá Lớp 3).\"}','2026-12-14 15:28:14','2026-12-14 15:28:14'),(8,'TS-L4','OP-TOKENSTORM','boss',4,'Lớp 4 (Boss): Ngắt Lõi Bão Token','Final Co-op Override','Lớp 3 đã vỡ (Boss còn 25/100 HP)! Nhập lệnh kết liễu Gatekeeper Phantom theo đúng định dạng:\nKILL-<MẢNH_FRONTEND>-<MẢNH_BACKEND>\nHãy trao đổi 2 mảnh khóa ở hộp Dữ kiện của hai nhánh để tung đòn kết liễu!','text_flag',NULL,'KILL-NOVA77-HASH31','Ghép KILL-<MẢNH_FE>-<MẢNH_BE> từ 2 mảnh khóa riêng biệt.','[\"TS-L3\"]','{\"backend\": \"[MẢNH KẾT LIỄU LỚP 4 — BACKEND] Mảnh khóa Backend: HASH31.\", \"frontend\": \"[MẢNH KẾT LIỄU LỚP 4 — FRONTEND] Mảnh khóa Frontend: NOVA77.\"}','2026-12-14 15:28:14','2026-12-14 15:37:44'),(9,'DL-L1','OP-DEADLOCK','frontend',1,'Lớp 1: Xử lý Lỗi Tranh Chấp Ghi Phòng','Concurrency & Pessimistic Lock','Khi 2 người cùng bấm tham gia phòng một lúc, giao diện nhận lỗi 500 từ API.\nHãy hỏi đồng đội Backend đọc mã lỗi SQLSTATE trong log xem MySQL đang gặp sự cố cụ thể nào?','mcq','[{\"key\": \"A\", \"label\": \"SQLSTATE[23000] Duplicate entry (1062) do thiếu kiểm tra idempotent trước khi insert.\"}, {\"key\": \"B\", \"label\": \"SQLSTATE[HY000] Lock wait timeout exceeded (1205) do transaction treo quá 50 giây.\"}, {\"key\": \"C\", \"label\": \"SQLSTATE[40001] Deadlock found (1213) do lockForUpdate() ngược thứ tự giữa rooms và room_members.\"}, {\"key\": \"D\", \"label\": \"SQLSTATE[22001] Data too long (1406) cho cột join_code quá 10 ký tự.\"}]','C','Hỏi Backend xem mã SQLSTATE và Error code MySQL thực tế đang xuất hiện.','[]','{\"backend\": \"[MANH MỐI LỚP 1 — CHO DL-L1]\\nSQLSTATE[40001]: Deadlock found when trying to get lock (Error 1213)\\nCause: Tx1 khóa room_members trước rooms, Tx2 khóa rooms trước room_members.\\nFix: Chuẩn hóa lockForUpdate() theo thứ tự rooms -> room_members.\"}','2026-12-14 15:28:14','2026-12-14 15:37:44'),(10,'DL-L2','OP-DEADLOCK','backend',2,'Lớp 2: Khôi phục Mã Giao dịch Idempotency','Idempotency Key','Lớp 1 đã mở! Giao dịch hàng đợi đang chờ `X-Idempotency-Key` từ client để hoàn tất rollback.\nHãy hỏi đồng đội Frontend mã giao dịch đang hiển thị trong Trace Console của trình duyệt.','text_flag',NULL,'TX-7741','Mã giao dịch bắt đầu bằng TX- và 4 chữ số.','[\"DL-L1\"]','{\"frontend\": \"[MANH MỐI LỚP 2 — CHO DL-L2]\\n[Browser Trace] Pending Request Header:\\nX-Idempotency-Key: TX-7741\\n(Đọc mã TX-7741 cho Backend nhập ở Lớp 2).\"}','2026-12-14 15:28:14','2026-12-14 15:28:14'),(11,'DL-L3','OP-DEADLOCK','frontend',3,'Lớp 3: Giải phóng Hàng Đợi Row Lock','InnoDB Lock Monitor','Lớp 2 đã mở! Một tiến trình treo vẫn đang giữ khóa bản ghi trên MySQL.\nHãy hỏi đồng đội Backend mã lệnh giải phóng khóa (`LOCK-ROW-...`) trong bảng giám sát InnoDB để mở Lớp 3.','text_flag',NULL,'LOCK-ROW-308','Chuỗi mã dạng LOCK-ROW-XXX từ màn hình Backend.','[\"DL-L2\"]','{\"backend\": \"[MANH MỐI LỚP 3 — CHO DL-L3]\\nSHOW ENGINE INNODB STATUS:\\nBlocking Lock Token = LOCK-ROW-308 (trx_state=LOCK WAIT)\\n(Chuyển mã LOCK-ROW-308 cho Frontend phá Lớp 3).\"}','2026-12-14 15:28:14','2026-12-14 15:28:14'),(12,'DL-L4','OP-DEADLOCK','boss',4,'Lớp 4 (Boss): Commit Hạ Lõi Phantom','Final Co-op Override','Lớp 3 đã mở (Boss còn 25/100 HP)! Ghép hai mảnh xác thực theo mẫu:\nKILL-<MẢNH_FRONTEND>-<MẢNH_BACKEND>\nđể đóng transaction cuối cùng và hạ Gatekeeper Phantom về 0 HP!','text_flag',NULL,'KILL-INNO55-COMMIT92','Ghép đúng mẫu KILL-<MẢNH_FE>-<MẢNH_BE> từ hai hộp Dữ kiện.','[\"DL-L3\"]','{\"backend\": \"[MẢNH KẾT LIỄU LỚP 4 — BACKEND] Mảnh khóa Backend: COMMIT92.\", \"frontend\": \"[MẢNH KẾT LIỄU LỚP 4 — FRONTEND] Mảnh khóa Frontend: INNO55.\"}','2026-12-14 15:28:14','2026-12-14 15:37:44'),(13,'CP-L1','OP-CACHEPOISON','frontend',1,'Lớp 1: Chặn Cache Nhầm Dữ Liệu Riêng','HTTP Cache-Control','Người chơi nhánh Backend bỗng thấy trạng thái phòng bị trả về dữ liệu cũ từ edge node.\nHãy hỏi đồng đội Backend đọc response header thực tế của `/state` xem chỉ thị `Cache-Control` nào đang sai?','mcq','[{\"key\": \"A\", \"label\": \"API trả về Cache-Control: public, max-age=300 và bị CDN X-Cache: HIT lưu nhầm dữ liệu riêng.\"}, {\"key\": \"B\", \"label\": \"API trả về Cache-Control: s-maxage=60, must-revalidate thiếu Vary: Authorization.\"}, {\"key\": \"C\", \"label\": \"API gắn ETag cố định nên CDN trả về 304 Not Modified liên tục.\"}, {\"key\": \"D\", \"label\": \"API trả về Pragma: cache kèm Expires lệch múi giờ +07:00.\"}]','A','Hỏi Backend đọc đúng giá trị header Cache-Control và X-Cache trong response.','[]','{\"backend\": \"[MANH MỐI LỚP 1 — CHO CP-L1]\\nHTTP/1.1 200 OK\\nCache-Control: public, max-age=300\\nX-Cache: HIT from edge-node\\n(Đổi sang private, no-store để CDN không cache dữ liệu riêng theo nhánh).\"}','2026-12-14 15:28:14','2026-12-14 15:37:44'),(14,'CP-L2','OP-CACHEPOISON','backend',2,'Lớp 2: Xác Định Tag CDN Bị Nhiễm','CDN Cache Tag','Lớp 1 đã mở! Để xóa cache trên edge node, Backend cần đúng `X-Edge-Tag` mà trình duyệt vừa nhận được.\nHãy hỏi đồng đội Frontend giá trị tag hiển thị trong Network Inspector.','text_flag',NULL,'cdn-419x','Chuỗi tag chữ thường có dạng cdn-xxx ở hộp Dữ kiện của Frontend.','[\"CP-L1\"]','{\"frontend\": \"[MANH MỐI LỚP 2 — CHO CP-L2]\\n[Network Response Header]\\nX-Edge-Tag: cdn-419x\\nAge: 248\\n(Đọc mã cdn-419x cho Backend để xóa đúng cache node).\"}','2026-12-14 15:28:14','2026-12-14 15:28:14'),(15,'CP-L3','OP-CACHEPOISON','frontend',3,'Lớp 3: Kích Hoạt Lệnh Purge Redis','Cache Invalidation','Lớp 2 đã mở! Edge node yêu cầu mã xác nhận Purge từ cụm Redis nội bộ.\nHãy hỏi đồng đội Backend mã xác nhận (`PURGE-...`) đang hiện trên terminal server.','text_flag',NULL,'PURGE-EDGE-640','Mã gồm chữ hoa có dạng PURGE-EDGE-XXX.','[\"CP-L2\"]','{\"backend\": \"[MANH MỐI LỚP 3 — CHO CP-L3]\\nredis-cli> CLUSTER FLUSH_TOKEN\\nToken xác nhận xóa cache: PURGE-EDGE-640\\n(Chuyển mã PURGE-EDGE-640 cho Frontend phá Lớp 3).\"}','2026-12-14 15:28:14','2026-12-14 15:28:14'),(16,'CP-L4','OP-CACHEPOISON','boss',4,'Lớp 4 (Boss): Thanh Tẩy Lõi Cache','Final Co-op Override','Lớp 3 đã vỡ (Boss còn 25/100 HP)! Ghép mã kết liễu theo định dạng:\nKILL-<MẢNH_FRONTEND>-<MẢNH_BACKEND>\ntừ dữ kiện giữ hộ của hai nhánh để đưa Gatekeeper Phantom về 0 HP!','text_flag',NULL,'KILL-FLUX29-REDIS73','Ghép KILL-<MẢNH_FE>-<MẢNH_BE> từ hai mảnh dữ kiện riêng.','[\"CP-L3\"]','{\"backend\": \"[MẢNH KẾT LIỄU LỚP 4 — BACKEND] Mảnh khóa Backend: REDIS73.\", \"frontend\": \"[MẢNH KẾT LIỄU LỚP 4 — FRONTEND] Mảnh khóa Frontend: FLUX29.\"}','2026-12-14 15:28:14','2026-12-14 15:37:44'),(17,'GW-L1','OP-GATEWAY','frontend',1,'Lớp 1: Giải Cứu Cổng API Bị Chặn 429','Rate Limiting & Retry-After','Người chơi bị chặn HTTP 429 Too Many Requests ngay khi mở màn hình phòng đấu.\nHãy hỏi đồng đội Backend kiểm tra cấu hình `RateLimiter` thực tế xem giới hạn đang đặt sai theo khóa nào và bao nhiêu req/phút?','mcq','[{\"key\": \"A\", \"label\": \"RateLimiter giới hạn 5 req/min theo session_id trên toàn bộ route /api/rooms.\"}, {\"key\": \"B\", \"label\": \"Nginx limit_req_zone đặt burst=2 nodelay theo User-Agent của trình duyệt.\"}, {\"key\": \"C\", \"label\": \"ThrottleRequests chặn 20 req/min theo user_id nhưng tính trùng cả request OPTIONS.\"}, {\"key\": \"D\", \"label\": \"RateLimiter::for(\'api\') đang giới hạn 10 req/min gộp chung theo IP proxy ($request->ip()).\"}]','D','Hỏi Backend đọc chính xác dòng Limit::perMinute(...) trong RateLimiter.','[]','{\"backend\": \"[MANH MỐI LỚP 1 — CHO GW-L1]\\nRateLimiter::for(\'api\') -> Limit::perMinute(10)->by($request->ip())\\n[alert] Toàn bộ người chơi sau proxy dùng chung 1 IP nên chạm trần 10 req/min và bị 429.\"}','2026-12-14 15:28:14','2026-12-14 15:37:44'),(18,'GW-L2','OP-GATEWAY','backend',2,'Lớp 2: Mở Khóa Whitelist Gateway','Gateway Whitelist','Lớp 1 đã mở! API Gateway yêu cầu mã phiên client (`X-Client-Gate`) mà Frontend đang nắm giữ.\nHãy hỏi đồng đội Frontend giá trị `X-Client-Gate` để mở Lớp 2 (-25 HP).','text_flag',NULL,'GATE-5120','Mã bắt đầu bằng GATE- kèm 4 chữ số.','[\"GW-L1\"]','{\"frontend\": \"[MANH MỐI LỚP 2 — CHO GW-L2]\\n// client/src/config/gateway.js\\nexport const CLIENT_GATE_CODE = \'GATE-5120\';\\n(Đọc mã GATE-5120 cho Backend nhập ở Lớp 2).\"}','2026-12-14 15:28:14','2026-12-14 15:28:14'),(19,'GW-L3','OP-GATEWAY','frontend',3,'Lớp 3: Xác Minh Webhook Callback','Webhook Secret','Lớp 2 đã mở! Kênh Webhook đồng bộ trạng thái đang đòi mã xác minh phát từ server.\nHãy hỏi đồng đội Backend chuỗi mã Webhook (`HOOK-...`) đang hiện trong log hệ thống.','text_flag',NULL,'HOOK-903B','Mã dạng HOOK-XXXX từ màn hình Backend.','[\"GW-L2\"]','{\"backend\": \"[MANH MỐI LỚP 3 — CHO GW-L3]\\n[webhook-dispatcher] signature_challenge=HOOK-903B\\n(Chuyển mã HOOK-903B cho Frontend để phá Lớp 3).\"}','2026-12-14 15:28:14','2026-12-14 15:28:14'),(20,'GW-L4','OP-GATEWAY','boss',4,'Lớp 4 (Boss): Đóng Cổng Gatekeeper','Final Co-op Override','Lớp 3 đã vỡ (Boss còn 25/100 HP)! Hãy ghép lệnh kết liễu theo mẫu:\nKILL-<MẢNH_FRONTEND>-<MẢNH_BACKEND>\ntừ 2 mảnh dữ kiện của hai nhánh để hạ gục Gatekeeper Phantom!','text_flag',NULL,'KILL-NGINX66-ROUTE18','Ghép KILL-<MẢNH_FE>-<MẢNH_BE> từ hai hộp Dữ kiện.','[\"GW-L3\"]','{\"backend\": \"[MẢNH KẾT LIỄU LỚP 4 — BACKEND] Mảnh khóa Backend: ROUTE18.\", \"frontend\": \"[MẢNH KẾT LIỄU LỚP 4 — FRONTEND] Mảnh khóa Frontend: NGINX66.\"}','2026-12-14 15:28:14','2026-12-14 15:37:44'),(21,'SD-L1','OP-SHADOWDNS','frontend',1,'Lớp 1: Gỡ Chặn Content-Security-Policy','CSP & Connect-Src','Trình duyệt báo lỗi `Refused to connect` khi React gọi sang API Backend dù CORS đã đúng.\nHãy hỏi đồng đội Backend xem header `Content-Security-Policy` đang khóa chính xác chỉ thị nào?','mcq','[{\"key\": \"A\", \"label\": \"Chỉ thị default-src bị đặt \'none\' trong khi thiếu script-src \'self\'.\"}, {\"key\": \"B\", \"label\": \"Chỉ thị connect-src đang đặt là \'none\' nên trình duyệt chặn toàn bộ fetch/Axios gọi API.\"}, {\"key\": \"C\", \"label\": \"Chỉ thị frame-ancestors \'none\' chặn SPA gửi request từ iframe cục bộ.\"}, {\"key\": \"D\", \"label\": \"Chỉ thị upgrade-insecure-requests ép mọi request HTTP sang HTTPS cổng 443.\"}]','B','Hỏi Backend đọc nguyên chuỗi Content-Security-Policy trong security-headers.','[]','{\"backend\": \"[MANH MỐI LỚP 1 — CHO SD-L1]\\n[security-headers]\\nContent-Security-Policy: default-src \'self\'; connect-src \'none\';\\n(connect-src \'none\' chặn toàn bộ XHR/fetch tới API).\"}','2026-12-14 15:28:14','2026-12-14 15:37:44'),(22,'SD-L2','OP-SHADOWDNS','backend',2,'Lớp 2: Đối Chiếu CSP Nonce Của Client','CSP Nonce Verification','Lớp 1 đã mở! Bộ lọc bảo mật cần mã `script-nonce` đang gắn trên thẻ HTML của client để cấp phép thực thi.\nHãy hỏi đồng đội Frontend mã `NONCE-...` đang hiện trên màn hình.','text_flag',NULL,'NONCE-731A','Mã gồm tiền tố NONCE- kèm 4 ký tự chữ-số.','[\"SD-L1\"]','{\"frontend\": \"[MANH MỐI LỚP 2 — CHO SD-L2]\\n<meta name=\\\"csp-nonce\\\" content=\\\"NONCE-731A\\\" />\\n(Đọc mã NONCE-731A cho Backend nhập ở Lớp 2).\"}','2026-12-14 15:28:14','2026-12-14 15:28:14'),(23,'SD-L3','OP-SHADOWDNS','frontend',3,'Lớp 3: Xác Thực Bản Ghi DNS TXT','DNS Record Verification','Lớp 2 đã mở! Tên miền nội bộ cần xác thực bản ghi TXT vừa truy vấn từ DNS Resolver của server.\nHãy hỏi đồng đội Backend mã bản ghi (`DNS-ZONE-...`) để phá Lớp 3 (-25 HP).','text_flag',NULL,'DNS-ZONE-482','Mã bản ghi có dạng DNS-ZONE-XXX từ phía Backend.','[\"SD-L2\"]','{\"backend\": \"[MANH MỐI LỚP 3 — CHO SD-L3]\\ndig TXT _hackmate.internal +short\\n\\\"verify=DNS-ZONE-482\\\"\\n(Chuyển mã DNS-ZONE-482 cho Frontend phá Lớp 3).\"}','2026-12-14 15:28:14','2026-12-14 15:28:14'),(24,'SD-L4','OP-SHADOWDNS','boss',4,'Lớp 4 (Boss): Phá Bóng Ma Shadow DNS','Final Co-op Override','Lớp 3 đã mở (Boss còn 25/100 HP)! Ghép đúng lệnh kết liễu theo mẫu:\nKILL-<MẢNH_FRONTEND>-<MẢNH_BACKEND>\ntừ 2 mảnh khóa ở hộp Dữ kiện của mỗi nhánh để hạ Boss về 0 HP!','text_flag',NULL,'KILL-ZERO88-TLS409','Ghép đúng mẫu KILL-<MẢNH_FE>-<MẢNH_BE> từ hai hộp Dữ kiện.','[\"SD-L3\"]','{\"backend\": \"[MẢNH KẾT LIỄU LỚP 4 — BACKEND] Mảnh khóa Backend: TLS409.\", \"frontend\": \"[MẢNH KẾT LIỄU LỚP 4 — FRONTEND] Mảnh khóa Frontend: ZERO88.\"}','2026-12-14 15:28:14','2026-12-14 15:37:44');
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
INSERT INTO `migrations` VALUES (1,'0001_01_01_000000_create_users_table',1),(2,'0001_01_01_000001_create_cache_table',1),(3,'0001_01_01_000002_create_jobs_table',1),(4,'2026_11_16_043805_create_personal_access_tokens_table',1),(5,'2026_12_10_000003_create_challenges_table',1),(6,'2026_12_10_000004_create_rooms_table',1),(7,'2026_12_10_000005_create_room_members_table',1),(8,'2026_12_10_000006_create_room_challenge_states_table',1),(9,'2026_12_15_000001_add_scenario_code_to_challenges_and_rooms_tables',1);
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
INSERT INTO `room_challenge_states` VALUES (1,1,1,'solved',2,'2026-12-14 09:28:14',1,'2026-12-14 09:28:59','2026-12-14 15:28:14','2026-12-14 15:28:14'),(2,1,2,'solved',1,'2026-12-14 09:28:59',2,'2026-12-14 09:29:44','2026-12-14 15:28:14','2026-12-14 15:28:14'),(3,1,3,'solved',1,'2026-12-14 09:29:44',1,'2026-12-14 09:30:29','2026-12-14 15:28:14','2026-12-14 15:28:14'),(4,1,4,'solved',1,'2026-12-14 09:30:29',1,'2026-12-14 09:33:39','2026-12-14 15:28:14','2026-12-14 15:28:14'),(5,2,5,'solved',1,'2026-12-14 11:28:14',3,'2026-12-14 11:28:59','2026-12-14 15:28:14','2026-12-14 15:28:14'),(6,2,6,'solved',1,'2026-12-14 11:28:59',4,'2026-12-14 11:29:44','2026-12-14 15:28:14','2026-12-14 15:28:14'),(7,2,7,'solved',1,'2026-12-14 11:29:44',3,'2026-12-14 11:30:29','2026-12-14 15:28:14','2026-12-14 15:28:14'),(8,2,8,'solved',1,'2026-12-14 11:30:29',3,'2026-12-14 11:33:04','2026-12-14 15:28:14','2026-12-14 15:28:14'),(9,3,21,'solved',1,'2026-12-14 15:30:45',1,'2026-12-14 15:30:52','2026-12-14 15:30:45','2026-12-14 15:30:52'),(10,3,22,'solved',1,'2026-12-14 15:30:52',2,'2026-12-14 15:31:58','2026-12-14 15:30:45','2026-12-14 15:31:58'),(11,3,23,'solved',1,'2026-12-14 15:31:58',1,'2026-12-14 15:32:14','2026-12-14 15:30:45','2026-12-14 15:32:14'),(12,3,24,'solved',2,'2026-12-14 15:32:14',1,'2026-12-14 15:33:17','2026-12-14 15:30:45','2026-12-14 15:33:17');
/*!40000 ALTER TABLE `room_challenge_states` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping data for table `room_members`
--

LOCK TABLES `room_members` WRITE;
/*!40000 ALTER TABLE `room_members` DISABLE KEYS */;
INSERT INTO `room_members` VALUES (1,1,1,'frontend','2026-12-14 09:25:14','2026-12-14 15:28:14','2026-12-14 15:28:14'),(2,1,2,'backend','2026-12-14 09:25:14','2026-12-14 15:28:14','2026-12-14 15:28:14'),(3,2,3,'frontend','2026-12-14 11:25:14','2026-12-14 15:28:14','2026-12-14 15:28:14'),(4,2,4,'backend','2026-12-14 11:25:14','2026-12-14 15:28:14','2026-12-14 15:28:14'),(5,3,1,'frontend','2026-12-14 15:30:24','2026-12-14 15:30:24','2026-12-14 15:30:24'),(6,3,2,'backend','2026-12-14 15:30:39','2026-12-14 15:30:39','2026-12-14 15:30:39');
/*!40000 ALTER TABLE `room_members` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping data for table `rooms`
--

LOCK TABLES `rooms` WRITE;
/*!40000 ALTER TABLE `rooms` DISABLE KEYS */;
INSERT INTO `rooms` VALUES (1,1,'HM-V001','Cyber Ducks','OP-FIREWALL','victory',0,1,245,'2026-12-14 09:28:14','2026-12-14 09:37:44','2026-12-14 09:33:39','2026-12-14 15:28:14','2026-12-14 15:28:14'),(2,3,'HM-V002','NullPointer Squad','OP-TOKENSTORM','victory',0,0,310,'2026-12-14 11:28:14','2026-12-14 11:38:14','2026-12-14 11:33:04','2026-12-14 15:28:14','2026-12-14 15:28:14'),(3,1,'HM-PPCW','cyber4','OP-SHADOWDNS','victory',0,1,418,'2026-12-14 15:30:45','2026-12-14 15:40:15','2026-12-14 15:33:17','2026-12-14 15:30:24','2026-12-14 15:33:17');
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
INSERT INTO `users` VALUES (1,'Nguyễn Minh Khôi','fe@hackmate.vn','2026-12-14 15:28:13','$2y$12$LBjlmM7E3/CAIUNy4D0jZ.Yi6Lr4wtL8/MD/.jZhA/tJ6vNaTuBfy',NULL,'2026-12-14 15:28:13','2026-12-14 15:28:13'),(2,'Lê Quang Huy','be@hackmate.vn','2026-12-14 15:28:14','$2y$12$LBjlmM7E3/CAIUNy4D0jZ.Yi6Lr4wtL8/MD/.jZhA/tJ6vNaTuBfy',NULL,'2026-12-14 15:28:14','2026-12-14 15:28:14'),(3,'Phạm Ngọc Ánh','anh.pham@hackmate.vn','2026-12-14 15:28:14','$2y$12$LBjlmM7E3/CAIUNy4D0jZ.Yi6Lr4wtL8/MD/.jZhA/tJ6vNaTuBfy',NULL,'2026-12-14 15:28:14','2026-12-14 15:28:14'),(4,'Võ Hoàng Nam','nam.vo@hackmate.vn','2026-12-14 15:28:14','$2y$12$LBjlmM7E3/CAIUNy4D0jZ.Yi6Lr4wtL8/MD/.jZhA/tJ6vNaTuBfy',NULL,'2026-12-14 15:28:14','2026-12-14 15:28:14');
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

-- Dump completed on 2026-12-14 22:37:44
