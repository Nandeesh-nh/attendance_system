<?php
require_once '../includes/auth.php';
require_once '../includes/functions.php';
requireTeacher();

$teacher_id = $_SESSION['user_id'];
$page_title = 'Take Attendance';

$message = '';
$error = '';

// Get selected class
$selected_class_id = $_GET['class_id'] ?? null;
$selected_date = $_POST['date'] ?? date('Y-m-d');

// Get all classes for this teacher
$stmt = $pdo->prepare("SELECT * FROM classes WHERE teacher_id = ? ORDER BY class_name");
$stmt->execute([$teacher_id]);
$classes = $stmt->fetchAll();

// Handle attendance submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_attendance'])) {
    $class_id = $_POST['class_id'] ?? 0;
    $date = $_POST['date'] ?? date('Y-m-d');
    $attendance_data = $_POST['attendance'] ?? [];
    
    if (empty($class_id)) {
        $error = 'Please select a class.';
    } else {
        // Check if attendance already exists for this date
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM attendance WHERE class_id = ? AND date = ?");
        $stmt->execute([$class_id, $date]);
        
        if ($stmt->fetchColumn() > 0) {
            $error = 'Attendance for this date has already been recorded.';
        } else {
            // Insert attendance records
            $stmt = $pdo->prepare("INSERT INTO attendance (class_id, student_id, date, status, recorded_by) VALUES (?, ?, ?, ?, ?)");
            $success_count = 0;
            
            foreach ($attendance_data as $student_id => $status) {
                if ($stmt->execute([$class_id, $student_id, $date, $status, $teacher_id])) {
                    $success_count++;
                }
            }
            
            if ($success_count > 0) {
                $message = "Attendance recorded successfully for $success_count students!";
                $selected_class_id = $class_id;
            } else {
                $error = 'Failed to record attendance. Please try again.';
            }
        }
    }
}

// Get enrolled students for selected class
$enrolled_students = [];
if ($selected_class_id) {
    $enrolled_students = getEnrolledStudents($selected_class_id);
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
                <h6 class="m-0 font-weight-bold text-primary">Take Attendance</h6>
            </div>
            <div class="card-body">
                <form method="POST" id="attendanceForm">
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="class_id" class="form-label">Select Class</label>
                            <select class="form-select" id="class_id" name="class_id" required onchange="loadStudents()">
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
                            <label for="date" class="form-label">Date</label>
                            <input type="date" class="form-control date-picker" id="date" name="date" 
                                   value="<?= htmlspecialchars($selected_date) ?>" required>
                        </div>
                    </div>

                    <?php if ($enrolled_students): ?>
                        <div class="mb-3">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <h6>Student Attendance</h6>
                                <div class="btn-group" role="group">
                                    <button type="button" class="btn btn-sm btn-success" onclick="markAll('present')">
                                        Mark All Present
                                    </button>
                                    <button type="button" class="btn btn-sm btn-danger" onclick="markAll('absent')">
                                        Mark All Absent
                                    </button>
                                    <button type="button" class="btn btn-sm btn-warning" onclick="markAll('late')">
                                        Mark All Late
                                    </button>
                                </div>
                            </div>
                            
                            <div class="table-responsive">
                                <table class="table table-bordered">
                                    <thead>
                                        <tr>
                                            <th>Student Name</th>
                                            <th>Email</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($enrolled_students as $student): ?>
                                            <tr>
                                                <td><?= htmlspecialchars($student['full_name']) ?></td>
                                                <td><?= htmlspecialchars($student['email']) ?></td>
                                                <td>
                                                    <select class="form-select form-select-sm attendance-status" 
                                                            name="attendance[<?= $student['user_id'] ?>]">
                                                        <option value="present">Present</option>
                                                        <option value="absent">Absent</option>
                                                        <option value="late">Late</option>
                                                        <option value="excused">Excused</option>
                                                    </select>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                            
                            <div class="d-grid">
                                <button type="submit" name="submit_attendance" class="btn btn-primary">
                                    <i class="bi bi-check-circle me-2"></i>Submit Attendance
                                </button>
                            </div>
                        </div>
                    <?php elseif ($selected_class_id): ?>
                        <div class="text-center py-4">
                            <i class="bi bi-people fs-1 text-muted"></i>
                            <p class="text-muted mt-2">No students enrolled in this class.</p>
                            <a href="manage_students.php?class_id=<?= $selected_class_id ?>" class="btn btn-primary">
                                Manage Students
                            </a>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-4">
                            <i class="bi bi-book fs-1 text-muted"></i>
                            <p class="text-muted mt-2">Please select a class to take attendance.</p>
                        </div>
                    <?php endif; ?>
                </form>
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
                    <a href="classes.php" class="btn btn-outline-primary">
                        <i class="bi bi-book me-2"></i>Manage Classes
                    </a>
                    <a href="view_attendance.php" class="btn btn-outline-info">
                        <i class="bi bi-eye me-2"></i>View Attendance
                    </a>
                    <a href="reports.php" class="btn btn-outline-success">
                        <i class="bi bi-graph-up me-2"></i>Generate Reports
                    </a>
                </div>
            </div>
        </div>

        <?php if ($selected_class_id && $enrolled_students): ?>
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Attendance Summary</h6>
                </div>
                <div class="card-body">
                    <div class="row text-center">
                        <div class="col-6">
                            <h4 class="text-success" id="presentCount">0</h4>
                            <p class="text-muted mb-0">Present</p>
                        </div>
                        <div class="col-6">
                            <h4 class="text-danger" id="absentCount">0</h4>
                            <p class="text-muted mb-0">Absent</p>
                        </div>
                    </div>
                    <hr>
                    <div class="row text-center">
                        <div class="col-6">
                            <h4 class="text-warning" id="lateCount">0</h4>
                            <p class="text-muted mb-0">Late</p>
                        </div>
                        <div class="col-6">
                            <h4 class="text-info" id="excusedCount">0</h4>
                            <p class="text-muted mb-0">Excused</p>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
function loadStudents() {
    const classId = document.getElementById('class_id').value;
    if (classId) {
        window.location.href = `take_attendance.php?class_id=${classId}`;
    }
}

function markAll(status) {
    const selects = document.querySelectorAll('.attendance-status');
    selects.forEach(select => {
        select.value = status;
    });
    updateSummary();
}

function updateSummary() {
    const selects = document.querySelectorAll('.attendance-status');
    let present = 0, absent = 0, late = 0, excused = 0;
    
    selects.forEach(select => {
        switch(select.value) {
            case 'present': present++; break;
            case 'absent': absent++; break;
            case 'late': late++; break;
            case 'excused': excused++; break;
        }
    });
    
    document.getElementById('presentCount').textContent = present;
    document.getElementById('absentCount').textContent = absent;
    document.getElementById('lateCount').textContent = late;
    document.getElementById('excusedCount').textContent = excused;
}

// Update summary when attendance status changes
document.addEventListener('DOMContentLoaded', function() {
    const selects = document.querySelectorAll('.attendance-status');
    selects.forEach(select => {
        select.addEventListener('change', updateSummary);
    });
    updateSummary();
});
</script>

<?php include '../includes/footer.php'; ?> 