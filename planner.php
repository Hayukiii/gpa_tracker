<?php
require_once 'config/db.php';
/** @var mysqli $conn */

if (!isset($_SESSION['user_id'])) {
    header("Location: auth/login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$full_name = $_SESSION['full_name'];
$message = "";
$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add_task') {
        $title = trim($_POST['title']);
        $deadline = $_POST['deadline'] ?? '';
        $task_type = in_array($_POST['task_type'] ?? '', ['todo', 'exam']) ? $_POST['task_type'] : 'todo';

        if (empty($title) || empty($deadline)) {
            $error = "Vui lòng nhập tiêu đề và chọn ngày hạn chót.";
        } else {
            $stmt = mysqli_prepare($conn, "INSERT INTO tasks (user_id, title, deadline, task_type) VALUES (?, ?, ?, ?)");
            mysqli_stmt_bind_param($stmt, "isss", $user_id, $title, $deadline, $task_type);
            if (mysqli_stmt_execute($stmt)) {
                $message = ($task_type === 'exam') ? "Đã thêm lịch thi mới." : "Đã thêm việc cần làm mới.";
            } else {
                $error = "Không thể lưu dữ liệu, vui lòng thử lại.";
            }
        }
    } elseif ($action === 'toggle_task') {
        $task_id = (int)$_POST['task_id'];
        $stmt = mysqli_prepare($conn, "UPDATE tasks SET is_completed = 1 - is_completed WHERE id = ? AND user_id = ?");
        mysqli_stmt_bind_param($stmt, "ii", $task_id, $user_id);
        mysqli_stmt_execute($stmt);
        $message = "Đã cập nhật trạng thái.";
    } elseif ($action === 'delete_task') {
        $task_id = (int)$_POST['task_id'];
        $stmt = mysqli_prepare($conn, "DELETE FROM tasks WHERE id = ? AND user_id = ?");
        mysqli_stmt_bind_param($stmt, "ii", $task_id, $user_id);
        mysqli_stmt_execute($stmt);
        $message = "Đã xóa mục khỏi danh sách.";
    }
}

$exams = [];
$todos = [];
$stmt_all = mysqli_prepare($conn, "SELECT * FROM tasks WHERE user_id = ? ORDER BY is_completed ASC, deadline ASC");
mysqli_stmt_bind_param($stmt_all, "i", $user_id);
mysqli_stmt_execute($stmt_all);
$res_all = mysqli_stmt_get_result($stmt_all);

while ($row = mysqli_fetch_assoc($res_all)) {
    if ($row['task_type'] === 'exam') {
        $exams[] = $row;
    } else {
        $todos[] = $row;
    }
}

