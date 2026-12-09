<?php
require_once 'config/db.php';
/** @var mysqli $conn */

if (!isset($_SESSION['user_id'])) {
    header("Location: auth/login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$full_name = $_SESSION['full_name'];

$sql_summary = "SELECT 
                    COUNT(CASE WHEN sub.status = 'graded' THEN 1 END) AS graded_subjects,
                    COUNT(sub.id) AS all_subjects,
                    COALESCE(SUM(CASE WHEN sub.status = 'graded' THEN sub.credits ELSE 0 END), 0) AS graded_credits,
                    COALESCE(SUM(sub.credits), 0) AS all_credits,
                    COALESCE(SUM(CASE WHEN sub.status = 'graded' THEN sub.score_4 * sub.credits ELSE 0 END), 0) AS total_weighted_points
                FROM subjects sub
                INNER JOIN semesters sem ON sub.semester_id = sem.id
                WHERE sem.user_id = ?";
$stmt = mysqli_prepare($conn, $sql_summary);
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$summary = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

$graded_subjects = (int)$summary['graded_subjects'];
$all_subjects = (int)$summary['all_subjects'];
$graded_credits = (int)$summary['graded_credits'];
$all_credits = (int)$summary['all_credits'];
$cpa = ($graded_credits > 0) ? round($summary['total_weighted_points'] / $graded_credits, 2) : 0.00;

$rank = "Chưa xếp loại";
if ($graded_credits > 0) {
    if ($cpa >= 3.6) $rank = "Xuất sắc";
    elseif ($cpa >= 3.2) $rank = "Giỏi";
    elseif ($cpa >= 2.5) $rank = "Khá";
    elseif ($cpa >= 2.0) $rank = "Trung bình";
    else $rank = "Yếu";
}

$sql_chart = "SELECT 
                sem.semester_name,
                ROUND(SUM(sub.score_4 * sub.credits) / SUM(sub.credits), 2) AS semester_gpa
              FROM semesters sem
              INNER JOIN subjects sub ON sem.id = sub.semester_id
              WHERE sem.user_id = ? AND sub.status = 'graded' AND sub.credits > 0
              GROUP BY sem.id, sem.semester_name
              ORDER BY sem.id ASC";
$stmt_chart = mysqli_prepare($conn, $sql_chart);
mysqli_stmt_bind_param($stmt_chart, "i", $user_id);
mysqli_stmt_execute($stmt_chart);
$res_chart = mysqli_stmt_get_result($stmt_chart);

$chart_labels = [];
$chart_values = [];
while ($row = mysqli_fetch_assoc($res_chart)) {
    $chart_labels[] = $row['semester_name'];
    $chart_values[] = (float)$row['semester_gpa'];
}

$sql_tasks = "SELECT title, deadline, task_type 
              FROM tasks 
              WHERE user_id = ? AND is_completed = 0 
              ORDER BY deadline ASC LIMIT 5";
$stmt_tasks = mysqli_prepare($conn, $sql_tasks);
mysqli_stmt_bind_param($stmt_tasks, "i", $user_id);
mysqli_stmt_execute($stmt_tasks);
$res_tasks = mysqli_stmt_get_result($stmt_tasks);

$upcoming_tasks = [];
while ($t = mysqli_fetch_assoc($res_tasks)) {
    $upcoming_tasks[] = $t;
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tổng quan - GPA Tracker</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
    <nav class="navbar">
        <a href="index.php" class="nav-brand">GPA Tracker</a>
        <div class="nav-links">
            <a href="index.php" class="active">Tổng quan</a>
            <a href="grades.php">Quản lý điểm</a>
            <a href="planner.php">Lộ trình & Lịch thi</a>
            <?php if (($_SESSION['role'] ?? '') === 'admin'): ?>
                <a href="admin.php">Quản trị</a>
            <?php endif; ?>
        </div>
        <div class="nav-user">
            <span>Xin chào, <strong><?= htmlspecialchars($full_name) ?></strong></span>
            <a href="auth/logout.php" class="btn-logout">Đăng xuất</a>
        </div>
    </nav>

    <div class="container">
        <div class="page-header">
            <h1>Bảng điều khiển học tập</h1>
            <a href="grades.php" class="btn-sm">Xem lộ trình & Nhập điểm</a>
        </div>

        <div class="card" style="margin-bottom: 24px; background: linear-gradient(to right, #eff6ff, #ffffff); border-left: 4px solid var(--primary);">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px;">
                <h3 style="margin: 0; color: var(--primary);">Hướng dẫn sử dụng nhanh cho Tân sinh viên</h3>
                <button type="button" onclick="toggleGuide()" id="btnToggleGuide" style="background: #fff; border: 1px solid var(--border); padding: 4px 10px; border-radius: 6px; font-size: 12px; cursor: pointer; color: var(--muted);">Thu gọn</button>
            </div>
            <div id="guideContent" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 16px; font-size: 14px;">
                <div style="background: #fff; padding: 14px; border-radius: 8px; border: 1px solid var(--border);">
                    <strong style="color: var(--primary);">Bước 1: Xem trước lộ trình 8 kỳ</strong>
                    <p style="color: var(--muted); font-size: 13px; margin-top: 4px;">Mở tab <b>Quản lý điểm</b> để xem toàn bộ học phần bắt buộc và tự chọn ngành Sư phạm Tin học trong 4 năm.</p>
                </div>
                <div style="background: #fff; padding: 14px; border-radius: 8px; border: 1px solid var(--border);">
                    <strong style="color: var(--primary);">Bước 2: Cập nhật điểm từng môn</strong>
                    <p style="color: var(--muted); font-size: 13px; margin-top: 4px;">Bấm <b>Nhập điểm</b> ở môn đã học xong để hệ thống quy đổi điểm chữ (A, B, C, D, F) và tính GPA từng kỳ.</p>
                </div>
                <div style="background: #fff; padding: 14px; border-radius: 8px; border: 1px solid var(--border);">
                    <strong style="color: var(--primary);">Bước 3: Theo dõi lịch thi & Deadline</strong>
                    <p style="color: var(--muted); font-size: 13px; margin-top: 4px;">Vào <b>Lộ trình & Lịch thi</b> để thêm lịch thi kết thúc học phần hoặc hạn nộp tiểu luận và đếm ngược ngày.</p>
                </div>
            </div>
        </div>

        <div class="stats-grid">
            <div class="stat-card">
                <div class="label">ĐIỂM TÍCH LŨY (CPA)</div>
                <div class="value"><?= number_format($cpa, 2) ?></div>
                <div class="sub">Thang điểm 4.0</div>
            </div>
            <div class="stat-card">
                <div class="label">HỌC LỰC HIỆN TẠI</div>
                <div class="value" style="font-size: 22px; padding-top: 4px;"><?= $rank ?></div>
                <div class="sub">Dựa trên các môn đã có điểm</div>
            </div>
            <div class="stat-card">
                <div class="label">TÍN CHỈ TÍCH LŨY</div>
                <div class="value"><?= $graded_credits ?><span style="font-size: 16px; color: var(--muted); font-weight: 500;"> / <?= $all_credits ?></span></div>
                <div class="sub">Đã đạt / Tổng tín chỉ lộ trình</div>
            </div>
            <div class="stat-card">
                <div class="label">TIẾN ĐỘ HỌC PHẦN</div>
                <div class="value"><?= $graded_subjects ?><span style="font-size: 16px; color: var(--muted); font-weight: 500;"> / <?= $all_subjects ?></span></div>
                <div class="sub">Môn đã có điểm / Tổng số môn</div>
            </div>
        </div>

        <div class="dashboard-grid">
            <div class="card">
                <h3>Biểu đồ tiến độ GPA qua các học kỳ</h3>
                <?php if (count($chart_labels) > 0): ?>
                    <canvas id="gpaChart" height="120"></canvas>
                <?php else: ?>
                    <div class="empty-state">
                        <p>Chưa có học phần nào được nhập điểm để vẽ biểu đồ.</p>
                        <br>
                        <a href="grades.php" class="btn-sm">Vào nhập điểm ngay</a>
                    </div>
                <?php endif; ?>
            </div>

            <div class="card">
                <h3>Nhắc việc & Lịch thi sắp tới</h3>
                <?php if (count($upcoming_tasks) > 0): ?>
                    <?php foreach ($upcoming_tasks as $task): ?>
                        <?php
                            $today = new DateTime(date('Y-m-d'));
                            $due = new DateTime($task['deadline']);
                            $diff = (int)$today->diff($due)->format('%r%a');
                            $time_text = ($diff < 0) ? "Quá hạn " . abs($diff) . " ngày" : (($diff === 0) ? "Hôm nay" : "Còn $diff ngày");
                        ?>
                        <div class="task-item">
                            <div>
                                <strong><?= htmlspecialchars($task['title']) ?></strong>
                                <div style="font-size: 12px; color: var(--muted);"><?= date('d/m/Y', strtotime($task['deadline'])) ?> (<?= $time_text ?>)</div>
                            </div>
                            <span class="badge <?= $task['task_type'] === 'exam' ? 'badge-exam' : 'badge-todo' ?>">
                                <?= $task['task_type'] === 'exam' ? 'Lịch thi' : 'Việc cần làm' ?>
                            </span>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="empty-state">
                        <p>Không có lịch thi hay công việc tồn đọng.</p>
                        <br>
                        <a href="planner.php" class="btn-sm">Thêm kế hoạch mới</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script>
        function toggleGuide() {
            const content = document.getElementById('guideContent');
            const btn = document.getElementById('btnToggleGuide');
            if (content.style.display === 'none') {
                content.style.display = 'grid';
                btn.innerText = 'Thu gọn';
            } else {
                content.style.display = 'none';
                btn.innerText = 'Xem hướng dẫn';
            }
        }
    </script>

    <?php if (count($chart_labels) > 0): ?>
    <script>
        const ctx = document.getElementById('gpaChart').getContext('2d');
        new Chart(ctx, {
            type: 'line',
            data: {
                labels: <?= json_encode($chart_labels) ?>,
                datasets: [{
                    label: 'GPA Học kỳ (Hệ 4.0)',
                    data: <?= json_encode($chart_values) ?>,
                    borderColor: '#1a56c7',
                    backgroundColor: 'rgba(26, 86, 199, 0.1)',
                    borderWidth: 2.5,
                    tension: 0.3,
                    fill: true,
                    pointRadius: 5,
                    pointBackgroundColor: '#1a56c7'
                }]
            },
            options: {
                responsive: true,
                scales: {
                    y: { min: 0, max: 4.0, ticks: { stepSize: 0.5 } }
                }
            }
        });
    </script>
    <?php endif; ?>
</body>
</html>