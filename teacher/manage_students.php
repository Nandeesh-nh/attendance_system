<?php
require_once '../includes/auth.php';
require_once '../includes/functions.php';
requireTeacher();

$teacher_id = $_SESSION['user_id'];
$page_title = 'Manage Students';

$message = '';
$error = '';

// Get selected class
$selected_class_id = $_GET['class_id'] ?? '';

// Get all classes for this teacher
$stmt = $pdo->prepare("SELECT * FROM classes WHERE teacher_id = ? ORDER BY class_name");
$stmt->execute([$teacher_id]);
$classes = $stmt->fetchAll();

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'enroll':
                $class_id = $_POST['class_id'] ?? 0;
                $student_username = trim($_POST['student_username'] ?? '');
                
                if (empty($class_id) || empty($student_username)) {
                    $error = 'Please select a class and enter student username.';
                } else {
                    // Check if student exists
                    $stmt = $pdo->prepare("SELECT user_id, full_name FROM users WHERE username = ? AND role = 'student'");
                    $stmt->execute([$student_username]);
                    $student = $stmt->fetch();
                    
                    if (!$student) {
                        $error = 'Student not found. Please check the username.';
                    } else {
                        // Check if already enrolled
                        if (isStudentEnrolled($student['user_id'], $class_id)) {
                            $error = 'Student is already enrolled in this class.';
                        } else {
                            $stmt = $pdo->prepare("INSERT INTO enrollments (class_id, student_id) VALUES (?, ?)");
                            if ($stmt->execute([$class_id, $student['user_id']])) {
                                $message = "Student {$student['full_name']} enrolled successfully!";
                                $selected_class_id = $class_id;
                            } else {
                                $error = 'Failed to enroll student.';
                            }
                        }
                    }
                }
                break;
                
            case 'unenroll':
                $enrollment_id = $_POST['enrollment_id'] ?? 0;
                
                if ($enrollment_id) {
                    $stmt = $pdo->prepare("DELETE FROM enrollments WHERE enrollment_id = ? AND class_id IN (SELECT class_id FROM classes WHERE teacher_id = ?)");
                    if ($stmt->execute([$enrollment_id, $teacher_id])) {
                        $message = 'Student unenrolled successfully!';
                    } else {
                        $error = 'Failed to unenroll student.';
                    }
                }
                break;
        }
    }
}

