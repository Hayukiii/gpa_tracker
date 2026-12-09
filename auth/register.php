<?php
require_once '../config/db.php';
/** @var mysqli $conn */

if (isset($_SESSION['user_id'])) {
    header("Location: ../index.php");
    exit;
}

$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = trim($_POST['full_name']);
    $username = trim($_POST['username']);
    $start_year = (int)($_POST['start_year'] ?? 2024);
    $load_curriculum = isset($_POST['load_curriculum']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    if (empty($full_name) || empty($username) || empty($password)) {
        $error = "Vui lòng điền đầy đủ thông tin.";
    } elseif ($password !== $confirm_password) {
        $error = "Mật khẩu xác nhận không khớp.";
    } else {
        $stmt = mysqli_prepare($conn, "SELECT id FROM users WHERE username = ?");
        mysqli_stmt_bind_param($stmt, "s", $username);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_store_result($stmt);

        if (mysqli_stmt_num_rows($stmt) > 0) {
            $error = "Tên đăng nhập này đã có người sử dụng.";
        } else {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $insert = mysqli_prepare($conn, "INSERT INTO users (username, password, full_name, start_year) VALUES (?, ?, ?, ?)");
            mysqli_stmt_bind_param($insert, "sssi", $username, $hashed_password, $full_name, $start_year);

            if (mysqli_stmt_execute($insert)) {
                $new_user_id = mysqli_insert_id($conn);

                if ($load_curriculum) {
                    $stmt_sem = mysqli_prepare($conn, "INSERT INTO semesters (user_id, semester_name) VALUES (?, ?)");
                    $stmt_tpl = mysqli_prepare($conn, "SELECT course_code, subject_name, credits, is_required, process_weight FROM curriculum_templates WHERE semester_order = ? ORDER BY is_required DESC, course_code ASC");
                    $stmt_sub = mysqli_prepare($conn, "INSERT INTO subjects (semester_id, course_code, subject_name, credits, is_required, process_score, exam_score, process_weight, total_10, letter_grade, score_4, status) VALUES (?, ?, ?, ?, ?, 0, 0, ?, 0, '-', 0, 'planned')");

                    for ($order = 1; $order <= 8; $order++) {
                        $year_offset = intdiv($order - 1, 2);
                        $sem_in_year = (($order - 1) % 2) + 1;
                        $y1 = $start_year + $year_offset;
                        $y2 = $y1 + 1;
                        $sem_name = "Học kỳ $sem_in_year ($y1-$y2) - Năm " . ($year_offset + 1);

                        mysqli_stmt_bind_param($stmt_sem, "is", $new_user_id, $sem_name);
                        mysqli_stmt_execute($stmt_sem);
                        $new_sem_id = mysqli_insert_id($conn);

                        mysqli_stmt_bind_param($stmt_tpl, "i", $order);
                        mysqli_stmt_execute($stmt_tpl);
                        $res_tpl = mysqli_stmt_get_result($stmt_tpl);

                        while ($tpl = mysqli_fetch_assoc($res_tpl)) {
                            mysqli_stmt_bind_param(
                                $stmt_sub,
                                "issiid",
                                $new_sem_id,
                                $tpl['course_code'],
                                $tpl['subject_name'],
                                $tpl['credits'],
                                $tpl['is_required'],
                                $tpl['process_weight']
                            );
                            mysqli_stmt_execute($stmt_sub);
                        }
                    }
                }

                header("Location: login.php?registered=1");
                exit;
            } else {
                $error = "Có lỗi xảy ra, vui lòng thử lại.";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đăng ký - GPA Tracker Sư phạm Tin học</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <div class="auth-wrapper">
        <div class="auth-card" style="max-width: 440px;">
            <h2>Tạo tài khoản</h2>
            <p class="subtitle">Hệ thống quản lý học tập ngành Sư phạm Tin học</p>

            <?php if ($error): ?>
                <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <form method="POST" action="">
                <div class="form-group">
                    <label>Họ và tên sinh viên</label>
                    <input type="text" name="full_name" placeholder="Nhập họ và tên" required>
                </div>
                <div class="form-group">
                    <label>Tên đăng nhập</label>
                    <input type="text" name="username" placeholder="Nhập username" required>
                </div>
                <div class="form-group">
                    <label>Khóa học (Năm nhập học)</label>
                    <select name="start_year" style="width: 100%; padding: 10px 12px; border: 1px solid var(--border); border-radius: 8px; font-size: 14px; background: #fff;">
                        <option value="2023">Khóa 2023 - 2027</option>
                        <option value="2024" selected>Khóa 2024 - 2028</option>
                        <option value="2025">Khóa 2025 - 2029</option>
                        <option value="2026">Khóa 2026 - 2030</option>
                    </select>
                </div>
                <div class="form-group" style="background: #f8fafc; padding: 10px 12px; border-radius: 8px; border: 1px solid var(--border);">
                    <label style="display: flex; align-items: center; gap: 8px; margin: 0; font-weight: 500; cursor: pointer;">
                        <input type="checkbox" name="load_curriculum" checked style="width: auto;">
                        <span>Tự động nạp khung 53 học phần (8 kỳ) ngành Sư phạm Tin học</span>
                    </label>
                </div>
                <div class="form-group">
                    <label>Mật khẩu</label>
                    <input type="password" name="password" placeholder="Nhập mật khẩu" required>
                </div>
                <div class="form-group">
                    <label>Xác nhận mật khẩu</label>
                    <input type="password" name="confirm_password" placeholder="Nhập lại mật khẩu" required>
                </div>
                <button type="submit" class="btn-primary">Đăng ký & Khởi tạo lộ trình</button>
            </form>

            <div class="auth-footer">
                Đã có tài khoản? <a href="login.php">Đăng nhập ngay</a>
            </div>
        </div>
    </div>
</body>
</html>