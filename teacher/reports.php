<?php
require_once '../includes/auth.php';
require_once '../includes/functions.php';
requireTeacher();

$teacher_id = $_SESSION['user_id'];
$page_title = 'Reports & Analytics';

// Get filter parameters
$selected_class = $_GET['class_id'] ?? '';
$start_date = $_GET['start_date'] ?? date('Y-m-d', strtotime('-30 days'));
$end_date = $_GET['end_date'] ?? date('Y-m-d');

// Get all classes for this teacher
$stmt = $pdo->prepare("SELECT * FROM classes WHERE teacher_id = ? ORDER BY class_name");
$stmt->execute([$teacher_id]);
$classes = $stmt->fetchAll();

// Get attendance statistics
$where_conditions = ["c.teacher_id = ?"];
$params = [$teacher_id];

if ($selected_class) {
    $where_conditions[] = "a.class_id = ?";
    $params[] = $selected_class;
}

if ($start_date) {
    $where_conditions[] = "a.date >= ?";
    $params[] = $start_date;
}

if ($end_date) {
    $where_conditions[] = "a.date <= ?";
    $params[] = $end_date;
}

$where_clause = implode(" AND ", $where_conditions);

$sql = "
    SELECT 
        c.class_name,
        c.class_code,
        u.full_name,
        u.email,
        COUNT(a.attendance_id) as total_days,
        SUM(CASE WHEN a.status = 'present' THEN 1 ELSE 0 END) as present_days,
        SUM(CASE WHEN a.status = 'absent' THEN 1 ELSE 0 END) as absent_days,
        SUM(CASE WHEN a.status = 'late' THEN 1 ELSE 0 END) as late_days,
        SUM(CASE WHEN a.status = 'excused' THEN 1 ELSE 0 END) as excused_days,
        ROUND((SUM(CASE WHEN a.status = 'present' THEN 1 ELSE 0 END) / COUNT(a.attendance_id) * 100), 2) as percentage
    FROM classes c
    JOIN enrollments e ON c.class_id = e.class_id
    JOIN users u ON e.student_id = u.user_id
    LEFT JOIN attendance a ON e.class_id = a.class_id AND e.student_id = a.student_id
    WHERE $where_clause
    GROUP BY c.class_id, c.class_name, c.class_code, u.user_id, u.full_name, u.email
    ORDER BY c.class_name, u.full_name
";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$attendance_data = $stmt->fetchAll();

// Calculate overall statistics
$total_students = count($attendance_data);
$total_days = 0;
$total_present = 0;
$total_absent = 0;
$total_late = 0;
$total_excused = 0;

foreach ($attendance_data as $record) {
    $total_days += $record['total_days'];
    $total_present += $record['present_days'];
    $total_absent += $record['absent_days'];
    $total_late += $record['late_days'];
    $total_excused += $record['excused_days'];
}

$overall_percentage = $total_days > 0 ? calculateAttendancePercentage($total_present, $total_days) : 0;

include '../includes/header.php';
?>

