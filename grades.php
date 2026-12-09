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

function convertGrade($score10) {
    if ($score10 >= 8.5) return ['A', 4.0];
    if ($score10 >= 7.0) return ['B', 3.0];
    if ($score10 >= 5.5) return ['C', 2.0];
    if ($score10 >= 4.0) return ['D', 1.0];
    return ['F', 0.0];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add_semester') {
        $semester_name = trim($_POST['semester_name']);
        if (empty($semester_name)) {
            $error = "Vui lòng nhập tên học kỳ.";
        } else {
            $stmt = mysqli_prepare($conn, "INSERT INTO semesters (user_id, semester_name) VALUES (?, ?)");
            mysqli_stmt_bind_param($stmt, "is", $user_id, $semester_name);
            if (mysqli_stmt_execute($stmt)) {
                $message = "Đã thêm học kỳ mới thành công.";
            } else {
                $error = "Không thể thêm học kỳ.";
            }
        }
    } elseif ($action === 'add_subject') {
        $semester_id = (int)$_POST['semester_id'];
        $course_code = trim($_POST['course_code'] ?? '');
        $subject_name = trim($_POST['subject_name']);
        $credits = (int)$_POST['credits'];
        $is_required = isset($_POST['is_required']) ? (int)$_POST['is_required'] : 1;
        $process_score = (float)$_POST['process_score'];
        $exam_score = (float)$_POST['exam_score'];
        $process_weight = (float)$_POST['process_weight'];

        $check = mysqli_prepare($conn, "SELECT id FROM semesters WHERE id = ? AND user_id = ?");
        mysqli_stmt_bind_param($check, "ii", $semester_id, $user_id);
        mysqli_stmt_execute($check);
        mysqli_stmt_store_result($check);

        if (mysqli_stmt_num_rows($check) === 0) {
            $error = "Học kỳ không hợp lệ.";
        } elseif (empty($subject_name) || $credits <= 0) {
            $error = "Tên môn học không được trống và số tín chỉ phải lớn hơn 0.";
        } elseif ($process_score < 0 || $process_score > 10 || $exam_score < 0 || $exam_score > 10) {
            $error = "Điểm thành phần phải nằm trong khoảng từ 0 đến 10.";
        } else {
            $exam_weight = 1 - $process_weight;
            $total_10 = round(($process_score * $process_weight) + ($exam_score * $exam_weight), 1);
            list($letter_grade, $score_4) = convertGrade($total_10);

            $sql = "INSERT INTO subjects (semester_id, course_code, subject_name, credits, is_required, process_score, exam_score, process_weight, total_10, letter_grade, score_4, status) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'graded')";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, "issiiddddsd", $semester_id, $course_code, $subject_name, $credits, $is_required, $process_score, $exam_score, $process_weight, $total_10, $letter_grade, $score_4);

            if (mysqli_stmt_execute($stmt)) {
                $message = "Đã thêm môn \"$subject_name\" (Tổng kết: $total_10 - Điểm $letter_grade).";
            } else {
                $error = "Có lỗi khi lưu môn học.";
            }
        }
    } elseif ($action === 'update_grade') {
        $subject_id = (int)$_POST['subject_id'];
        $process_score = (float)$_POST['process_score'];
        $exam_score = (float)$_POST['exam_score'];
        $process_weight = (float)$_POST['process_weight'];

        if ($process_score < 0 || $process_score > 10 || $exam_score < 0 || $exam_score > 10) {
            $error = "Điểm thành phần phải nằm trong khoảng từ 0 đến 10.";
        } else {
            $exam_weight = 1 - $process_weight;
            $total_10 = round(($process_score * $process_weight) + ($exam_score * $exam_weight), 1);
            list($letter_grade, $score_4) = convertGrade($total_10);

            $sql = "UPDATE subjects sub 
                    INNER JOIN semesters sem ON sub.semester_id = sem.id 
                    SET sub.process_score = ?, sub.exam_score = ?, sub.process_weight = ?, 
                        sub.total_10 = ?, sub.letter_grade = ?, sub.score_4 = ?, sub.status = 'graded'
                    WHERE sub.id = ? AND sem.user_id = ?";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, "ddddsdii", $process_score, $exam_score, $process_weight, $total_10, $letter_grade, $score_4, $subject_id, $user_id);

            if (mysqli_stmt_execute($stmt)) {
                $message = "Đã cập nhật điểm thành công (Tổng kết: $total_10 - Điểm $letter_grade).";
            } else {
                $error = "Không thể cập nhật điểm.";
            }
        }
    } elseif ($action === 'delete_semester') {
        $semester_id = (int)$_POST['semester_id'];
        $stmt = mysqli_prepare($conn, "DELETE FROM semesters WHERE id = ? AND user_id = ?");
        mysqli_stmt_bind_param($stmt, "ii", $semester_id, $user_id);
        mysqli_stmt_execute($stmt);
        $message = "Đã xóa học kỳ.";
    } elseif ($action === 'delete_subject') {
        $subject_id = (int)$_POST['subject_id'];
        $sql = "DELETE sub FROM subjects sub 
                INNER JOIN semesters sem ON sub.semester_id = sem.id 
                WHERE sub.id = ? AND sem.user_id = ?";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "ii", $subject_id, $user_id);
        mysqli_stmt_execute($stmt);
        $message = "Đã xóa học phần khỏi danh sách.";
    }
}

