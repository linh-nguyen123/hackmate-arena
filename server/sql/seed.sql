-- MySQL dump 10.13  Distrib 8.4.13, for Linux (x86_64)
--
-- Host: localhost    Database: hackmate
-- ------------------------------------------------------
-- Server version	8.4.13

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
-- Dumping data for table `campaigns`
--

LOCK TABLES `campaigns` WRITE;
/*!40000 ALTER TABLE `campaigns` DISABLE KEYS */;
INSERT INTO `campaigns` VALUES (1,'Khủng hoảng Cổng API: Operation Firewall','operation-firewall-2p','Tường lửa nội bộ bị đảo cấu hình khiến ứng dụng React mất kết nối hoàn toàn với API Laravel. Hai kỹ sư Frontend và Backend phải trao đổi log thực tế để mở khóa liên hoàn và hạ Gatekeeper Phantom trong 10 phút.','easy',2,'[\"frontend\", \"backend\"]',600,30,'Gatekeeper Phantom',500,'2026-12-11 01:49:01','2026-12-11 01:49:01'),(2,'Sự cố Production: Zero-Day Core','zero-day-core-3p','Mã độc zero-day tấn công đồng loạt tầng giao diện React, API Laravel và MySQL Production. Ba chuyên gia Frontend, Backend và DB & Security phải phối hợp giải mã xoay vòng 3 nhánh để tiêu diệt Zero-Day Core trong 15 phút.','hard',3,'[\"frontend\", \"backend\", \"db_security\"]',900,30,'Zero-Day Core',900,'2026-12-11 01:49:01','2026-12-11 01:49:01');
/*!40000 ALTER TABLE `campaigns` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping data for table `challenges`
--

LOCK TABLES `challenges` WRITE;
/*!40000 ALTER TABLE `challenges` DISABLE KEYS */;
INSERT INTO `challenges` VALUES (1,1,'FE-1','frontend',1,'Gỡ kẹt CORS & Credentials','CORS & Preflight','Ứng dụng Vite React (http://localhost:5173) gửi request kèm `withCredentials: true` sang API Laravel nhưng bị trình duyệt chặn hoàn toàn.\nHãy hỏi đồng đội Backend xem file `config/cors.php` hiện tại đang cấu hình sai ở điểm nào?','mcq','[{\"key\": \"A\", \"label\": \"Không được đặt allowed_origins là \'*\' khi supports_credentials đang bật true; phải khai báo rõ origin (vd: http://localhost:5173).\"}, {\"key\": \"B\", \"label\": \"Phải đổi mọi request GET thành POST trong Axios để trình duyệt bỏ qua kiểm tra CORS.\"}, {\"key\": \"C\", \"label\": \"Trình duyệt chặn localhost ở cổng 5173 nếu không bật chứng chỉ HTTPS.\"}, {\"key\": \"D\", \"label\": \"Thiếu header Content-Length trong phản hồi từ Laravel.\"}]','A','Hỏi Backend đối chiếu cặp cấu hình allowed_origins và supports_credentials trong config/cors.php.','[]','{\"backend\": \"[MANH MỐI CHO FE-1] Trích config/cors.php hiện tại của Backend:\\n\'allowed_origins\' => [\'*\'],\\n\'supports_credentials\' => true,\\n\'allowed_methods\' => [\'*\']\"}',NULL,0,'2026-12-11 01:49:01','2026-12-11 01:49:01'),(2,1,'BE-1','backend',2,'Khôi phục Header Xác thực','HTTP Bearer Auth','API Gateway đang lọc nhầm header xác thực nên Sanctum trả về 401 hàng loạt.\nHãy hỏi đồng đội Frontend xem Axios interceptor ở client đang đính kèm token qua tên HTTP Header nào?','text_flag',NULL,'Authorization|||Authorization: Bearer <token>|||Authorization: Bearer','Tên header HTTP chuẩn dùng cho Bearer token (bắt đầu bằng Auth...).','[]','{\"frontend\": \"[MANH MỐI CHO BE-1] Đoạn interceptor trong client/src/api/client.js:\\nconst token = localStorage.getItem(\'token\');\\nconfig.headers.Authorization = `Bearer ${token}`;\\n(Client gửi token theo chuẩn HTTP Bearer RFC 6750).\"}',NULL,0,'2026-12-11 01:49:01','2026-12-11 01:49:01'),(3,1,'FE-2','frontend',3,'Giải mã Cổng Kết nối War Room','API Gateway & Port','Màn hình War Room yêu cầu nhập mã cổng kết nối theo đúng định dạng:\nGATE-<PORT>-<CODENAME>\nHãy hỏi đồng đội Backend thông tin cổng Laravel đang chạy và codename trong log gateway nội bộ.','text_flag',NULL,'GATE-5000-COMMANDER|||5000-COMMANDER','Ghép giá trị port và codename từ log GATEWAY_BOOT / GATEWAY_TAG mà Backend vừa mở được.','[\"FE-1\", \"BE-1\"]','{\"backend\": \"[MANH MỐI CHO FE-2] Trích log Gateway nội bộ của Backend:\\n[GATEWAY_BOOT] upstream_port=5000\\n[GATEWAY_TAG] codename=COMMANDER\\n-> Chuỗi kết nối đầy đủ: GATE-5000-COMMANDER\"}',NULL,0,'2026-12-11 01:49:01','2026-12-11 01:49:01'),(4,1,'BE-2','backend',4,'Chuẩn hóa Validation Response','Laravel HTTP 422','Form đăng nhập React không hiển thị được lỗi trường dữ liệu từ server.\nHỏi đồng đội Frontend xem code Axios đang bắt HTTP status code và cấu trúc JSON lỗi nào?','mcq','[{\"key\": \"A\", \"label\": \"HTTP 400 với JSON { \\\"ok\\\": false, \\\"errText\\\": \\\"...\\\" }\"}, {\"key\": \"B\", \"label\": \"HTTP 422 với JSON { \\\"message\\\": \\\"...\\\", \\\"errors\\\": { ... } }\"}, {\"key\": \"C\", \"label\": \"HTTP 200 với JSON { \\\"status\\\": \\\"validation_failed\\\" }\"}, {\"key\": \"D\", \"label\": \"HTTP 500 trả về toàn bộ HTML stack trace\"}]','B','Đối chiếu đúng status code và 2 thuộc tính JSON mà Frontend đang đọc trong khối catch.','[\"FE-1\", \"BE-1\"]','{\"frontend\": \"[MANH MỐI CHO BE-2] Trích code bắt lỗi trong LoginPage.jsx của Frontend:\\nconst msg = err.response?.data?.message;\\nconst fieldErrors = err.response?.data?.errors;\\nif (err.response?.status === 422) { ... }\"}',NULL,0,'2026-12-11 01:49:01','2026-12-11 01:49:01'),(5,1,'BOSS-1FE','frontend',5,'Phá khiên Boss 1: Chặn XSS & CSP','XSS & Content-Security-Policy','Gatekeeper Phantom đang chèn thẻ `<script>alert(1)</script>` vào luồng chat đội.\nHỏi Backend chính sách Content-Security-Policy đang bật trên server và chọn cách render an toàn phía React?','mcq','[{\"key\": \"A\", \"label\": \"Dùng dangerouslySetInnerHTML cho mọi tin nhắn và thêm unsafe-inline vào CSP.\"}, {\"key\": \"B\", \"label\": \"Render chuỗi thuần qua JSX {event.message} để React tự escape, kết hợp CSP của server chặn inline script.\"}, {\"key\": \"C\", \"label\": \"Lưu tin nhắn vào localStorage rồi chạy eval() để hiển thị.\"}, {\"key\": \"D\", \"label\": \"Tắt hẳn header Content-Security-Policy trên Laravel.\"}]','B','Kết hợp cơ chế auto-escape mặc định của JSX với header CSP chặn inline script từ Backend.','[\"FE-2\", \"BE-2\"]','{\"backend\": \"[MANH MỐI CHO BOSS-1FE] Trích header bảo mật của Backend:\\nContent-Security-Policy: default-src \'self\'; script-src \'self\'\\n(Server cấm tuyệt đối inline script / unsafe-inline).\"}',1,150,'2026-12-11 01:49:01','2026-12-11 01:49:01'),(6,1,'BOSS-1BE','backend',6,'Phá khiên Boss 2: Khóa Race Condition','DB Transaction & Row Lock','Boss lợi dụng 2 request gửi đồng thời để gây sai lệch HP và bỏ qua bước kiểm tra.\nHỏi Frontend log bất thường khi bấm song song và chọn giải pháp chuẩn trong Laravel?','mcq','[{\"key\": \"A\", \"label\": \"Chèn sleep(2) trước khi cập nhật MySQL.\"}, {\"key\": \"B\", \"label\": \"Bọc toàn bộ logic chấm bài trong DB::transaction(...) kết hợp ->lockForUpdate() trên room và challenge state.\"}, {\"key\": \"C\", \"label\": \"Chuyển trạng thái phòng ra biến global PHP thay vì dùng MySQL.\"}, {\"key\": \"D\", \"label\": \"Bỏ kiểm tra trạng thái unlocked trước khi trừ HP Boss.\"}]','B','Cần khóa dòng dữ liệu (pessimistic lock) trong một database transaction của InnoDB.','[\"FE-2\", \"BE-2\"]','{\"frontend\": \"[MANH MỐI CHO BOSS-1BE] Log kiểm thử tải từ Frontend:\\nKhi 2 thành viên bấm gửi gần như cùng lúc (t=12.004s), boss_hp bị trừ trùng 2 lần vì request đọc trạng thái cũ trước khi transaction trước kịp commit.\"}',1,150,'2026-12-11 01:49:01','2026-12-11 01:49:01'),(7,1,'BOSS-FINAL','boss',7,'Đòn Kết Liễu: Khóa Lõi Gatekeeper','Final Override Key','Cả 2 khiên đã vỡ! Lõi Gatekeeper Phantom yêu cầu mã lệnh kết liễu theo mẫu:\nKILL-<MẢNH_FRONTEND>-<MẢNH_BACKEND>\nCả hai thành viên hãy đọc mảnh mã của nhánh mình trong hộp Dữ kiện đồng đội và ghép lại để tiêu diệt Boss!','text_flag',NULL,'KILL-CYBER404-LOCK84|||CYBER404-LOCK84','Ghép đúng mẫu KILL-<MẢNH_FE>-<MẢNH_BE> từ 2 mảnh ghép phát riêng cho Frontend và Backend.','[\"BOSS-1FE\", \"BOSS-1BE\"]','{\"backend\": \"[MẢNH KẾT LIỄU #2 - BACKEND] Mảnh mã của nhánh Backend là: LOCK84 (ghép vào vị trí <MẢNH_BACKEND>).\", \"frontend\": \"[MẢNH KẾT LIỄU #1 - FRONTEND] Mảnh mã của nhánh Frontend là: CYBER404 (ghép vào vị trí <MẢNH_FRONTEND>).\"}',2,200,'2026-12-11 01:49:01','2026-12-11 01:49:01'),(8,2,'FE-1','frontend',1,'Dập Bão Request Polling','React Polling & Cleanup','Khi mạng chập chờn, trang War Room bắn quá nhiều request trùng lặp.\nHỏi đồng đội DB & Security log cảnh báo tần suất kết nối, rồi chọn cách cài đặt polling an toàn nhất trong React?','mcq','[{\"key\": \"A\", \"label\": \"Dùng setInterval(fetchState, 200) và không cần dọn dẹp khi rời trang.\"}, {\"key\": \"B\", \"label\": \"Dùng setTimeout đệ quy (1000ms) sau khi request trước kết thúc, kèm clearTimeout khi unmount useEffect.\"}, {\"key\": \"C\", \"label\": \"Gọi trực tiếp fetchState() bên trong thân hàm render của component.\"}, {\"key\": \"D\", \"label\": \"Chạy vòng lặp while(true) gọi Axios liên tục.\"}]','B','Chỉ đặt lịch lần poll tiếp theo sau khi request hiện tại đã xong, và cleanup trong useEffect.','[]','{\"db_security\": \"[MANH MỐI CHO FE-1] Giám sát MySQL phát hiện tới 18 request/giây từ một tab trình duyệt vì setInterval tiếp tục xếp hàng khi request cũ chưa trả về.\"}',NULL,0,'2026-12-11 01:49:01','2026-12-11 01:49:01'),(9,2,'BE-1','backend',2,'Xử lý N+1 Query API State','Eloquent Eager Loading','Endpoint GET /api/rooms/{code}/state bị chậm bất thường.\nHỏi đồng đội Frontend triệu chứng đo được và chọn cách tối ưu truy vấn đúng trong Laravel Eloquent?','mcq','[{\"key\": \"A\", \"label\": \"Dùng eager loading ->with([\'campaign\', \'members.user\', \'challengeStates.challenge\']) để nạp 1 lượt.\"}, {\"key\": \"B\", \"label\": \"Thêm sleep(0) giữa mỗi vòng lặp foreach để giảm tải CPU.\"}, {\"key\": \"C\", \"label\": \"Xóa toàn bộ khóa ngoại trong MySQL để query nhanh hơn.\"}, {\"key\": \"D\", \"label\": \"Chuyển danh sách thử thách sang lưu tạm trong session cookie.\"}]','A','Giải bài toán N+1 bằng Eager Loading các quan hệ cần thiết trước khi serialize JSON.','[]','{\"frontend\": \"[MANH MỐI CHO BE-1] Dữ liệu từ Frontend cho thấy GET /api/rooms/{code}/state mất tới 900ms khi phòng có nhiều ải do server lặp truy vấn từng challenge trong vòng foreach.\"}',NULL,0,'2026-12-11 01:49:01','2026-12-11 01:49:01'),(10,2,'DB-1','db_security',3,'Chặn đứng SQL Injection','SQL Injection Defense','Kẻ tấn công đang thử payload `\' OR 1=1 --` vào ô mã phòng.\nHỏi đồng đội Backend đoạn query bị lỗi đang viết ra sao, và nhập tên cơ chế chuẩn của MySQL/PDO giúp tách biệt cú pháp SQL với tham số người dùng (tiếng Anh).','text_flag',NULL,'prepared statement|||prepared statements|||parameter binding|||parameterized query','Cơ chế biên dịch trước câu lệnh SQL với placeholder ? hoặc :code (Prepared ... / Parameter ...).','[]','{\"backend\": \"[MANH MỐI CHO DB-1] Nhật ký kiểm tra mã nguồn từ Backend:\\nĐoạn truy vấn đang bị chèn payload `\' OR 1=1 --` là:\\nDB::select(\\\"SELECT * FROM rooms WHERE join_code = \'\\\" . $code . \\\"\'\\\");\\nCần thay nối chuỗi bằng cơ chế gì?\"}',NULL,0,'2026-12-11 01:49:01','2026-12-11 01:49:01'),(11,2,'FE-2','frontend',4,'Đồng bộ Đồng hồ Không Lệch Giờ','Server Clock Sync','Đồng hồ máy cá nhân bị lệch múi giờ so với server.\nHỏi đồng đội DB & Security hai mốc `server_now` và `ends_at` đang ghi nhận trong hệ thống, rồi nhập chính xác số giây còn lại của đội (ví dụ: 180).','text_flag',NULL,'300|||300s','Lấy hiệu (ends_at - server_now) quy đổi ra tổng số giây.','[\"FE-1\", \"DB-1\"]','{\"db_security\": \"[MANH MỐI CHO FE-2] Dữ liệu mốc thời gian từ DB:\\nserver_now = 2026-12-10 14:10:00\\nends_at    = 2026-12-10 14:15:00\\nHãy tính chính xác số giây còn lại giữa 2 mốc này.\"}',NULL,0,'2026-12-11 01:49:01','2026-12-11 01:49:01'),(12,2,'BE-2','backend',5,'Bịt Lỗ Hổng IDOR Phòng Chơi','Authorization & IDOR','Kẻ lạ mặt đang dò join_code của đội khác để xem trộm dữ liệu.\nHỏi Frontend dấu hiệu phát hiện trên Network tab và chọn biện pháp kiểm tra quyền đúng ở Controller?','mcq','[{\"key\": \"A\", \"label\": \"Chỉ ẩn liên kết phòng trên thanh điều hướng React.\"}, {\"key\": \"B\", \"label\": \"Truy vấn RoomMember theo (room_id, auth()->id()); nếu không tồn tại thì trả ngay 403 Forbidden.\"}, {\"key\": \"C\", \"label\": \"Đặt join_code là số nguyên tăng dần 1, 2, 3.\"}, {\"key\": \"D\", \"label\": \"Vẫn trả 200 OK nhưng xóa trường team_name.\"}]','B','Luôn kiểm tra quyền sở hữu/thành viên (membership check) phía server trước khi trả dữ liệu.','[\"BE-1\", \"FE-1\"]','{\"frontend\": \"[MANH MỐI CHO BE-2] Dữ liệu tab Network từ Frontend:\\nChỉ cần đổi join_code trên URL GET /api/rooms/HM-9999/state bằng Bearer token của một user ngoài phòng là vẫn xem được thông tin nếu server không kiểm tra tư cách thành viên.\"}',NULL,0,'2026-12-11 01:49:01','2026-12-11 01:49:01'),(13,2,'DB-2','db_security',6,'Khóa Nhánh Duy Nhất Trong MySQL','Composite UNIQUE Index','Hỏi đồng đội Backend yêu cầu nghiệp vụ của bảng `room_members`.\nNhập tên loại ràng buộc/chỉ mục trong MySQL 8.4 trên cặp cột `(room_id, branch_code)` giúp cấm 2 người chọn trùng nhánh nhưng vẫn cho phép nhiều hàng mang `NULL` cùng lúc.','text_flag',NULL,'unique|||unique key|||unique index|||composite unique','Trong MySQL 8.4, loại chỉ mục duy nhất (UNIQUE ...) vẫn cho phép nhiều giá trị NULL trong cùng cột.','[\"DB-1\", \"BE-1\"]','{\"backend\": \"[MANH MỐI CHO DB-2] Nghiệp vụ sảnh Lobby từ Backend:\\nNhiều người mới vào phòng cùng giữ branch_code = NULL chưa chọn nhánh, nhưng trong cùng 1 phòng tối đa chỉ 1 người giữ một nhánh thật (vd \'frontend\'). Cần đặt ràng buộc nào trên cặp (room_id, branch_code)?\"}',NULL,0,'2026-12-11 01:49:01','2026-12-11 01:49:01'),(14,2,'BOSS-1FE','frontend',7,'Phá khiên Boss 1: Xử lý Phiên Hết Hạn (401)','Axios 401 Interceptor','Zero-Day Core vừa thu hồi toàn bộ Sanctum token trên server.\nHỏi đồng đội Backend mã lỗi middleware trả về và chọn cách xử lý sạch sẽ ở Axios Response Interceptor?','mcq','[{\"key\": \"A\", \"label\": \"Giữ token cũ trong localStorage và thử gọi lại API vô hạn lần.\"}, {\"key\": \"B\", \"label\": \"Khi gặp 401 Unauthorized (ngoài /login, /register), xóa token khỏi localStorage và điều hướng về /login.\"}, {\"key\": \"C\", \"label\": \"Chuyển request sang phương thức PUT để vượt qua middleware.\"}, {\"key\": \"D\", \"label\": \"Ẩn thông báo lỗi và giữ nguyên màn hình cũ.\"}]','B','Xóa token hết hạn khỏi bộ nhớ trình duyệt và đưa người dùng về trang đăng nhập.','[\"FE-2\", \"BE-2\", \"DB-2\"]','{\"backend\": \"[MANH MỐI CHO BOSS-1FE] Phản hồi từ Sanctum Auth Middleware của Backend:\\nHTTP/1.1 401 Unauthorized\\n{\\\"message\\\": \\\"Unauthenticated.\\\"}\"}',1,200,'2026-12-11 01:49:01','2026-12-11 01:49:01'),(15,2,'BOSS-1BE','backend',8,'Phá khiên Boss 2: Chống Soi F12','Eloquent #[Hidden] & Intel Filtering','Hỏi đồng đội DB & Security kết quả kiểm tra gói tin JSON qua Network/Audit.\nChọn giải pháp đúng chuẩn Laravel 13 để bảo vệ đáp án và dữ kiện bất đối xứng?','mcq','[{\"key\": \"A\", \"label\": \"Chỉ ẩn đáp án trên React bằng thuộc tính CSS display: none.\"}, {\"key\": \"B\", \"label\": \"Khai báo #[Hidden([\'correct_answer\', \'intel_map\'])] trên Challenge và lọc riêng held_intel theo branch_code của user.\"}, {\"key\": \"C\", \"label\": \"Mã hóa Base64 toàn bộ correct_answer trước khi gửi xuống trình duyệt.\"}, {\"key\": \"D\", \"label\": \"Đổi tên cột correct_answer thành secret_text khi trả JSON.\"}]','B','Chặn serialize cột nhạy cảm ở Model và chỉ trả dữ kiện thuộc nhánh của người gọi ở server.','[\"FE-2\", \"BE-2\", \"DB-2\"]','{\"db_security\": \"[MANH MỐI CHO BOSS-1BE] Cảnh báo Security Audit khi kiểm tra JSON payload từ API state:\\nNếu Model Challenge serialize toàn bộ cột ra JSON thì người chơi mở DevTools F12 sẽ đọc được cả đáp án (correct_answer) lẫn manh mối của nhánh khác (intel_map)!\"}',1,200,'2026-12-11 01:49:01','2026-12-11 01:49:01'),(16,2,'BOSS-1DB','db_security',9,'Phá khiên Boss 3: Toàn vẹn Lịch sử Trận đấu','Foreign Key Referential Action','Hỏi đồng đội Frontend báo cáo sự cố khi xóa một tài khoản user test khỏi hệ thống.\nChọn hành vi khóa ngoại đúng cho cột `solved_by_user_id` (`room_challenge_states`) và `user_id` (`room_events`)?','mcq','[{\"key\": \"A\", \"label\": \"ON DELETE CASCADE để tự động xóa hết nhật ký trận đấu liên quan.\"}, {\"key\": \"B\", \"label\": \"ON DELETE SET NULL (nullable + nullOnDelete) để giữ nguyên lịch sử trận đấu.\"}, {\"key\": \"C\", \"label\": \"Bỏ luôn khóa ngoại trên 2 bảng để khỏi bị lỗi.\"}, {\"key\": \"D\", \"label\": \"Đổi giá trị user_id thành 0 khi xóa user.\"}]','B','Muốn xóa bản ghi cha mà bản ghi con lịch sử vẫn tồn tại thì cột FK cần nullable và dùng SET NULL.','[\"FE-2\", \"BE-2\", \"DB-2\"]','{\"frontend\": \"[MANH MỐI CHO BOSS-1DB] Báo cáo sự cố từ Frontend khi hiển thị Bảng xếp hạng:\\nSau khi Admin xóa một tài khoản user test, màn hình Result mất sạch dữ liệu người đã giải và nhật ký room_events của cả đội nếu DB dùng CASCADE.\"}',1,200,'2026-12-11 01:49:01','2026-12-11 01:49:01'),(17,2,'BOSS-FINAL','boss',10,'Đòn Kết Liễu: Vá Lõi Zero-Day Core','Final Synchronized Patch','Ba lớp khiên đã sập! Cả 3 thành viên hãy trao đổi đủ 3 mảnh mã vá lỗi đang hiển thị trong hộp Dữ kiện đồng đội và ghép lại theo mẫu:\n<MẢNH_FE>-<MẢNH_BE>-<MẢNH_DB>','text_flag',NULL,'ZERO-PATCH-2026','Ghép 3 mảnh của Frontend, Backend và DB & Security cách nhau bởi dấu gạch ngang (-).','[\"BOSS-1FE\", \"BOSS-1BE\", \"BOSS-1DB\"]','{\"backend\": \"[MẢNH VÁ #2 - BACKEND] Phần giữa của mã kết liễu: PATCH\", \"frontend\": \"[MẢNH VÁ #1 - FRONTEND] Phần đầu của mã kết liễu: ZERO\", \"db_security\": \"[MẢNH VÁ #3 - DB & SECURITY] Phần cuối của mã kết liễu: 2026\"}',2,300,'2026-12-11 01:49:01','2026-12-11 01:49:01');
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
INSERT INTO `migrations` VALUES (1,'0001_01_01_000000_create_users_table',1),(2,'0001_01_01_000001_create_cache_table',1),(3,'0001_01_01_000002_create_jobs_table',1),(4,'2026_11_16_043805_create_personal_access_tokens_table',1),(5,'2026_12_10_000001_add_preferred_role_to_users_table',1),(6,'2026_12_10_000002_create_campaigns_table',1),(7,'2026_12_10_000003_create_challenges_table',1),(8,'2026_12_10_000004_create_rooms_table',1),(9,'2026_12_10_000005_create_room_members_table',1),(10,'2026_12_10_000006_create_room_challenge_states_table',1),(11,'2026_12_10_000007_create_room_events_table',1);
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
INSERT INTO `room_challenge_states` VALUES (1,1,1,'solved',1,'2026-12-10 19:49:21',1,'2026-12-10 19:49:46','2026-12-11 01:49:01','2026-12-11 01:49:01'),(2,1,2,'solved',1,'2026-12-10 19:49:41',2,'2026-12-10 19:50:06','2026-12-11 01:49:01','2026-12-11 01:49:01'),(3,1,3,'solved',1,'2026-12-10 19:50:01',1,'2026-12-10 19:50:26','2026-12-11 01:49:01','2026-12-11 01:49:01'),(4,1,4,'solved',1,'2026-12-10 19:50:21',2,'2026-12-10 19:50:46','2026-12-11 01:49:01','2026-12-11 01:49:01'),(5,1,5,'solved',1,'2026-12-10 19:50:41',1,'2026-12-10 19:51:06','2026-12-11 01:49:01','2026-12-11 01:49:01'),(6,1,6,'solved',1,'2026-12-10 19:51:01',2,'2026-12-10 19:51:26','2026-12-11 01:49:01','2026-12-11 01:49:01'),(7,1,7,'solved',1,'2026-12-10 19:51:21',1,'2026-12-10 19:51:46','2026-12-11 01:49:01','2026-12-11 01:49:01'),(8,2,1,'solved',1,'2026-12-10 21:49:21',4,'2026-12-10 21:49:46','2026-12-11 01:49:01','2026-12-11 01:49:01'),(9,2,2,'solved',1,'2026-12-10 21:49:41',5,'2026-12-10 21:50:06','2026-12-11 01:49:01','2026-12-11 01:49:01'),(10,2,3,'solved',1,'2026-12-10 21:50:01',4,'2026-12-10 21:50:26','2026-12-11 01:49:01','2026-12-11 01:49:01'),(11,2,4,'solved',1,'2026-12-10 21:50:21',5,'2026-12-10 21:50:46','2026-12-11 01:49:01','2026-12-11 01:49:01'),(12,2,5,'solved',1,'2026-12-10 21:50:41',4,'2026-12-10 21:51:06','2026-12-11 01:49:01','2026-12-11 01:49:01'),(13,2,6,'solved',1,'2026-12-10 21:51:01',5,'2026-12-10 21:51:26','2026-12-11 01:49:01','2026-12-11 01:49:01'),(14,2,7,'solved',1,'2026-12-10 21:51:21',4,'2026-12-10 21:51:46','2026-12-11 01:49:01','2026-12-11 01:49:01'),(15,3,8,'solved',1,'2026-12-10 23:49:21',1,'2026-12-10 23:49:46','2026-12-11 01:49:01','2026-12-11 01:49:01'),(16,3,9,'solved',1,'2026-12-10 23:49:41',2,'2026-12-10 23:50:06','2026-12-11 01:49:01','2026-12-11 01:49:01'),(17,3,10,'solved',1,'2026-12-10 23:50:01',3,'2026-12-10 23:50:26','2026-12-11 01:49:01','2026-12-11 01:49:01'),(18,3,11,'solved',1,'2026-12-10 23:50:21',1,'2026-12-10 23:50:46','2026-12-11 01:49:01','2026-12-11 01:49:01'),(19,3,12,'solved',1,'2026-12-10 23:50:41',2,'2026-12-10 23:51:06','2026-12-11 01:49:01','2026-12-11 01:49:01'),(20,3,13,'solved',1,'2026-12-10 23:51:01',3,'2026-12-10 23:51:26','2026-12-11 01:49:01','2026-12-11 01:49:01'),(21,3,14,'solved',1,'2026-12-10 23:51:21',1,'2026-12-10 23:51:46','2026-12-11 01:49:01','2026-12-11 01:49:01'),(22,3,15,'solved',1,'2026-12-10 23:51:41',2,'2026-12-10 23:52:06','2026-12-11 01:49:01','2026-12-11 01:49:01'),(23,3,16,'solved',1,'2026-12-10 23:52:01',3,'2026-12-10 23:52:26','2026-12-11 01:49:01','2026-12-11 01:49:01'),(24,3,17,'solved',1,'2026-12-10 23:52:21',1,'2026-12-10 23:52:46','2026-12-11 01:49:01','2026-12-11 01:49:01');
/*!40000 ALTER TABLE `room_challenge_states` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping data for table `room_events`
--

LOCK TABLES `room_events` WRITE;
/*!40000 ALTER TABLE `room_events` DISABLE KEYS */;
INSERT INTO `room_events` VALUES (1,1,NULL,'system','Đội Cyber Ducks đã khởi chạy chiến dịch Operation Firewall.',NULL,'2026-12-10 19:49:01'),(2,1,1,'signal_clue','[FE -> BE] Client đang gửi Authorization: Bearer <token>.',NULL,'2026-12-10 19:49:36'),(3,1,2,'solve','Lê Quang Huy đã giải xong BE-1.',NULL,'2026-12-10 19:49:59'),(4,1,1,'wrong_penalty','Nguyễn Minh Khôi trả lời sai FE-2 (-30s thời gian chung).',NULL,'2026-12-10 19:51:06'),(5,1,2,'boss_hit','Lê Quang Huy phá khiên BOSS-1BE (-150 HP).',NULL,'2026-12-10 19:52:51'),(6,1,1,'boss_hit','Đội Cyber Ducks hạ gục Gatekeeper Phantom bằng BOSS-FINAL (-200 HP). Chiến thắng!',NULL,'2026-12-10 19:54:26'),(7,2,NULL,'system','Đội NullPointer Squad đã khởi chạy chiến dịch Operation Firewall.',NULL,'2026-12-10 21:49:01'),(8,2,4,'solve','Phạm Ngọc Ánh đã giải xong FE-1.',NULL,'2026-12-10 21:49:43'),(9,2,5,'solve','Võ Hoàng Nam đã giải xong BE-2.',NULL,'2026-12-10 21:50:59'),(10,2,4,'boss_hit','Đội NullPointer Squad tiêu diệt Gatekeeper Phantom (0 lỗi)!',NULL,'2026-12-10 21:53:51'),(11,3,NULL,'system','Đội ZeroDay Slayers đã khởi chạy chiến dịch Zero-Day Core.',NULL,'2026-12-10 23:49:01'),(12,3,3,'signal_clue','[DB -> FE] server_now=14:10:00, ends_at=14:15:00.',NULL,'2026-12-10 23:50:51'),(13,3,2,'wrong_penalty','Lê Quang Huy trả lời sai BE-2 (-30s thời gian chung).',NULL,'2026-12-10 23:52:16'),(14,3,3,'boss_hit','Hoàng Anh Tú phá khiên BOSS-1DB (-200 HP).',NULL,'2026-12-10 23:55:31'),(15,3,1,'boss_hit','Đội ZeroDay Slayers hạ gục Zero-Day Core bằng BOSS-FINAL (-300 HP). Chiến thắng!',NULL,'2026-12-10 23:57:21');
/*!40000 ALTER TABLE `room_events` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping data for table `room_members`
--

LOCK TABLES `room_members` WRITE;
/*!40000 ALTER TABLE `room_members` DISABLE KEYS */;
INSERT INTO `room_members` VALUES (1,1,1,'frontend',1,'2026-12-10 19:46:01','2026-12-11 01:49:01','2026-12-11 01:49:01'),(2,1,2,'backend',1,'2026-12-10 19:46:01','2026-12-11 01:49:01','2026-12-11 01:49:01'),(3,2,4,'frontend',1,'2026-12-10 21:46:01','2026-12-11 01:49:01','2026-12-11 01:49:01'),(4,2,5,'backend',1,'2026-12-10 21:46:01','2026-12-11 01:49:01','2026-12-11 01:49:01'),(5,3,1,'frontend',1,'2026-12-10 23:46:01','2026-12-11 01:49:01','2026-12-11 01:49:01'),(6,3,2,'backend',1,'2026-12-10 23:46:01','2026-12-11 01:49:01','2026-12-11 01:49:01'),(7,3,3,'db_security',1,'2026-12-10 23:46:01','2026-12-11 01:49:01','2026-12-11 01:49:01');
/*!40000 ALTER TABLE `room_members` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping data for table `rooms`
--

LOCK TABLES `rooms` WRITE;
/*!40000 ALTER TABLE `rooms` DISABLE KEYS */;
INSERT INTO `rooms` VALUES (1,1,1,'HM-V001','Cyber Ducks','victory',0,2,1,245,'2026-12-10 19:49:01','2026-12-10 19:58:31','2026-12-10 19:54:26','2026-12-11 01:49:01','2026-12-11 01:49:01'),(2,1,4,'HM-V002','NullPointer Squad','victory',0,2,0,310,'2026-12-10 21:49:01','2026-12-10 21:59:01','2026-12-10 21:53:51','2026-12-11 01:49:01','2026-12-11 01:49:01'),(3,2,1,'HM-V003','ZeroDay Slayers','victory',0,2,2,340,'2026-12-10 23:49:01','2026-12-11 00:03:01','2026-12-10 23:57:21','2026-12-11 01:49:01','2026-12-11 01:49:01');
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
INSERT INTO `users` VALUES (1,'Nguyễn Minh Khôi','fe@hackmate.vn','2026-12-11 01:49:01','$2y$12$tFcGyTWXV9tdghXttDoS2e89zkP1CcvYir323RckuwYSCPipViyOO','frontend',NULL,'2026-12-11 01:49:01','2026-12-11 01:49:01'),(2,'Lê Quang Huy','be@hackmate.vn','2026-12-11 01:49:01','$2y$12$tFcGyTWXV9tdghXttDoS2e89zkP1CcvYir323RckuwYSCPipViyOO','backend',NULL,'2026-12-11 01:49:01','2026-12-11 01:49:01'),(3,'Hoàng Anh Tú','db@hackmate.vn','2026-12-11 01:49:01','$2y$12$tFcGyTWXV9tdghXttDoS2e89zkP1CcvYir323RckuwYSCPipViyOO','db_security',NULL,'2026-12-11 01:49:01','2026-12-11 01:49:01'),(4,'Phạm Ngọc Ánh','anh.pham@hackmate.vn','2026-12-11 01:49:01','$2y$12$tFcGyTWXV9tdghXttDoS2e89zkP1CcvYir323RckuwYSCPipViyOO','frontend',NULL,'2026-12-11 01:49:01','2026-12-11 01:49:01'),(5,'Võ Hoàng Nam','nam.vo@hackmate.vn','2026-12-11 01:49:01','$2y$12$tFcGyTWXV9tdghXttDoS2e89zkP1CcvYir323RckuwYSCPipViyOO','backend',NULL,'2026-12-11 01:49:01','2026-12-11 01:49:01'),(6,'Bùi Anh Đức','duc.bui@hackmate.vn','2026-12-11 01:49:01','$2y$12$tFcGyTWXV9tdghXttDoS2e89zkP1CcvYir323RckuwYSCPipViyOO','db_security',NULL,'2026-12-11 01:49:01','2026-12-11 01:49:01'),(7,'Trần Thảo Linh','linh.tran@hackmate.vn','2026-12-11 01:49:01','$2y$12$tFcGyTWXV9tdghXttDoS2e89zkP1CcvYir323RckuwYSCPipViyOO','frontend',NULL,'2026-12-11 01:49:01','2026-12-11 01:49:01'),(8,'Huỳnh Gia Khang','khang.huynh@hackmate.vn','2026-12-11 01:49:01','$2y$12$tFcGyTWXV9tdghXttDoS2e89zkP1CcvYir323RckuwYSCPipViyOO','backend',NULL,'2026-12-11 01:49:01','2026-12-11 01:49:01');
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

-- Dump completed on 2026-12-11  8:49:38
