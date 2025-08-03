<?php
require_once '../includes/auth.php';
require_once '../includes/functions.php';
requireTeacher();

$teacher_id = $_SESSION['user_id'];
$page_title = 'My Classes';

$message = '';
$error = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'create':
                $class_name = trim($_POST['class_name'] ?? '');
                $description = trim($_POST['description'] ?? '');
                
                if (empty($class_name)) {
                    $error = 'Class name is required.';
                } else {
                    $class_code = generateClassCode();
                    
                    $stmt = $pdo->prepare("INSERT INTO classes (teacher_id, class_name, class_code, description) VALUES (?, ?, ?, ?)");
                    if ($stmt->execute([$teacher_id, $class_name, $class_code, $description])) {
                        $message = 'Class created successfully!';
                    } else {
                        $error = 'Failed to create class. Please try again.';
                    }
                }
                break;
                
            case 'delete':
                $class_id = $_POST['class_id'] ?? 0;
                
                if ($class_id) {
                    $stmt = $pdo->prepare("DELETE FROM classes WHERE class_id = ? AND teacher_id = ?");
                    if ($stmt->execute([$class_id, $teacher_id])) {
                        $message = 'Class deleted successfully!';
                    } else {
                        $error = 'Failed to delete class.';
                    }
                }
                break;
        }
    }
}

// Get all classes for this teacher
$classes = getTeacherClasses($teacher_id);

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
                <h6 class="m-0 font-weight-bold text-primary">My Classes</h6>
                <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#createClassModal">
                    <i class="bi bi-plus-circle me-1"></i>Create New Class
                </button>
            </div>
            <div class="card-body">
                <?php if ($classes): ?>
                    <div class="table-responsive">
                        <table class="table table-bordered" width="100%" cellspacing="0">
                            <thead>
                                <tr>
                                    <th>Class Name</th>
                                    <th>Code</th>
                                    <th>Students</th>
                                    <th>Created</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($classes as $class): ?>
                                    <tr>
                                        <td>
                                            <strong><?= htmlspecialchars($class['class_name']) ?></strong>
                                            <?php if ($class['description']): ?>
                                                <br><small class="text-muted"><?= htmlspecialchars($class['description']) ?></small>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <span class="badge bg-primary"><?= $class['class_code'] ?></span>
                                        </td>
                                        <td><?= $class['student_count'] ?> students</td>
                                        <td><?= formatDate($class['created_at']) ?></td>
                                        <td>
                                            <div class="btn-group" role="group">
                                                <a href="take_attendance.php?class_id=<?= $class['class_id'] ?>" 
                                                   class="btn btn-sm btn-success" title="Take Attendance">
                                                    <i class="bi bi-check-circle"></i>
                                                </a>
                                                <a href="view_attendance.php?class_id=<?= $class['class_id'] ?>" 
                                                   class="btn btn-sm btn-info" title="View Attendance">
                                                    <i class="bi bi-eye"></i>
                                                </a>
                                                <a href="manage_students.php?class_id=<?= $class['class_id'] ?>" 
                                                   class="btn btn-sm btn-warning" title="Manage Students">
                                                    <i class="bi bi-people"></i>
                                                </a>
                                                <button type="button" class="btn btn-sm btn-danger" 
                                                        onclick="deleteClass(<?= $class['class_id'] ?>, '<?= htmlspecialchars($class['class_name']) ?>')"
                                                        title="Delete Class">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="text-center py-4">
                        <i class="bi bi-book fs-1 text-muted"></i>
                        <p class="text-muted mt-2">No classes found.</p>
                        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createClassModal">
                            Create Your First Class
                        </button>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card shadow mb-4">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">Quick Stats</h6>
            </div>
            <div class="card-body">
                <div class="row text-center">
                    <div class="col-6">
                        <div class="border-end">
                            <h4 class="text-primary"><?= count($classes) ?></h4>
                            <p class="text-muted mb-0">Total Classes</p>
                        </div>
                    </div>
                    <div class="col-6">
                        <h4 class="text-success"><?= array_sum(array_column($classes, 'student_count')) ?></h4>
                        <p class="text-muted mb-0">Total Students</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="card shadow mb-4">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">Class Codes</h6>
            </div>
            <div class="card-body">
                <p class="text-muted small">Share these codes with your students so they can enroll in your classes.</p>
                <?php if ($classes): ?>
                    <div class="list-group list-group-flush">
                        <?php foreach ($classes as $class): ?>
                            <div class="list-group-item d-flex justify-content-between align-items-center">
                                <span><?= htmlspecialchars($class['class_name']) ?></span>
                                <span class="badge bg-primary rounded-pill"><?= $class['class_code'] ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p class="text-muted">No classes to display.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Create Class Modal -->
<div class="modal fade" id="createClassModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Create New Class</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="create">
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="class_name" class="form-label">Class Name *</label>
                        <input type="text" class="form-control" id="class_name" name="class_name" required>
                    </div>
                    <div class="mb-3">
                        <label for="description" class="form-label">Description</label>
                        <textarea class="form-control" id="description" name="description" rows="3"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Create Class</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Delete Confirmation Modal -->
<div class="modal fade" id="deleteClassModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Delete Class</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to delete the class "<span id="deleteClassName"></span>"?</p>
                <p class="text-danger"><small>This action cannot be undone. All attendance records for this class will be deleted.</small></p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <form method="POST" style="display: inline;">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="class_id" id="deleteClassId">
                    <button type="submit" class="btn btn-danger">Delete Class</button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
function deleteClass(classId, className) {
    document.getElementById('deleteClassId').value = classId;
    document.getElementById('deleteClassName').textContent = className;
    new bootstrap.Modal(document.getElementById('deleteClassModal')).show();
}
</script>

<?php include '../includes/footer.php'; ?> 