$semesters = [];
$stmt_sem = mysqli_prepare($conn, "SELECT id, semester_name FROM semesters WHERE user_id = ? ORDER BY id ASC");
mysqli_stmt_bind_param($stmt_sem, "i", $user_id);
mysqli_stmt_execute($stmt_sem);
$res_sem = mysqli_stmt_get_result($stmt_sem);
while ($row = mysqli_fetch_assoc($res_sem)) {
    $semesters[] = $row;
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quản lý điểm - GPA Tracker</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .tag-req { background: #eff6ff; color: var(--primary); padding: 2px 7px; border-radius: 4px; font-size: 11px; font-weight: 600; margin-left: 6px; white-space: nowrap; display: inline-block; }
        .tag-opt { background: #fefce8; color: #a16207; padding: 2px 7px; border-radius: 4px; font-size: 11px; font-weight: 600; margin-left: 6px; white-space: nowrap; display: inline-block; }
        .grade-planned { background: #f1f5f9; color: var(--muted); font-weight: 500; }
        .btn-edit-sm { background: #eff6ff; border: 1px solid #bfdbfe; color: var(--primary); padding: 5px 10px; border-radius: 6px; font-size: 12px; font-weight: 600; cursor: pointer; }
        .btn-edit-sm:hover { background: #dbeafe; }
        .modal-backdrop { display: none; position: fixed; inset: 0; background: rgba(15, 23, 42, 0.45); z-index: 200; place-items: center; padding: 16px; }
        .modal-box { background: #fff; width: 100%; max-width: 420px; border-radius: 12px; padding: 24px; box-shadow: 0 10px 25px rgba(0,0,0,0.12); }
    </style>
</head>
<body>
    <nav class="navbar">
        <a href="index.php" class="nav-brand">GPA Tracker</a>
        <div class="nav-links">
            <a href="index.php">Tổng quan</a>
            <a href="grades.php" class="active">Quản lý điểm</a>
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
            <h1>Lộ trình 8 học kỳ & Bảng điểm Sư phạm Tin học</h1>
        </div>

        <?php if ($message): ?>
            <div class="alert alert-success"><?= htmlspecialchars($message) ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <div class="dashboard-grid" style="grid-template-columns: 1fr 2fr; margin-bottom: 28px;">
            <div class="card">
                <h3>Tạo thêm học kỳ</h3>
                <form method="POST" action="">
                    <input type="hidden" name="action" value="add_semester">
                    <div class="form-group">
                        <label>Tên học kỳ</label>
                        <input type="text" name="semester_name" class="form-control" placeholder="VD: Học kỳ hè (2025-2026)" required>
                    </div>
                    <button type="submit" class="btn-primary">+ Tạo học kỳ</button>
                </form>
            </div>

            <div class="card">
                <h3>Thêm học phần ngoài khung</h3>
                <?php if (count($semesters) > 0): ?>
                <form method="POST" action="">
                    <input type="hidden" name="action" value="add_subject">
                    <div class="form-grid-row" style="margin-bottom: 12px;">
                        <div>
                            <label style="font-size: 13px; font-weight: 600; display: block; margin-bottom: 5px;">Chọn học kỳ</label>
                            <select name="semester_id" class="form-control" required>
                                <?php foreach ($semesters as $sem): ?>
                                    <option value="<?= $sem['id'] ?>"><?= htmlspecialchars($sem['semester_name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label style="font-size: 13px; font-weight: 600; display: block; margin-bottom: 5px;">Mã HP (nếu có)</label>
                            <input type="text" name="course_code" class="form-control" placeholder="VD: PHI1006">
                        </div>
                        <div>
                            <label style="font-size: 13px; font-weight: 600; display: block; margin-bottom: 5px;">Tên học phần</label>
                            <input type="text" name="subject_name" class="form-control" placeholder="VD: Học phần bổ sung" required>
                        </div>
                        <div>
                            <label style="font-size: 13px; font-weight: 600; display: block; margin-bottom: 5px;">Số tín chỉ</label>
                            <input type="number" name="credits" class="form-control" min="1" max="15" value="3" required>
                        </div>
                    </div>

                    <div class="form-grid-row">
                        <div>
                            <label style="font-size: 13px; font-weight: 600; display: block; margin-bottom: 5px;">Điểm quá trình (0-10)</label>
                            <input type="number" step="0.1" min="0" max="10" name="process_score" class="form-control" placeholder="8.5" required>
                        </div>
                        <div>
                            <label style="font-size: 13px; font-weight: 600; display: block; margin-bottom: 5px;">Điểm cuối kỳ (0-10)</label>
                            <input type="number" step="0.1" min="0" max="10" name="exam_score" class="form-control" placeholder="8.0" required>
                        </div>
                        <div>
                            <label style="font-size: 13px; font-weight: 600; display: block; margin-bottom: 5px;">Tỷ trọng (QT / CK)</label>
                            <select name="process_weight" class="form-control">
                                <option value="0.4" selected>40% QT - 60% CK</option>
                                <option value="0.3">30% QT - 70% CK</option>
                                <option value="0.5">50% QT - 50% CK</option>
                            </select>
                        </div>
                        <div>
                            <button type="submit" class="btn-primary">+ Lưu học phần</button>
                        </div>
                    </div>
                </form>
                <?php else: ?>
                    <p style="color: var(--muted); font-size: 14px;">Bạn cần tạo ít nhất một học kỳ ở khung bên trái.</p>
                <?php endif; ?>
            </div>
        </div>

        <?php if (count($semesters) > 0): ?>
            <?php foreach ($semesters as $sem): ?>
                <?php
                    $sem_id = $sem['id'];
                    $stmt_sub = mysqli_prepare($conn, "SELECT * FROM subjects WHERE semester_id = ? ORDER BY is_required DESC, id ASC");
                    mysqli_stmt_bind_param($stmt_sub, "i", $sem_id);
                    mysqli_stmt_execute($stmt_sub);
                    $res_sub = mysqli_stmt_get_result($stmt_sub);

                    $subjects = [];
                    $graded_credits = 0;
                    $total_sem_credits = 0;
                    $sem_points = 0;
                    while ($s = mysqli_fetch_assoc($res_sub)) {
                        $subjects[] = $s;
                        $total_sem_credits += $s['credits'];
                        if ($s['status'] === 'graded') {
                            $graded_credits += $s['credits'];
                            $sem_points += ($s['score_4'] * $s['credits']);
                        }
                    }
                    $sem_gpa = ($graded_credits > 0) ? round($sem_points / $graded_credits, 2) : 0.00;
                ?>
                <div class="semester-card">
                    <div class="semester-header">
                        <div class="semester-meta">
                            <strong style="font-size: 16px;"><?= htmlspecialchars($sem['semester_name']) ?></strong>
                            <span class="gpa-pill">GPA Kỳ: <?= $graded_credits > 0 ? number_format($sem_gpa, 2) : 'Chưa có điểm' ?></span>
                            <span style="color: var(--muted);">Tín chỉ đạt: <strong><?= $graded_credits ?> / <?= $total_sem_credits ?></strong></span>
                        </div>
                        <form method="POST" action="" onsubmit="return confirm('Xóa học kỳ này sẽ xóa toàn bộ môn học bên trong. Bạn chắc chắn chứ?');">
                            <input type="hidden" name="action" value="delete_semester">
                            <input type="hidden" name="semester_id" value="<?= $sem_id ?>">
                            <button type="submit" class="btn-danger-sm">Xóa học kỳ</button>
                        </form>
                    </div>

                    <?php if (count($subjects) > 0): ?>
                        <div class="table-responsive">
                            <table class="grade-table">
                                <thead>
                                    <tr>
                                        <th style="width: 50px; text-align: center;">STT</th>
                                        <th>Mã HP</th>
                                        <th>Tên học phần</th>
                                        <th>TC</th>
                                        <th>Điểm QT</th>
                                        <th>Điểm CK</th>
                                        <th>Tổng (10)</th>
                                        <th>Trạng thái / Điểm</th>
                                        <th>Hệ 4.0</th>
                                        <th>Thao tác</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php $stt = 1; ?>
                                    <?php foreach ($subjects as $sub): ?>
                                        <?php
                                            $is_graded = ($sub['status'] === 'graded');
                                            $first_char = $is_graded ? substr($sub['letter_grade'], 0, 1) : '';
                                        ?>
                                        <tr>
                                            <td style="text-align: center; color: var(--muted); font-weight: 600;"><?= $stt++ ?></td>
                                            <td style="color: var(--muted); font-family: monospace; font-size: 13px;"><?= htmlspecialchars($sub['course_code'] ?: '—') ?></td>
                                            <td>
                                                <strong><?= htmlspecialchars($sub['subject_name']) ?></strong>
                                                <?php if ((int)$sub['is_required'] === 1): ?>
                                                    <span class="tag-req">Bắt buộc</span>
                                                <?php else: ?>
                                                    <span class="tag-opt">Tự chọn</span>
                                                <?php endif; ?>
                                            </td>
                                            <td><?= $sub['credits'] ?></td>
                                            <td><?= $is_graded ? number_format($sub['process_score'], 1) : '—' ?></td>
                                            <td><?= $is_graded ? number_format($sub['exam_score'], 1) : '—' ?></td>
                                            <td><strong><?= $is_graded ? number_format($sub['total_10'], 1) : '—' ?></strong></td>
                                            <td>
                                                <?php if ($is_graded): ?>
                                                    <span class="grade-badge grade-<?= $first_char ?>"><?= $sub['letter_grade'] ?></span>
                                                <?php else: ?>
                                                    <span class="grade-badge grade-planned">Chưa học</span>
                                                <?php endif; ?>
                                            </td>
                                            <td><strong><?= $is_graded ? number_format($sub['score_4'], 1) : '—' ?></strong></td>
                                            <td style="white-space: nowrap;">
                                                <button type="button" class="btn-edit-sm"
                                                    onclick="openGradeModal(<?= $sub['id'] ?>, '<?= htmlspecialchars(addslashes($sub['subject_name'])) ?>', <?= $sub['process_score'] ?>, <?= $sub['exam_score'] ?>, <?= $sub['process_weight'] ?>, <?= $is_graded ? 'true' : 'false' ?>)">
                                                    <?= $is_graded ? 'Sửa điểm' : 'Nhập điểm' ?>
                                                </button>
                                                <form method="POST" action="" style="display:inline;" onsubmit="return confirm('Xóa học phần này khỏi lộ trình?');">
                                                    <input type="hidden" name="action" value="delete_subject">
                                                    <input type="hidden" name="subject_id" value="<?= $sub['id'] ?>">
                                                    <button type="submit" class="btn-danger-sm">Xóa</button>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="empty-state" style="padding: 24px;">Học kỳ này chưa có học phần nào.</div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="card empty-state">
                Bạn chưa có học kỳ nào. Hãy tạo học kỳ mới ở khung phía trên!
            </div>
        <?php endif; ?>
    </div>

    <div class="modal-backdrop" id="gradeModal">
        <div class="modal-box">
            <h3 id="modalTitle" style="margin-bottom: 16px; color: var(--primary);">Nhập điểm học phần</h3>
            <form method="POST" action="">
                <input type="hidden" name="action" value="update_grade">
                <input type="hidden" name="subject_id" id="modalSubjectId">
                <div class="form-group">
                    <label>Điểm quá trình (0 - 10)</label>
                    <input type="number" step="0.1" min="0" max="10" name="process_score" id="modalProcessScore" required>
                </div>
                <div class="form-group">
                    <label>Điểm cuối kỳ (0 - 10)</label>
                    <input type="number" step="0.1" min="0" max="10" name="exam_score" id="modalExamScore" required>
                </div>
                <div class="form-group">
                    <label>Tỷ trọng đánh giá (QT / CK)</label>
                    <select name="process_weight" id="modalWeight" class="form-control">
                        <option value="0.4">40% Quá trình - 60% Cuối kỳ</option>
                        <option value="0.3">30% Quá trình - 70% Cuối kỳ</option>
                        <option value="0.5">50% Quá trình - 50% Cuối kỳ</option>
                    </select>
                </div>
                <div style="display: flex; gap: 10px; justify-content: flex-end; margin-top: 20px;">
                    <button type="button" onclick="closeGradeModal()" style="padding: 9px 16px; border: 1px solid var(--border); background: #fff; border-radius: 8px; cursor: pointer;">Hủy</button>
                    <button type="submit" class="btn-primary" style="width: auto; padding: 9px 20px;">Lưu điểm</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openGradeModal(id, name, qt, ck, weight, isGraded) {
            document.getElementById('modalSubjectId').value = id;
            document.getElementById('modalTitle').innerText = (isGraded ? 'Sửa điểm: ' : 'Nhập điểm: ') + name;
            document.getElementById('modalProcessScore').value = isGraded ? qt : '';
            document.getElementById('modalExamScore').value = isGraded ? ck : '';
            document.getElementById('modalWeight').value = weight;
            document.getElementById('gradeModal').style.display = 'grid';
        }

        function closeGradeModal() {
            document.getElementById('gradeModal').style.display = 'none';
        }
    </script>
</body>
</html>