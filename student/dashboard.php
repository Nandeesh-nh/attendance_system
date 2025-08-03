<?php
require_once '../includes/auth.php';
require_once '../includes/functions.php';
requireStudent();

$student_id = $_SESSION['user_id'];
$page_title = 'Student Dashboard';

// Get student's classes with attendance statistics
$classes = getStudentClasses($student_id);

// Calculate overall statistics
$total_classes = count($classes);
$total_days = 0;
$total_present = 0;

foreach ($classes as $class) {
    $total_days += $class['total_days'];
    $total_present += $class['present_days'];
}

$overall_percentage = $total_days > 0 ? calculateAttendancePercentage($total_present, $total_days) : 0;

// Get recent attendance records
$stmt = $pdo->prepare("
    SELECT a.*, c.class_name 
    FROM attendance a 
    JOIN classes c ON a.class_id = c.class_id 
    WHERE a.student_id = ? 
    ORDER BY a.date DESC 
    LIMIT 10
");
$stmt->execute([$student_id]);
$recent_attendance = $stmt->fetchAll();

include '../includes/header.php';
?>

<div class="row">
    <!-- Statistics Cards -->
    <div class="col-xl-3 col-md-6 mb-4">
        <div class="card border-left-primary shadow h-100 py-2">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                            Enrolled Classes
                        </div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?= $total_classes ?></div>
                    </div>
                    <div class="col-auto">
                        <i class="bi bi-book fs-2 text-gray-300"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-md-6 mb-4">
        <div class="card border-left-success shadow h-100 py-2">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                            Overall Attendance
                        </div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?= $overall_percentage ?>%</div>
                    </div>
                    <div class="col-auto">
                        <i class="bi bi-check-circle fs-2 text-gray-300"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-md-6 mb-4">
        <div class="card border-left-info shadow h-100 py-2">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-info text-uppercase mb-1">
                            Total Days
                        </div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?= $total_days ?></div>
                    </div>
                    <div class="col-auto">
                        <i class="bi bi-calendar fs-2 text-gray-300"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-md-6 mb-4">
        <div class="card border-left-warning shadow h-100 py-2">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">
                            Present Days
                        </div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?= $total_present ?></div>
                    </div>
                    <div class="col-auto">
                        <i class="bi bi-person-check fs-2 text-gray-300"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <!-- Class Attendance Overview -->
    <div class="col-lg-8">
        <div class="card shadow mb-4">
            <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
                <h6 class="m-0 font-weight-bold text-primary">My Classes</h6>
                <a href="attendance.php" class="btn btn-sm btn-primary">View Details</a>
            </div>
            <div class="card-body">
                <?php if ($classes): ?>
                    <div class="row">
                        <?php foreach ($classes as $class): ?>
                            <?php 
                            $percentage = $class['total_days'] > 0 ? calculateAttendancePercentage($class['present_days'], $class['total_days']) : 0;
                            $status_class = getAttendanceStatus($percentage);
                            ?>
                            <div class="col-md-6 mb-4">
                                <div class="card h-100">
                                    <div class="card-body">
                                        <h6 class="card-title"><?= htmlspecialchars($class['class_name']) ?></h6>
                                        <p class="card-text text-muted small"><?= $class['class_code'] ?></p>
                                        
                                        <div class="progress mb-3" style="height: 8px;">
                                            <div class="progress-bar bg-<?= $status_class ?>" 
                                                 role="progressbar" 
                                                 style="width: <?= $percentage ?>%;" 
                                                 aria-valuenow="<?= $percentage ?>" 
                                                 aria-valuemin="0" 
                                                 aria-valuemax="100">
                                            </div>
                                        </div>
                                        
                                        <div class="d-flex justify-content-between align-items-center">
                                            <span class="badge bg-<?= $status_class ?>"><?= $percentage ?>%</span>
                                            <small class="text-muted">
                                                <?= $class['present_days'] ?>/<?= $class['total_days'] ?> days
                                            </small>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="text-center py-4">
                        <i class="bi bi-book fs-1 text-muted"></i>
                        <p class="text-muted mt-2">You are not enrolled in any classes yet.</p>
                        <p class="text-muted small">Contact your teacher to get enrolled in a class.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Recent Attendance -->
    <div class="col-lg-4">
        <div class="card shadow mb-4">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">Recent Attendance</h6>
            </div>
            <div class="card-body">
                <?php if ($recent_attendance): ?>
                    <div class="list-group list-group-flush">
                        <?php foreach ($recent_attendance as $record): ?>
                            <div class="list-group-item d-flex justify-content-between align-items-center">
                                <div>
                                    <strong><?= htmlspecialchars($record['class_name']) ?></strong>
                                    <br><small class="text-muted"><?= formatDate($record['date']) ?></small>
                                </div>
                                <span class="attendance-status status-<?= $record['status'] ?>">
                                    <?= ucfirst($record['status']) ?>
                                </span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <div class="text-center mt-3">
                        <a href="attendance.php" class="btn btn-sm btn-outline-primary">View All Records</a>
                    </div>
                <?php else: ?>
                    <div class="text-center py-4">
                        <i class="bi bi-calendar-check fs-1 text-muted"></i>
                        <p class="text-muted mt-2">No attendance records found.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Quick Stats -->
        <div class="card shadow mb-4">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">Attendance Summary</h6>
            </div>
            <div class="card-body">
                <div class="row text-center">
                    <div class="col-6">
                        <h4 class="text-success"><?= $overall_percentage ?>%</h4>
                        <p class="text-muted mb-0">Overall</p>
                    </div>
                    <div class="col-6">
                        <h4 class="text-primary"><?= $total_classes ?></h4>
                        <p class="text-muted mb-0">Classes</p>
                    </div>
                </div>
                <hr>
                <div class="row text-center">
                    <div class="col-6">
                        <h4 class="text-success"><?= $total_present ?></h4>
                        <p class="text-muted mb-0">Present</p>
                    </div>
                    <div class="col-6">
                        <h4 class="text-danger"><?= $total_days - $total_present ?></h4>
                        <p class="text-muted mb-0">Absent</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?> 