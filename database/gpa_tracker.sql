-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Máy chủ: 127.0.0.1
-- Thời gian đã tạo: Th12 09, 2026 lúc 09:15 AM
-- Phiên bản máy phục vụ: 10.11.19-MariaDB
-- Phiên bản PHP: 8.5.13

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Cơ sở dữ liệu: `gpa_tracker`
--

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `curriculum_templates`
--

CREATE TABLE `curriculum_templates` (
  `id` int(11) NOT NULL,
  `semester_order` int(11) NOT NULL,
  `course_code` varchar(20) NOT NULL,
  `subject_name` varchar(150) NOT NULL,
  `credits` int(11) NOT NULL,
  `knowledge_group` varchar(100) NOT NULL,
  `is_required` tinyint(1) DEFAULT 1,
  `process_weight` float DEFAULT 0.4
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `curriculum_templates`
--

INSERT INTO `curriculum_templates` (`id`, `semester_order`, `course_code`, `subject_name`, `credits`, `knowledge_group`, `is_required`, `process_weight`) VALUES
(1, 1, 'INF73113', 'Cơ sở lập trình', 3, 'Mô-đun cơ sở khối ngành', 1, 0.4),
(2, 1, 'ITE01133', 'Đại số tuyến tính', 3, 'Mô-đun cơ sở khối ngành', 1, 0.4),
(3, 1, 'INF91402', 'Tin học', 2, 'Kiến thức giáo dục đại cương', 1, 0.4),
(4, 1, 'POL91133', 'Triết học Mác-Lênin', 3, 'Kiến thức giáo dục đại cương', 1, 0.4),
(5, 2, 'INF04123', 'Cấu trúc dữ liệu và giải thuật', 3, 'Mô-đun chuyên môn ngành (bắt buộc)', 1, 0.4),
(6, 2, 'INF04212', 'Phân tích và thiết kế thuật toán', 2, 'Mô-đun cơ sở khối ngành', 1, 0.4),
(7, 2, 'MAT04342', 'Thống kê và ứng dụng', 2, 'Mô-đun cơ sở khối ngành', 1, 0.4),
(8, 2, 'INF91602', 'Phương pháp nghiên cứu khoa học', 2, 'Kiến thức giáo dục đại cương', 1, 0.4),
(9, 2, 'POL91142', 'Kinh tế Chính trị Mác-Lênin', 2, 'Kiến thức giáo dục đại cương', 1, 0.4),
(10, 2, 'POL91712', 'Pháp luật đại cương', 2, 'Kiến thức giáo dục đại cương', 1, 0.4),
(11, 2, 'PSY92112', 'Tâm lý học', 2, 'Kiến thức giáo dục đại cương', 1, 0.4),
(12, 3, 'INF04135', 'Hệ cơ sở dữ liệu', 5, 'Mô-đun chuyên môn ngành (bắt buộc)', 1, 0.4),
(13, 3, 'INF04353', 'Trí tuệ nhân tạo', 3, 'Mô-đun chuyên môn ngành (bắt buộc)', 1, 0.4),
(14, 3, 'INF92212', 'Rèn luyện NVSP thường xuyên', 2, 'Mô-đun nghiệp vụ ngành', 1, 0.5),
(15, 3, 'TL001022', 'Tâm lý học 2 (TLH nghề nghiệp)', 2, 'Mô-đun nghiệp vụ ngành', 1, 0.4),
(16, 3, 'TL001032', 'Giáo dục học 1', 2, 'Mô-đun nghiệp vụ ngành', 1, 0.4),
(17, 3, 'POL91152', 'Chủ nghĩa xã hội khoa học', 2, 'Kiến thức giáo dục đại cương', 1, 0.4),
(18, 4, 'INF04143', 'Lập trình hướng đối tượng', 3, 'Mô-đun chuyên môn ngành (bắt buộc)', 1, 0.4),
(19, 4, 'INF04224', 'Kiến trúc máy tính và bảo trì hệ thống', 4, 'Mô-đun chuyên môn ngành (bắt buộc)', 1, 0.4),
(20, 4, 'INF04232', 'Nhập môn Mạng máy tính', 2, 'Mô-đun chuyên môn ngành (bắt buộc)', 1, 0.4),
(21, 4, 'INF84323', 'Phương pháp lập trình', 3, 'Mô-đun chuyên môn ngành (bắt buộc)', 1, 0.4),
(22, 4, 'INF92152', 'Hoạt động trải nghiệm', 2, 'Mô-đun nghiệp vụ ngành', 1, 0.4),
(23, 4, 'INF94212', 'Ngoại ngữ chuyên ngành', 2, 'Mô-đun chuyên môn ngành (bắt buộc)', 1, 0.4),
(24, 4, 'TL001042', 'Giáo dục học 2', 2, 'Mô-đun nghiệp vụ ngành', 1, 0.4),
(25, 4, 'POL91202', 'Tư tưởng Hồ Chí Minh', 2, 'Kiến thức giáo dục đại cương', 1, 0.4),
(26, 5, 'HUC92252', 'Thực tập sư phạm 1 (KTSP)', 2, 'Thực hành nghề nghiệp', 1, 0.5),
(27, 5, 'INF02314', 'Lý luận và phương pháp dạy học 1', 4, 'Mô-đun nghiệp vụ ngành (LL&PPDH)', 1, 0.5),
(28, 5, 'INF04303', 'Phát triển ứng dụng Web', 3, 'Mô-đun chuyên môn ngành (bắt buộc)', 1, 0.4),
(29, 5, 'INF94222', 'Phát triển chương trình dạy học bộ môn', 2, 'Mô-đun nghiệp vụ ngành (LL&PPDH)', 1, 0.5),
(30, 5, 'POL91302', 'Lịch sử Đảng Cộng sản Việt Nam', 2, 'Kiến thức giáo dục đại cương', 1, 0.4),
(31, 6, 'INF02323', 'Lý luận và phương pháp dạy học 2', 3, 'Mô-đun nghiệp vụ ngành (LL&PPDH)', 1, 0.5),
(32, 6, 'INF04342', 'Quản trị mạng', 2, 'Mô-đun chuyên môn ngành (bắt buộc)', 1, 0.4),
(33, 6, 'INF04412', 'Nguyên lý hệ điều hành', 2, 'Mô-đun chuyên môn ngành (bắt buộc)', 1, 0.4),
(34, 6, 'INF84103', 'Lập trình Java', 3, 'Mô-đun chuyên môn ngành (bắt buộc)', 1, 0.4),
(35, 6, 'INF84272', 'Xử lý đa phương tiện', 2, 'Mô-đun chuyên môn ngành (bắt buộc)', 1, 0.4),
(36, 6, 'INF92192', 'Đánh giá kết quả giáo dục của học sinh', 2, 'Mô-đun nghiệp vụ ngành (LL&PPDH)', 1, 0.5),
(37, 6, 'INF92242', 'Thực hành dạy học tại trường sư phạm', 2, 'Thực hành nghề nghiệp', 1, 0.5),
(38, 7, 'INF03412', 'Toán rời rạc', 2, 'Mô-đun chuyên môn ngành (bắt buộc)', 1, 0.4),
(39, 7, 'INF04402', 'Phát triển kỹ năng giải bài toán trên máy tính', 2, 'Mô-đun chuyên môn ngành (bắt buộc)', 1, 0.4),
(40, 7, 'INF84143', 'Phát triển phần mềm trên thiết bị di động', 3, 'Mô-đun chuyên môn ngành (bắt buộc)', 1, 0.4),
(41, 7, 'INF84333', 'Công nghệ phần mềm', 3, 'Mô-đun chuyên môn ngành (bắt buộc)', 1, 0.4),
(42, 7, 'INF84152', 'Cơ sở dữ liệu nâng cao', 2, 'Mô-đun chuyên môn ngành (tự chọn)', 0, 0.4),
(43, 7, 'INF84163', 'An toàn và bảo mật thông tin', 3, 'Mô-đun chuyên môn ngành (tự chọn)', 0, 0.4),
(44, 7, 'INF84172', 'Lý thuyết phát triển các HTTT', 2, 'Mô-đun chuyên môn ngành (tự chọn)', 0, 0.4),
(45, 7, 'INF84182', 'Hệ thống Elearning và ứng dụng', 2, 'Mô-đun chuyên môn ngành (tự chọn)', 0, 0.4),
(46, 7, 'INF84373', 'Các hệ thống mã nguồn mở', 3, 'Mô-đun chuyên môn ngành (tự chọn)', 0, 0.4),
(47, 7, 'ITE01122', 'Cơ sở toán học', 2, 'Mô-đun chuyên môn ngành (tự chọn)', 0, 0.4),
(48, 7, 'ITE04113', 'Khai phá dữ liệu', 3, 'Mô-đun chuyên môn ngành (tự chọn)', 0, 0.4),
(49, 8, 'HUC92285', 'Thực tập sư phạm 2', 5, 'Thực hành nghề nghiệp', 1, 0.5),
(50, 8, 'INF04323', 'Kỹ thuật lập trình nâng cao', 3, 'Mô-đun chuyên môn ngành (bắt buộc)', 1, 0.4),
(51, 8, 'HUC84905', 'Khóa luận', 5, 'Khoá luận', 0, 0.4),
(52, 8, 'INF84923', 'Nguyên lý Ngôn ngữ lập trình', 3, 'Mô-đun chuyên môn ngành (tự chọn)', 0, 0.4),
(53, 8, 'INF84932', 'Nâng cao năng lực dạy học Tin học', 2, 'Mô-đun chuyên môn ngành (tự chọn)', 0, 0.4);

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `semesters`
--

CREATE TABLE `semesters` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `semester_name` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `subjects`
--

CREATE TABLE `subjects` (
  `id` int(11) NOT NULL,
  `semester_id` int(11) NOT NULL,
  `course_code` varchar(20) DEFAULT NULL,
  `subject_name` varchar(150) NOT NULL,
  `credits` int(11) NOT NULL,
  `is_required` tinyint(1) DEFAULT 1,
  `process_score` float DEFAULT 0,
  `exam_score` float DEFAULT 0,
  `process_weight` float DEFAULT 0.4,
  `total_10` float DEFAULT 0,
  `letter_grade` varchar(5) DEFAULT '-',
  `score_4` float DEFAULT 0,
  `status` enum('planned','graded') DEFAULT 'graded'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `tasks`
--

CREATE TABLE `tasks` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `title` varchar(200) NOT NULL,
  `deadline` date NOT NULL,
  `task_type` enum('todo','exam') DEFAULT 'todo',
  `is_completed` tinyint(1) DEFAULT 0,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `start_year` int(11) DEFAULT 2024,
  `role` enum('student','admin') DEFAULT 'student',
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `users`
--

INSERT INTO `users` (`id`, `username`, `password`, `full_name`, `start_year`, `role`, `created_at`) VALUES
(1, 'admin', '$2y$12$DURFmIc/hIPWGP7K./5cNO8CSv0JJ9cnH5L.7FXXqFspwHjv4GCQu', 'Đinh Ngọc Hà', 2024, 'admin', '2026-12-09 08:10:43');

--
-- Chỉ mục cho các bảng đã đổ
--

--
-- Chỉ mục cho bảng `curriculum_templates`
--
ALTER TABLE `curriculum_templates`
  ADD PRIMARY KEY (`id`);

--
-- Chỉ mục cho bảng `semesters`
--
ALTER TABLE `semesters`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Chỉ mục cho bảng `subjects`
--
ALTER TABLE `subjects`
  ADD PRIMARY KEY (`id`),
  ADD KEY `semester_id` (`semester_id`);

--
-- Chỉ mục cho bảng `tasks`
--
ALTER TABLE `tasks`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Chỉ mục cho bảng `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- AUTO_INCREMENT cho các bảng đã đổ
--

--
-- AUTO_INCREMENT cho bảng `curriculum_templates`
--
ALTER TABLE `curriculum_templates`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=54;

--
-- AUTO_INCREMENT cho bảng `semesters`
--
ALTER TABLE `semesters`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT cho bảng `subjects`
--
ALTER TABLE `subjects`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT cho bảng `tasks`
--
ALTER TABLE `tasks`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT cho bảng `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- Ràng buộc đối với các bảng kết xuất
--

--
-- Ràng buộc cho bảng `semesters`
--
ALTER TABLE `semesters`
  ADD CONSTRAINT `semesters_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Ràng buộc cho bảng `subjects`
--
ALTER TABLE `subjects`
  ADD CONSTRAINT `subjects_ibfk_1` FOREIGN KEY (`semester_id`) REFERENCES `semesters` (`id`) ON DELETE CASCADE;

--
-- Ràng buộc cho bảng `tasks`
--
ALTER TABLE `tasks`
  ADD CONSTRAINT `tasks_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
