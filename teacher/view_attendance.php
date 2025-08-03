<?php
require_once '../includes/auth.php';
require_once '../includes/functions.php';
requireTeacher();

$teacher_id = $_SESSION['user_id'];
$page_title = 'View Attendance';

$message = '';
$error = '';

// Get selected class and date
$selected_class_id = $_GET['class_id'] ?? '';
$selected_date = $_GET['date'] ?? '';

// Get all classes for this teacher
$stmt = $pdo->prepare("SELECT * FROM classes WHERE teacher_id = ? ORDER BY class_name");
$stmt->execute([$teacher_id]);
$classes = $stmt->fetchAll();

// Handle attendance updates
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_attendance'])) {
    $attendance_id = $_POST['attendance_id'] ?? 0;
    $new_status = $_POST['new_status'] ?? '';
    $old_status = $_POST['old_status'] ?? '';
    
    if ($attendance_id && $new_status && $old_status !== $new_status) {
        $stmt = $pdo->prepare("UPDATE attendance SET status = ? WHERE attendance_id = ? AND class_id IN (SELECT class_id FROM classes WHERE teacher_id = ?)");
        if ($stmt->execute([$new_status, $attendance_id, $teacher_id])) {
            // Log the change
            logAttendanceChange($attendance_id, $old_status, $new_status, $teacher_id);
            $message = 'Attendance updated successfully!';
        } else {
            $error = 'Failed to update attendance.';
        }
    }
}

// Get attendance records if class is selected
$attendance_records = [];
if ($selected_class_id) {
    $where_conditions = ["a.class_id = ?"];
    $params = [$selected_class_id];
    
    if ($selected_date) {
        $where_conditions[] = "a.date = ?";
        $params[] = $selected_date;
    }
    
    $where_clause = implode(" AND ", $where_conditions);
    
    $sql = "
        SELECT a.*, u.full_name, u.email 
        FROM attendance a 
        JOIN users u ON a.student_id = u.user_id 
        WHERE $where_clause
        ORDER BY u.full_name, a.date DESC
    ";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $attendance_records = $stmt->fetchAll();
}

include '../includes/header.php';
?>

