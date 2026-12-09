<?php
require_once 'config/db.php';
/** @var mysqli $conn */

if (!isset($_SESSION['user_id'])) {
    header("Location: auth/login.php");
    exit;
}

if (($_SESSION['role'] ?? 'student') !== 'admin') {
    header("Location: index.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$full_name = $_SESSION['full_name'];
$message = "";
$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add_template') {
        $semester_order = (int)($_POST['semester_order'] ?? 1);
        $course_code = strtoupper(trim($_POST['course_code'] ?? ''));
        $subject_name = trim($_POST['subject_name'] ?? '');
        $credits = (int)($_POST['credits'] ?? 0);
        $knowledge_group = trim($_POST['knowledge_group'] ?? 'Mô-đun chuyên môn ngành (bắt buộc)');
        $is_required = (int)($_POST['is_required'] ?? 1);
        $process_weight = (float)($_POST['process_weight'] ?? 0.4);

        if ($semester_order < 1 || $semester_order > 8 || empty($course_code) || empty($subject_name) || $credits <= 0) {
            $error = "Vui lòng điền đầy đủ mã học phần, tên môn, học kỳ (1-8) và số tín chỉ hợp lệ.";
        } else {
            $sql = "INSERT INTO curriculum_templates (semester_order, course_code, subject_name, credits, knowledge_group, is_required, process_weight) 
                    VALUES (?, ?, ?, ?, ?, ?, ?)";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, "issisid", $semester_order, $course_code, $subject_name, $credits, $knowledge_group, $is_required, $process_weight);

            if (mysqli_stmt_execute($stmt)) {
                $message = "Đã thêm học phần \"$subject_name\" ($course_code) vào khung Kỳ $semester_order.";
            } else {
                $error = "Không thể thêm học phần vào khung chương trình.";
            }
        }
    } elseif ($action === 'delete_template') {
        $tpl_id = (int)($_POST['tpl_id'] ?? 0);
        $stmt = mysqli_prepare($conn, "DELETE FROM curriculum_templates WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "i", $tpl_id);
        mysqli_stmt_execute($stmt);
        $message = "Đã xóa học phần khỏi khung chương trình mẫu.";
    } elseif ($action === 'toggle_role') {
        $target_id = (int)($_POST['target_id'] ?? 0);
        if ($target_id === $user_id) {
            $error = "Bạn không thể tự hạ quyền quản trị của chính mình.";
        } else {
            $stmt = mysqli_prepare($conn, "UPDATE users SET role = IF(role = 'admin', 'student', 'admin') WHERE id = ?");
            mysqli_stmt_bind_param($stmt, "i", $target_id);
            mysqli_stmt_execute($stmt);
            $message = "Đã cập nhật vai trò tài khoản.";
        }
    } elseif ($action === 'delete_user') {
        $target_id = (int)($_POST['target_id'] ?? 0);
        if ($target_id === $user_id) {
            $error = "Bạn không thể tự xóa tài khoản đang đăng nhập.";
        } else {
            $stmt = mysqli_prepare($conn, "DELETE FROM users WHERE id = ?");
            mysqli_stmt_bind_param($stmt, "i", $target_id);
            mysqli_stmt_execute($stmt);
            $message = "Đã xóa tài khoản người dùng cùng toàn bộ dữ liệu liên quan.";
        }
    }
}

$stat_users = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM users"))['total'];
$stat_tpl = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total_courses, COALESCE(SUM(CASE WHEN is_required = 1 THEN credits ELSE 0 END), 0) AS req_credits FROM curriculum_templates"));

$templates = [];
$res_tpl = mysqli_query($conn, "SELECT * FROM curriculum_templates ORDER BY semester_order ASC, is_required DESC, course_code ASC");
while ($row = mysqli_fetch_assoc($res_tpl)) {
    $templates[] = $row;
}

$users = [];
$res_users = mysqli_query($conn, "SELECT id, username, full_name, start_year, role, created_at FROM users ORDER BY id ASC");
while ($u = mysqli_fetch_assoc($res_users)) {
    $users[] = $u;
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quản trị hệ thống - GPA Tracker</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .role-admin { background: #fef2f2; color: var(--danger); padding: 3px 8px; border-radius: 6px; font-size: 12px; font-weight: 700; }
        .role-student { background: #eff6ff; color: var(--primary); padding: 3px 8px; border-radius: 6px; font-size: 12px; font-weight: 600; }
        .tag-req { background: #eff6ff; color: var(--primary); padding: 2px 7px; border-radius: 4px; font-size: 11px; font-weight: 600; white-space: nowrap; }
        .tag-opt { background: #fefce8; color: #a16207; padding: 2px 7px; border-radius: 4px; font-size: 11px; font-weight: 600; white-space: nowrap; }
        .btn-role { background: #f8fafc; border: 1px solid var(--border); color: var(--text); padding: 5px 10px; border-radius: 6px; font-size: 12px; font-weight: 600; cursor: pointer; }
        .btn-role:hover { background: #e2e8f0; }
    </style>
</head>
<body>
    <nav class="navbar">
        <a href="index.php" class="nav-brand">GPA Tracker</a>
        <div class="nav-links">
            <a href="index.php">Tổng quan</a>
            <a href="grades.php">Quản lý điểm</a>
            <a href="planner.php">Lộ trình & Lịch thi</a>
            <a href="admin.php" class="active">Quản trị</a>
        </div>
        <div class="nav-user">
            <span>Admin: <strong><?= htmlspecialchars($full_name) ?></strong></span>
            <a href="auth/logout.php" class="btn-logout">Đăng xuất</a>
        </div>
    </nav>

    <div class="container">
        <div class="page-header">
            <h1>Quản trị Khung chương trình & Người dùng</h1>
        </div>

        <?php if ($message): ?>
            <div class="alert alert-success"><?= htmlspecialchars($message) ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <div class="stats-grid" style="grid-template-columns: repeat(3, 1fr);">
            <div class="stat-card">
                <div class="label">TỔNG TÀI KHOẢN</div>
                <div class="value"><?= (int)$stat_users ?></div>
                <div class="sub">Sinh viên & Quản trị viên</div>
            </div>
            <div class="stat-card">
                <div class="label">HỌC PHẦN KHUNG MẪU</div>
                <div class="value"><?= (int)$stat_tpl['total_courses'] ?></div>
                <div class="sub">Ngành Sư phạm Tin học (8 kỳ)</div>
            </div>
            <div class="stat-card">
                <div class="label">TÍN CHỈ BẮT BUỘC</div>
                <div class="value"><?= (int)$stat_tpl['req_credits'] ?></div>
                <div class="sub">Trong khung đào tạo chuẩn</div>
            </div>
        </div>

        <div class="card" style="margin-bottom: 24px;">
            <h3>Bổ sung học phần vào khung đào tạo chuẩn</h3>
            <form method="POST" action="">
                <input type="hidden" name="action" value="add_template">
                <div class="form-grid-row" style="margin-bottom: 12px;">
                    <div>
                        <label style="font-size: 13px; font-weight: 600; display: block; margin-bottom: 5px;">Học kỳ mở (1 - 8)</label>
                        <select name="semester_order" class="form-control">
                            <?php for ($i = 1; $i <= 8; $i++): ?>
                                <option value="<?= $i ?>">Học kỳ <?= $i ?> (Năm <?= intdiv($i - 1, 2) + 1 ?>)</option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    <div>
                        <label style="font-size: 13px; font-weight: 600; display: block; margin-bottom: 5px;">Mã học phần</label>
                        <input type="text" name="course_code" class="form-control" placeholder="VD: POL91133" required>
                    </div>
                    <div style="grid-column: span 2;">
                        <label style="font-size: 13px; font-weight: 600; display: block; margin-bottom: 5px;">Tên học phần</label>
                        <input type="text" name="subject_name" class="form-control" placeholder="VD: Triết học Mác - Lênin" required>
                    </div>
                </div>

                <div class="form-grid-row">
                    <div>
                        <label style="font-size: 13px; font-weight: 600; display: block; margin-bottom: 5px;">Số tín chỉ</label>
                        <input type="number" name="credits" class="form-control" min="1" max="15" value="3" required>
                    </div>
                    <div>
                        <label style="font-size: 13px; font-weight: 600; display: block; margin-bottom: 5px;">Nhóm kiến thức</label>
                        <select name="knowledge_group" class="form-control">
                            <option value="Kiến thức giáo dục đại cương">Kiến thức giáo dục đại cương</option>
                            <option value="Mô-đun cơ sở khối ngành">Mô-đun cơ sở khối ngành</option>
                            <option value="Mô-đun chuyên môn ngành (bắt buộc)" selected>Mô-đun chuyên môn ngành (bắt buộc)</option>
                            <option value="Mô-đun chuyên môn ngành (tự chọn)">Mô-đun chuyên môn ngành (tự chọn)</option>
                            <option value="Mô-đun nghiệp vụ ngành">Mô-đun nghiệp vụ ngành</option>
                            <option value="Thực hành nghề nghiệp">Thực hành nghề nghiệp</option>
                        </select>
                    </div>
                    <div>
                        <label style="font-size: 13px; font-weight: 600; display: block; margin-bottom: 5px;">Loại học phần</label>
                        <select name="is_required" class="form-control">
                            <option value="1" selected>Bắt buộc</option>
                            <option value="0">Tự chọn</option>
                        </select>
                    </div>
                    <div>
                        <label style="font-size: 13px; font-weight: 600; display: block; margin-bottom: 5px;">Tỷ trọng mặc định</label>
                        <select name="process_weight" class="form-control">
                            <option value="0.4" selected>40% QT - 60% CK</option>
                            <option value="0.5">50% QT - 50% CK</option>
                            <option value="0.3">30% QT - 70% CK</option>
                        </select>
                    </div>
                    <div>
                        <button type="submit" class="btn-primary">+ Thêm vào khung</button>
                    </div>
                </div>
            </form>
        </div>

        <div class="semester-card" style="margin-bottom: 28px;">
            <div class="semester-header">
                <strong style="font-size: 16px;">Danh sách tài khoản người dùng (<?= count($users) ?>)</strong>
            </div>
            <div class="table-responsive">
                <table class="grade-table">
                    <thead>
                        <tr>
                            <th style="width: 50px; text-align: center;">ID</th>
                            <th>Tên đăng nhập</th>
                            <th>Họ và tên</th>
                            <th>Khóa học</th>
                            <th>Vai trò</th>
                            <th>Ngày tạo</th>
                            <th>Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $u): ?>
                            <tr>
                                <td style="text-align: center; color: var(--muted);"><?= $u['id'] ?></td>
                                <td><strong><?= htmlspecialchars($u['username']) ?></strong></td>
                                <td><?= htmlspecialchars($u['full_name']) ?></td>
                                <td><?= $u['start_year'] ?> - <?= $u['start_year'] + 4 ?></td>
                                <td>
                                    <span class="<?= $u['role'] === 'admin' ? 'role-admin' : 'role-student' ?>">
                                        <?= $u['role'] === 'admin' ? 'Admin' : 'Sinh viên' ?>
                                    </span>
                                </td>
                                <td style="color: var(--muted); font-size: 13px;"><?= date('d/m/Y', strtotime($u['created_at'])) ?></td>
                                <td style="white-space: nowrap;">
                                    <?php if ((int)$u['id'] !== $user_id): ?>
                                        <form method="POST" action="" style="display:inline;">
                                            <input type="hidden" name="action" value="toggle_role">
                                            <input type="hidden" name="target_id" value="<?= $u['id'] ?>">
                                            <button type="submit" class="btn-role">Đổi quyền</button>
                                        </form>
                                        <form method="POST" action="" style="display:inline;" onsubmit="return confirm('Xóa tài khoản này sẽ xóa toàn bộ điểm và kế hoạch của họ. Bạn chắc chắn chứ?');">
                                            <input type="hidden" name="action" value="delete_user">
                                            <input type="hidden" name="target_id" value="<?= $u['id'] ?>">
                                            <button type="submit" class="btn-danger-sm">Xóa</button>
                                        </form>
                                    <?php else: ?>
                                        <span style="font-size: 12px; color: var(--muted); font-style: italic;">Tài khoản hiện tại</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="semester-card">
            <div class="semester-header">
                <strong style="font-size: 16px;">Khung chương trình đào tạo chuẩn (<?= count($templates) ?> học phần)</strong>
            </div>
            <div class="table-responsive">
                <table class="grade-table">
                    <thead>
                        <tr>
                            <th style="width: 50px; text-align: center;">STT</th>
                            <th>Kỳ</th>
                            <th>Mã HP</th>
                            <th>Tên học phần</th>
                            <th>TC</th>
                            <th>Nhóm kiến thức</th>
                            <th>Loại</th>
                            <th>Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $stt = 1; ?>
                        <?php foreach ($templates as $tpl): ?>
                            <tr>
                                <td style="text-align: center; color: var(--muted);"><?= $stt++ ?></td>
                                <td><strong>Kỳ <?= $tpl['semester_order'] ?></strong></td>
                                <td style="font-family: monospace; color: var(--muted);"><?= htmlspecialchars($tpl['course_code']) ?></td>
                                <td><strong><?= htmlspecialchars($tpl['subject_name']) ?></strong></td>
                                <td><?= $tpl['credits'] ?></td>
                                <td style="font-size: 13px; color: var(--muted);"><?= htmlspecialchars($tpl['knowledge_group']) ?></td>
                                <td>
                                    <?php if ((int)$tpl['is_required'] === 1): ?>
                                        <span class="tag-req">Bắt buộc</span>
                                    <?php else: ?>
                                        <span class="tag-opt">Tự chọn</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <form method="POST" action="" onsubmit="return confirm('Xóa học phần này khỏi khung chương trình mẫu?');">
                                        <input type="hidden" name="action" value="delete_template">
                                        <input type="hidden" name="tpl_id" value="<?= $tpl['id'] ?>">
                                        <button type="submit" class="btn-danger-sm">Xóa</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>