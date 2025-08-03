<?php
require_once '../includes/auth.php';
require_once '../includes/functions.php';
requireTeacher();

$teacher_id = $_SESSION['user_id'];
$page_title = 'Teacher Dashboard';

// Get class count
$stmt = $pdo->prepare("SELECT COUNT(*) FROM classes WHERE teacher_id = ?");
$stmt->execute([$teacher_id]);
$class_count = $stmt->fetchColumn();

// Get total students
$stmt = $pdo->prepare("
    SELECT COUNT(DISTINCT e.student_id) 
    FROM enrollments e 
    JOIN classes c ON e.class_id = c.class_id 
    WHERE c.teacher_id = ?
");
$stmt->execute([$teacher_id]);
$student_count = $stmt->fetchColumn();

// Get today's attendance count
$stmt = $pdo->prepare("
    SELECT COUNT(*) 
    FROM attendance a 
    JOIN classes c ON a.class_id = c.class_id 
    WHERE c.teacher_id = ? AND a.date = CURDATE()
");
$stmt->execute([$teacher_id]);
$today_attendance = $stmt->fetchColumn();

// Get recent classes
$stmt = $pdo->prepare("
    SELECT c.*, COUNT(e.student_id) as student_count 
    FROM classes c 
    LEFT JOIN enrollments e ON c.class_id = e.class_id 
    WHERE c.teacher_id = ? 
    GROUP BY c.class_id 
    ORDER BY c.created_at DESC 
    LIMIT 5
");
$stmt->execute([$teacher_id]);
$recent_classes = $stmt->fetchAll();

// Get attendance statistics for the last 7 days
$stmt = $pdo->prepare("
    SELECT 
        DATE(a.date) as attendance_date,
        COUNT(*) as total_records,
        SUM(CASE WHEN a.status = 'present' THEN 1 ELSE 0 END) as present_count,
        SUM(CASE WHEN a.status = 'absent' THEN 1 ELSE 0 END) as absent_count,
        SUM(CASE WHEN a.status = 'late' THEN 1 ELSE 0 END) as late_count
    FROM attendance a 
    JOIN classes c ON a.class_id = c.class_id 
    WHERE c.teacher_id = ? 
    AND a.date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
    GROUP BY DATE(a.date)
    ORDER BY a.date DESC
    LIMIT 7
");
$stmt->execute([$teacher_id]);
$weekly_stats = $stmt->fetchAll();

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
                            Total Classes
                        </div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?= $class_count ?></div>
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
                            Total Students
                        </div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?= $student_count ?></div>
                    </div>
                    <div class="col-auto">
                        <i class="bi bi-people fs-2 text-gray-300"></i>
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
                            Today's Attendance
                        </div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?= $today_attendance ?></div>
                    </div>
                    <div class="col-auto">
                        <i class="bi bi-calendar-check fs-2 text-gray-300"></i>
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
                            Quick Actions
                        </div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800">
                            <a href="take_attendance.php" class="btn btn-sm btn-primary">Take Attendance</a>
                        </div>
                    </div>
                    <div class="col-auto">
                        <i class="bi bi-lightning fs-2 text-gray-300"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <!-- Recent Classes -->
    <div class="col-lg-8">
        <div class="card shadow mb-4">
            <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
                <h6 class="m-0 font-weight-bold text-primary">Recent Classes</h6>
                <a href="classes.php" class="btn btn-sm btn-primary">View All</a>
            </div>
            <div class="card-body">
                <?php if ($recent_classes): ?>
                    <div class="table-responsive">
                        <table class="table table-bordered" width="100%" cellspacing="0">
                            <thead>
                                <tr>
                                    <th>Class Name</th>
                                    <th>Code</th>
                                    <th>Students</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recent_classes as $class): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($class['class_name']) ?></td>
                                        <td><span class="badge bg-secondary"><?= $class['class_code'] ?></span></td>
                                        <td><?= $class['student_count'] ?> students</td>
                                        <td>
                                            <a href="take_attendance.php?class_id=<?= $class['class_id'] ?>" 
                                               class="btn btn-sm btn-success">
                                                <i class="bi bi-check-circle"></i> Take Attendance
                                            </a>
                                            <a href="view_attendance.php?class_id=<?= $class['class_id'] ?>" 
                                               class="btn btn-sm btn-info">
                                                <i class="bi bi-eye"></i> View
                                            </a>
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
                        <a href="classes.php" class="btn btn-primary">Create Your First Class</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Weekly Attendance Chart -->
    <div class="col-lg-4">
        <div class="card shadow mb-4">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">Weekly Attendance</h6>
            </div>
            <div class="card-body">
                <canvas id="weeklyChart" width="400" height="200"></canvas>
            </div>
        </div>
    </div>
</div>

<script>
// Weekly attendance chart
const ctx = document.getElementById('weeklyChart').getContext('2d');
const weeklyData = <?= json_encode($weekly_stats) ?>;

const labels = weeklyData.map(item => {
    const date = new Date(item.attendance_date);
    return date.toLocaleDateString('en-US', { month: 'short', day: 'numeric' });
}).reverse();

const presentData = weeklyData.map(item => item.present_count).reverse();
const absentData = weeklyData.map(item => item.absent_count).reverse();
const lateData = weeklyData.map(item => item.late_count).reverse();

new Chart(ctx, {
    type: 'line',
    data: {
        labels: labels,
        datasets: [{
            label: 'Present',
            data: presentData,
            borderColor: '#28a745',
            backgroundColor: 'rgba(40, 167, 69, 0.1)',
            tension: 0.1
        }, {
            label: 'Absent',
            data: absentData,
            borderColor: '#dc3545',
            backgroundColor: 'rgba(220, 53, 69, 0.1)',
            tension: 0.1
        }, {
            label: 'Late',
            data: lateData,
            borderColor: '#ffc107',
            backgroundColor: 'rgba(255, 193, 7, 0.1)',
            tension: 0.1
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        scales: {
            y: {
                beginAtZero: true,
                ticks: {
                    stepSize: 1
                }
            }
        },
        plugins: {
            legend: {
                position: 'bottom'
            }
        }
    }
});
</script>

<?php include '../includes/footer.php'; ?> 