<div class="row">
    <div class="col-lg-8">
        <div class="card shadow mb-4">
            <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
                <h6 class="m-0 font-weight-bold text-primary">Attendance Reports</h6>
                <button class="btn btn-sm btn-success" onclick="exportToCSV()">
                    <i class="bi bi-download me-1"></i>Export CSV
                </button>
            </div>
            <div class="card-body">
                <!-- Filters -->
                <form method="GET" class="row g-3 mb-4">
                    <div class="col-md-4">
                        <label for="class_id" class="form-label">Class</label>
                        <select class="form-select" id="class_id" name="class_id">
                            <option value="">All Classes</option>
                            <?php foreach ($classes as $class): ?>
                                <option value="<?= $class['class_id'] ?>" 
                                        <?= $selected_class == $class['class_id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($class['class_name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label for="start_date" class="form-label">Start Date</label>
                        <input type="date" class="form-control date-picker" id="start_date" name="start_date" 
                               value="<?= htmlspecialchars($start_date) ?>">
                    </div>
                    <div class="col-md-3">
                        <label for="end_date" class="form-label">End Date</label>
                        <input type="date" class="form-control date-picker" id="end_date" name="end_date" 
                               value="<?= htmlspecialchars($end_date) ?>">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">&nbsp;</label>
                        <div class="d-grid">
                            <button type="submit" class="btn btn-primary">Filter</button>
                        </div>
                    </div>
                </form>

                <?php if ($attendance_data): ?>
                    <div class="table-responsive">
                        <table class="table table-bordered" id="reportsTable">
                            <thead>
                                <tr>
                                    <th>Student</th>
                                    <th>Class</th>
                                    <th>Total Days</th>
                                    <th>Present</th>
                                    <th>Absent</th>
                                    <th>Late</th>
                                    <th>Excused</th>
                                    <th>Percentage</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($attendance_data as $record): ?>
                                    <?php $status_class = getAttendanceStatus($record['percentage']); ?>
                                    <tr>
                                        <td>
                                            <strong><?= htmlspecialchars($record['full_name']) ?></strong>
                                            <br><small class="text-muted"><?= htmlspecialchars($record['email']) ?></small>
                                        </td>
                                        <td>
                                            <?= htmlspecialchars($record['class_name']) ?>
                                            <br><small class="text-muted"><?= $record['class_code'] ?></small>
                                        </td>
                                        <td><?= $record['total_days'] ?></td>
                                        <td class="text-success"><?= $record['present_days'] ?></td>
                                        <td class="text-danger"><?= $record['absent_days'] ?></td>
                                        <td class="text-warning"><?= $record['late_days'] ?></td>
                                        <td class="text-info"><?= $record['excused_days'] ?></td>
                                        <td>
                                            <div class="progress" style="height: 20px;">
                                                <div class="progress-bar bg-<?= $status_class ?>" 
                                                     role="progressbar" 
                                                     style="width: <?= $record['percentage'] ?>%;" 
                                                     aria-valuenow="<?= $record['percentage'] ?>" 
                                                     aria-valuemin="0" 
                                                     aria-valuemax="100">
                                                    <?= $record['percentage'] ?>%
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="badge bg-<?= $status_class ?>">
                                                <?= ucfirst($status_class) ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="text-center py-4">
                        <i class="bi bi-graph-up fs-1 text-muted"></i>
                        <p class="text-muted mt-2">No attendance data found for the selected criteria.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <!-- Overall Statistics -->
        <div class="card shadow mb-4">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">Overall Statistics</h6>
            </div>
            <div class="card-body">
                <div class="row text-center">
                    <div class="col-6">
                        <h4 class="text-success"><?= $overall_percentage ?>%</h4>
                        <p class="text-muted mb-0">Overall Attendance</p>
                    </div>
                    <div class="col-6">
                        <h4 class="text-primary"><?= $total_students ?></h4>
                        <p class="text-muted mb-0">Total Students</p>
                    </div>
                </div>
                <hr>
                <div class="row text-center">
                    <div class="col-6">
                        <h4 class="text-success"><?= $total_present ?></h4>
                        <p class="text-muted mb-0">Present Days</p>
                    </div>
                    <div class="col-6">
                        <h4 class="text-danger"><?= $total_absent ?></h4>
                        <p class="text-muted mb-0">Absent Days</p>
                    </div>
                </div>
                <hr>
                <div class="row text-center">
                    <div class="col-6">
                        <h4 class="text-warning"><?= $total_late ?></h4>
                        <p class="text-muted mb-0">Late Days</p>
                    </div>
                    <div class="col-6">
                        <h4 class="text-info"><?= $total_excused ?></h4>
                        <p class="text-muted mb-0">Excused Days</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Attendance Chart -->
        <div class="card shadow mb-4">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">Attendance Breakdown</h6>
            </div>
            <div class="card-body">
                <canvas id="attendanceChart" width="400" height="200"></canvas>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="card shadow mb-4">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">Quick Actions</h6>
            </div>
            <div class="card-body">
                <div class="d-grid gap-2">
                    <a href="take_attendance.php" class="btn btn-outline-success">
                        <i class="bi bi-check-circle me-2"></i>Take Attendance
                    </a>
                    <a href="view_attendance.php" class="btn btn-outline-info">
                        <i class="bi bi-eye me-2"></i>View Attendance
                    </a>
                    <a href="classes.php" class="btn btn-outline-primary">
                        <i class="bi bi-book me-2"></i>Manage Classes
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Attendance chart
const ctx = document.getElementById('attendanceChart').getContext('2d');
const attendanceData = {
    present: <?= $total_present ?>,
    absent: <?= $total_absent ?>,
    late: <?= $total_late ?>,
    excused: <?= $total_excused ?>
};

new Chart(ctx, {
    type: 'doughnut',
    data: {
        labels: ['Present', 'Absent', 'Late', 'Excused'],
        datasets: [{
            data: [attendanceData.present, attendanceData.absent, attendanceData.late, attendanceData.excused],
            backgroundColor: ['#28a745', '#dc3545', '#ffc107', '#17a2b8'],
            borderWidth: 2,
            borderColor: '#fff'
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                position: 'bottom'
            }
        }
    }
});

function exportToCSV() {
    const table = document.getElementById('reportsTable');
    const rows = table.querySelectorAll('tbody tr');
    let csv = 'Student,Class,Total Days,Present,Absent,Late,Excused,Percentage,Status\n';
    
    rows.forEach(row => {
        const cells = row.querySelectorAll('td');
        const student = cells[0].textContent.trim();
        const className = cells[1].textContent.trim();
        const totalDays = cells[2].textContent.trim();
        const present = cells[3].textContent.trim();
        const absent = cells[4].textContent.trim();
        const late = cells[5].textContent.trim();
        const excused = cells[6].textContent.trim();
        const percentage = cells[7].textContent.trim();
        const status = cells[8].textContent.trim();
        
        csv += `"${student}","${className}","${totalDays}","${present}","${absent}","${late}","${excused}","${percentage}","${status}"\n`;
    });
    
    const blob = new Blob([csv], { type: 'text/csv' });
    const url = window.URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = 'attendance_report.csv';
    a.click();
    window.URL.revokeObjectURL(url);
}
</script>

<?php include '../includes/footer.php'; ?> 