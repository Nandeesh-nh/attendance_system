<?php
require_once '../includes/auth.php';
require_once '../includes/functions.php';
requireStudent();

$student_id = $_SESSION['user_id'];
$page_title = 'My Attendance';

// Get filter parameters
$selected_class = $_GET['class_id'] ?? '';
$start_date = $_GET['start_date'] ?? '';
$end_date = $_GET['end_date'] ?? '';

// Get student's classes
$classes = getStudentClasses($student_id);

// Get attendance records based on filters
$where_conditions = ["a.student_id = ?"];
$params = [$student_id];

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
    SELECT a.*, c.class_name, c.class_code 
    FROM attendance a 
    JOIN classes c ON a.class_id = c.class_id 
    WHERE $where_clause
    ORDER BY a.date DESC
";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$attendance_records = $stmt->fetchAll();

// Calculate statistics for filtered results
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

$filtered_percentage = $total_records > 0 ? calculateAttendancePercentage($present_count, $total_records) : 0;

include '../includes/header.php';
?>

<div class="row">
    <div class="col-lg-8">
        <div class="card shadow mb-4">
            <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
                <h6 class="m-0 font-weight-bold text-primary">Attendance Records</h6>
                <button class="btn btn-sm btn-outline-primary" onclick="exportToCSV()">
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

                <?php if ($attendance_records): ?>
                    <div class="table-responsive">
                        <table class="table table-bordered" id="attendanceTable">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Class</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($attendance_records as $record): ?>
                                    <tr>
                                        <td><?= formatDate($record['date']) ?></td>
                                        <td>
                                            <strong><?= htmlspecialchars($record['class_name']) ?></strong>
                                            <br><small class="text-muted"><?= $record['class_code'] ?></small>
                                        </td>
                                        <td>
                                            <span class="attendance-status status-<?= $record['status'] ?>">
                                                <?= ucfirst($record['status']) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <button class="btn btn-sm btn-outline-info" 
                                                    onclick="viewDetails(<?= $record['attendance_id'] ?>)">
                                                <i class="bi bi-eye"></i> Details
                                            </button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="text-center py-4">
                        <i class="bi bi-calendar-x fs-1 text-muted"></i>
                        <p class="text-muted mt-2">No attendance records found for the selected filters.</p>
                        <a href="attendance.php" class="btn btn-primary">Clear Filters</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <!-- Filtered Statistics -->
        <div class="card shadow mb-4">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">Filtered Statistics</h6>
            </div>
            <div class="card-body">
                <div class="row text-center">
                    <div class="col-6">
                        <h4 class="text-success"><?= $filtered_percentage ?>%</h4>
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
                    <a href="dashboard.php" class="btn btn-outline-primary">
                        <i class="bi bi-speedometer2 me-2"></i>Dashboard
                    </a>
                    <a href="profile.php" class="btn btn-outline-info">
                        <i class="bi bi-person me-2"></i>Profile
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Attendance Details Modal -->
<div class="modal fade" id="attendanceDetailsModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Attendance Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="attendanceDetailsContent">
                <!-- Content will be loaded here -->
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<script>
// Attendance chart
const ctx = document.getElementById('attendanceChart').getContext('2d');
const attendanceData = {
    present: <?= $present_count ?>,
    absent: <?= $absent_count ?>,
    late: <?= $late_count ?>,
    excused: <?= $excused_count ?>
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

function viewDetails(attendanceId) {
    // This would typically load details via AJAX
    // For now, we'll show a simple message
    document.getElementById('attendanceDetailsContent').innerHTML = `
        <p>Attendance ID: ${attendanceId}</p>
        <p>This feature would show detailed information about the attendance record.</p>
    `;
    new bootstrap.Modal(document.getElementById('attendanceDetailsModal')).show();
}

function exportToCSV() {
    const table = document.getElementById('attendanceTable');
    const rows = table.querySelectorAll('tbody tr');
    let csv = 'Date,Class,Status\n';
    
    rows.forEach(row => {
        const cells = row.querySelectorAll('td');
        const date = cells[0].textContent;
        const className = cells[1].querySelector('strong').textContent;
        const status = cells[2].textContent.trim();
        csv += `"${date}","${className}","${status}"\n`;
    });
    
    const blob = new Blob([csv], { type: 'text/csv' });
    const url = window.URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = 'attendance_records.csv';
    a.click();
    window.URL.revokeObjectURL(url);
}
</script>

<?php include '../includes/footer.php'; ?> 