// Get enrolled students for selected class
$enrolled_students = [];
if ($selected_class_id) {
    $stmt = $pdo->prepare("
        SELECT e.enrollment_id, u.user_id, u.full_name, u.email, u.username, e.enrolled_at
        FROM enrollments e
        JOIN users u ON e.student_id = u.user_id
        WHERE e.class_id = ?
        ORDER BY u.full_name
    ");
    $stmt->execute([$selected_class_id]);
    $enrolled_students = $stmt->fetchAll();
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
            <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
                <h6 class="m-0 font-weight-bold text-primary">Manage Students</h6>
                <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#enrollStudentModal">
                    <i class="bi bi-person-plus me-1"></i>Enroll Student
                </button>
            </div>
            <div class="card-body">
                <!-- Class Selection -->
                <form method="GET" class="row g-3 mb-4">
                    <div class="col-md-8">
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
                    <div class="col-md-4">
                        <label class="form-label">&nbsp;</label>
                        <div class="d-grid">
                            <button type="submit" class="btn btn-outline-primary">View Students</button>
                        </div>
                    </div>
                </form>

                <?php if ($selected_class_id && $enrolled_students): ?>
                    <div class="table-responsive">
                        <table class="table table-bordered">
                            <thead>
                                <tr>
                                    <th>Student Name</th>
                                    <th>Username</th>
                                    <th>Email</th>
                                    <th>Enrolled Date</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($enrolled_students as $student): ?>
                                    <tr>
                                        <td><strong><?= htmlspecialchars($student['full_name']) ?></strong></td>
                                        <td><?= htmlspecialchars($student['username']) ?></td>
                                        <td><?= htmlspecialchars($student['email']) ?></td>
                                        <td><?= formatDate($student['enrolled_at']) ?></td>
                                        <td>
                                            <button class="btn btn-sm btn-danger" 
                                                    onclick="unenrollStudent(<?= $student['enrollment_id'] ?>, '<?= htmlspecialchars($student['full_name']) ?>')">
                                                <i class="bi bi-person-x"></i> Unenroll
                                            </button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php elseif ($selected_class_id): ?>
                    <div class="text-center py-4">
                        <i class="bi bi-people fs-1 text-muted"></i>
                        <p class="text-muted mt-2">No students enrolled in this class.</p>
                        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#enrollStudentModal">
                            <i class="bi bi-person-plus me-2"></i>Enroll First Student
                        </button>
                    </div>
                <?php else: ?>
                    <div class="text-center py-4">
                        <i class="bi bi-book fs-1 text-muted"></i>
                        <p class="text-muted mt-2">Please select a class to manage students.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <!-- Class Information -->
        <?php if ($selected_class_id): ?>
            <?php 
            $selected_class = null;
            foreach ($classes as $class) {
                if ($class['class_id'] == $selected_class_id) {
                    $selected_class = $class;
                    break;
                }
            }
            ?>
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Class Information</h6>
                </div>
                <div class="card-body">
                    <h5><?= htmlspecialchars($selected_class['class_name']) ?></h5>
                    <p class="text-muted"><?= htmlspecialchars($selected_class['description']) ?></p>
                    
                    <div class="row text-center">
                        <div class="col-6">
                            <h4 class="text-primary"><?= count($enrolled_students) ?></h4>
                            <p class="text-muted mb-0">Enrolled Students</p>
                        </div>
                        <div class="col-6">
                            <h4 class="text-success"><?= $selected_class['class_code'] ?></h4>
                            <p class="text-muted mb-0">Class Code</p>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <!-- Quick Actions -->
        <div class="card shadow mb-4">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">Quick Actions</h6>
            </div>
            <div class="card-body">
                <div class="d-grid gap-2">
                    <a href="classes.php" class="btn btn-outline-primary">
                        <i class="bi bi-book me-2"></i>Manage Classes
                    </a>
                    <a href="take_attendance.php" class="btn btn-outline-success">
                        <i class="bi bi-check-circle me-2"></i>Take Attendance
                    </a>
                    <a href="reports.php" class="btn btn-outline-info">
                        <i class="bi bi-graph-up me-2"></i>View Reports
                    </a>
                </div>
            </div>
        </div>

        <!-- Instructions -->
        <div class="card shadow mb-4">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">Instructions</h6>
            </div>
            <div class="card-body">
                <ul class="list-unstyled small">
                    <li><i class="bi bi-info-circle me-2"></i>Select a class to view enrolled students</li>
                    <li><i class="bi bi-person-plus me-2"></i>Use "Enroll Student" to add new students</li>
                    <li><i class="bi bi-person-x me-2"></i>Click "Unenroll" to remove students</li>
                    <li><i class="bi bi-share me-2"></i>Share the class code with students</li>
                </ul>
            </div>
        </div>
    </div>
</div>

<!-- Enroll Student Modal -->
<div class="modal fade" id="enrollStudentModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Enroll Student</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="action" value="enroll">
                    
                    <div class="mb-3">
                        <label for="modal_class_id" class="form-label">Class</label>
                        <select class="form-select" id="modal_class_id" name="class_id" required>
                            <option value="">Select a class...</option>
                            <?php foreach ($classes as $class): ?>
                                <option value="<?= $class['class_id'] ?>" 
                                        <?= $selected_class_id == $class['class_id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($class['class_name']) ?> (<?= $class['class_code'] ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label for="student_username" class="form-label">Student Username</label>
                        <input type="text" class="form-control" id="student_username" name="student_username" required>
                        <div class="form-text">Enter the student's username to enroll them in the class</div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Enroll Student</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Unenroll Confirmation Modal -->
<div class="modal fade" id="unenrollStudentModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Unenroll Student</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to unenroll <strong id="unenrollStudentName"></strong> from this class?</p>
                <p class="text-danger"><small>This action cannot be undone. The student will lose access to this class.</small></p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <form method="POST" style="display: inline;">
                    <input type="hidden" name="action" value="unenroll">
                    <input type="hidden" name="enrollment_id" id="unenrollEnrollmentId">
                    <button type="submit" class="btn btn-danger">Unenroll Student</button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
function unenrollStudent(enrollmentId, studentName) {
    document.getElementById('unenrollEnrollmentId').value = enrollmentId;
    document.getElementById('unenrollStudentName').textContent = studentName;
    new bootstrap.Modal(document.getElementById('unenrollStudentModal')).show();
}
</script>

<?php include '../includes/footer.php'; ?> 