function renderCountdown($deadline, $is_completed) {
    if ($is_completed) {
        return ['Đã hoàn thành', 'done'];
    }
    $today = new DateTime(date('Y-m-d'));
    $due = new DateTime($deadline);
    $diff = (int)$today->diff($due)->format('%r%a');

    if ($diff < 0) {
        return ['Quá hạn ' . abs($diff) . ' ngày', 'urgent'];
    } elseif ($diff === 0) {
        return ['Diễn ra hôm nay', 'urgent'];
    } elseif ($diff <= 3) {
        return ["Còn $diff ngày", 'urgent'];
    }
    return ["Còn $diff ngày", ''];
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lộ trình & Lịch thi - GPA Tracker</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <nav class="navbar">
        <a href="index.php" class="nav-brand">GPA Tracker</a>
        <div class="nav-links">
            <a href="index.php">Tổng quan</a>
            <a href="grades.php">Quản lý điểm</a>
            <a href="planner.php" class="active">Lộ trình & Lịch thi</a>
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
            <h1>Lộ trình học tập & Đếm ngược lịch thi</h1>
        </div>

        <?php if ($message): ?>
            <div class="alert alert-success"><?= htmlspecialchars($message) ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <div class="card" style="margin-bottom: 24px;">
            <h3>Thêm kế hoạch học tập hoặc lịch thi</h3>
            <form method="POST" action="">
                <input type="hidden" name="action" value="add_task">
                <div class="form-grid-row">
                    <div style="grid-column: span 2;">
                        <label style="font-size: 13px; font-weight: 600; display: block; margin-bottom: 5px;">Nội dung / Tên môn thi</label>
                        <input type="text" name="title" class="form-control" placeholder="VD: Thi kết thúc học phần Phát triển Web / Nộp tiểu luận" required>
                    </div>
                    <div>
                        <label style="font-size: 13px; font-weight: 600; display: block; margin-bottom: 5px;">Phân loại</label>
                        <select name="task_type" class="form-control">
                            <option value="exam">Lịch thi (Đếm ngược)</option>
                            <option value="todo">Việc cần làm (To-do)</option>
                        </select>
                    </div>
                    <div>
                        <label style="font-size: 13px; font-weight: 600; display: block; margin-bottom: 5px;">Ngày thi / Hạn chót</label>
                        <input type="date" name="deadline" class="form-control" value="<?= date('Y-m-d') ?>" required>
                    </div>
                    <div>
                        <button type="submit" class="btn-primary">+ Thêm mới</button>
                    </div>
                </div>
            </form>
        </div>

        <div class="dashboard-grid" style="grid-template-columns: 1fr 1fr;">
            <div class="card">
                <h3>Lịch thi sắp tới (<?= count($exams) ?>)</h3>
                <?php if (count($exams) > 0): ?>
                    <?php foreach ($exams as $exam): ?>
                        <?php list($cd_text, $cd_class) = renderCountdown($exam['deadline'], $exam['is_completed']); ?>
                        <div class="planner-row <?= $exam['is_completed'] ? 'completed' : '' ?>">
                            <div class="planner-info">
                                <div>
                                    <div class="planner-title"><?= htmlspecialchars($exam['title']) ?></div>
                                    <div class="planner-meta">
                                        <span>Ngày thi: <strong><?= date('d/m/Y', strtotime($exam['deadline'])) ?></strong></span>
                                        <span class="countdown-pill <?= $cd_class ?>"><?= $cd_text ?></span>
                                    </div>
                                </div>
                            </div>
                            <div class="planner-actions">
                                <form method="POST" action="">
                                    <input type="hidden" name="action" value="toggle_task">
                                    <input type="hidden" name="task_id" value="<?= $exam['id'] ?>">
                                    <button type="submit" class="<?= $exam['is_completed'] ? 'btn-undo' : 'btn-check' ?>">
                                        <?= $exam['is_completed'] ? 'Hoàn tác' : 'Đã thi' ?>
                                    </button>
                                </form>
                                <form method="POST" action="">
                                    <input type="hidden" name="action" value="delete_task">
                                    <input type="hidden" name="task_id" value="<?= $exam['id'] ?>">
                                    <button type="submit" class="btn-danger-sm">Xóa</button>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="empty-state">Chưa có lịch thi nào được ghi nhận.</div>
                <?php endif; ?>
            </div>

            <div class="card">
                <h3>Danh sách việc cần làm (<?= count($todos) ?>)</h3>
                <?php if (count($todos) > 0): ?>
                    <?php foreach ($todos as $todo): ?>
                        <?php list($cd_text, $cd_class) = renderCountdown($todo['deadline'], $todo['is_completed']); ?>
                        <div class="planner-row <?= $todo['is_completed'] ? 'completed' : '' ?>">
                            <div class="planner-info">
                                <div>
                                    <div class="planner-title"><?= htmlspecialchars($todo['title']) ?></div>
                                    <div class="planner-meta">
                                        <span>Hạn: <strong><?= date('d/m/Y', strtotime($todo['deadline'])) ?></strong></span>
                                        <span class="countdown-pill <?= $cd_class ?>"><?= $cd_text ?></span>
                                    </div>
                                </div>
                            </div>
                            <div class="planner-actions">
                                <form method="POST" action="">
                                    <input type="hidden" name="action" value="toggle_task">
                                    <input type="hidden" name="task_id" value="<?= $todo['id'] ?>">
                                    <button type="submit" class="<?= $todo['is_completed'] ? 'btn-undo' : 'btn-check' ?>">
                                        <?= $todo['is_completed'] ? 'Hoàn tác' : 'Xong' ?>
                                    </button>
                                </form>
                                <form method="POST" action="">
                                    <input type="hidden" name="action" value="delete_task">
                                    <input type="hidden" name="task_id" value="<?= $todo['id'] ?>">
                                    <button type="submit" class="btn-danger-sm">Xóa</button>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="empty-state">Chưa có công việc nào trong danh sách.</div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>