<?php if ($message): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <i class="bi bi-check-circle me-2"></i><?= htmlspecialchars($message) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<?php if ($error): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <i class="bi bi-exclamation-triangle me-2"></i><?= htmlspecialchars($error) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<div class="row">
    <div class="col-lg-8">
        <div class="card shadow mb-4">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">View Attendance</h6>
            </div>
            <div class="card-body">
                <!-- Filters -->
                <form method="GET" class="row g-3 mb-4">
                    <div class="col-md-6">
                        <label for="class_id" class="form-label">Select Class</label>
                        <select class="form-select" id="class_id" name="class_id" onchange="this.form.submit()">
                            <option value="">Choose a class...</option>
                            <?php foreach ($classes as $class): ?>
                                <option value="<?= $class['class_id'] ?>" 
                                        <?= $selected_class_id == $class['class_id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($class['class_name']) ?> (<?= $class['class_code'] ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label for="date" class="form-label">Date (Optional)</label>
                        <input type="date" class="form-control date-picker" id="date" name="date" 
                               value="<?= htmlspecialchars($selected_date) ?>" onchange="this.form.submit()">
                    </div>
                </form>

                <?php if ($attendance_records): ?>
                    <div class="table-responsive">
                        <table class="table table-bordered">
                            <thead>
                                <tr>
                                    <th>Student Name</th>
                                    <th>Email</th>
                                    <th>Date</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($attendance_records as $record): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($record['full_name']) ?></td>
                                        <td><?= htmlspecialchars($record['email']) ?></td>
                                        <td><?= formatDate($record['date']) ?></td>
                                        <td>
                                            <span class="attendance-status status-<?= $record['status'] ?>">
                                                <?= ucfirst($record['status']) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <button class="btn btn-sm btn-outline-primary" 
                                                    onclick="editAttendance(<?= $record['attendance_id'] ?>, '<?= $record['status'] ?>', '<?= htmlspecialchars($record['full_name']) ?>')">
                                                <i class="bi bi-pencil"></i> Edit
                                            </button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php elseif ($selected_class_id): ?>
                    <div class="text-center py-4">
                        <i class="bi bi-calendar-x fs-1 text-muted"></i>
                        <p class="text-muted mt-2">No attendance records found for the selected criteria.</p>
                    </div>
                <?php else: ?>
                    <div class="text-center py-4">
                        <i class="bi bi-book fs-1 text-muted"></i>
                        <p class="text-muted mt-2">Please select a class to view attendance records.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card shadow mb-4">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">Quick Actions</h6>
            </div>
            <div class="card-body">
                <div class="d-grid gap-2">
                    <a href="take_attendance.php" class="btn btn-outline-success">
                        <i class="bi bi-check-circle me-2"></i>Take Attendance
                    </a>
                    <a href="classes.php" class="btn btn-outline-primary">
                        <i class="bi bi-book me-2"></i>Manage Classes
                    </a>
                    <a href="reports.php" class="btn btn-outline-info">
                        <i class="bi bi-graph-up me-2"></i>View Reports
                    </a>
                </div>
            </div>
        </div>

        <?php if ($selected_class_id && $attendance_records): ?>
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Attendance Summary</h6>
                </div>
                <div class="card-body">
                    <?php
                    $total_records = count($attendance_records);
                    $present_count = 0;
                    $absent_count = 0;
                    $late_count = 0;
                    $excused_count = 0;
                    
                    foreach ($attendance_records as $record) {
                        switch ($record['status']) {
                            case 'present': $present_count++; break;
                            case 'absent': $absent_count++; break;
                            case 'late': $late_count++; break;
                            case 'excused': $excused_count++; break;
                        }
                    }
                    
                    $percentage = $total_records > 0 ? calculateAttendancePercentage($present_count, $total_records) : 0;
                    ?>
                    
                    <div class="row text-center">
                        <div class="col-6">
                            <h4 class="text-success"><?= $percentage ?>%</h4>
                            <p class="text-muted mb-0">Attendance Rate</p>
                        </div>
                        <div class="col-6">
                            <h4 class="text-primary"><?= $total_records ?></h4>
                            <p class="text-muted mb-0">Total Records</p>
                        </div>
                    </div>
                    <hr>
                    <div class="row text-center">
                        <div class="col-6">
                            <h4 class="text-success"><?= $present_count ?></h4>
                            <p class="text-muted mb-0">Present</p>
                        </div>
                        <div class="col-6">
                            <h4 class="text-danger"><?= $absent_count ?></h4>
                            <p class="text-muted mb-0">Absent</p>
                        </div>
                    </div>
                    <hr>
                    <div class="row text-center">
                        <div class="col-6">
                            <h4 class="text-warning"><?= $late_count ?></h4>
                            <p class="text-muted mb-0">Late</p>
                        </div>
                        <div class="col-6">
                            <h4 class="text-info"><?= $excused_count ?></h4>
                            <p class="text-muted mb-0">Excused</p>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Edit Attendance Modal -->
<div class="modal fade" id="editAttendanceModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Edit Attendance</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="update_attendance" value="1">
                    <input type="hidden" name="attendance_id" id="editAttendanceId">
                    <input type="hidden" name="old_status" id="editOldStatus">
                    
                    <p>Student: <strong id="editStudentName"></strong></p>
                    
                    <div class="mb-3">
                        <label for="new_status" class="form-label">New Status</label>
                        <select class="form-select" id="new_status" name="new_status" required>
                            <option value="present">Present</option>
                            <option value="absent">Absent</option>
                            <option value="late">Late</option>
                            <option value="excused">Excused</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Update Attendance</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function editAttendance(attendanceId, currentStatus, studentName) {
    document.getElementById('editAttendanceId').value = attendanceId;
    document.getElementById('editOldStatus').value = currentStatus;
    document.getElementById('editStudentName').textContent = studentName;
    document.getElementById('new_status').value = currentStatus;
    
    new bootstrap.Modal(document.getElementById('editAttendanceModal')).show();
}
</script>

<?php include '../includes/footer.php'; ?> 