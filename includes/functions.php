<?php
require_once 'config.php';

function generateClassCode() {
    $characters = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
    $code = '';
    for ($i = 0; $i < 6; $i++) {
        $code .= $characters[rand(0, strlen($characters) - 1)];
    }
    return $code;
}

function calculateAttendancePercentage($present, $total) {
    if ($total == 0) return 0;
    return round(($present / $total) * 100, 2);
}

function getAttendanceStatus($percentage) {
    if ($percentage >= 90) return 'success';
    if ($percentage >= 75) return 'warning';
    return 'danger';
}

function formatDate($date) {
    return date('M d, Y', strtotime($date));
}

function validateEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

function sanitizeInput($input) {
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}

function getAttendanceStats($class_id, $student_id = null) {
    global $pdo;
    
    $where_clause = "WHERE class_id = ?";
    $params = [$class_id];
    
    if ($student_id) {
        $where_clause .= " AND student_id = ?";
        $params[] = $student_id;
    }
    
    $sql = "SELECT 
                COUNT(*) as total_days,
                SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) as present_days,
                SUM(CASE WHEN status = 'absent' THEN 1 ELSE 0 END) as absent_days,
                SUM(CASE WHEN status = 'late' THEN 1 ELSE 0 END) as late_days,
                SUM(CASE WHEN status = 'excused' THEN 1 ELSE 0 END) as excused_days
            FROM attendance 
            $where_clause";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetch();
}

function getStudentAttendanceHistory($student_id, $class_id, $start_date = null, $end_date = null) {
    global $pdo;
    
    $sql = "SELECT a.*, c.class_name 
            FROM attendance a 
            JOIN classes c ON a.class_id = c.class_id 
            WHERE a.student_id = ? AND a.class_id = ?";
    $params = [$student_id, $class_id];
    
    if ($start_date) {
        $sql .= " AND a.date >= ?";
        $params[] = $start_date;
    }
    
    if ($end_date) {
        $sql .= " AND a.date <= ?";
        $params[] = $end_date;
    }
    
    $sql .= " ORDER BY a.date DESC";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function logAttendanceChange($attendance_id, $old_status, $new_status, $changed_by) {
    global $pdo;
    
    $stmt = $pdo->prepare("INSERT INTO attendance_audit (attendance_id, changed_by, old_status, new_status) VALUES (?, ?, ?, ?)");
    $stmt->execute([$attendance_id, $changed_by, $old_status, $new_status]);
}

function getEnrolledStudents($class_id) {
    global $pdo;
    
    $stmt = $pdo->prepare("
        SELECT u.user_id, u.full_name, u.email 
        FROM users u 
        JOIN enrollments e ON u.user_id = e.student_id 
        WHERE e.class_id = ? 
        ORDER BY u.full_name
    ");
    $stmt->execute([$class_id]);
    return $stmt->fetchAll();
}

function isStudentEnrolled($student_id, $class_id) {
    global $pdo;
    
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM enrollments WHERE student_id = ? AND class_id = ?");
    $stmt->execute([$student_id, $class_id]);
    return $stmt->fetchColumn() > 0;
}

function getTeacherClasses($teacher_id) {
    global $pdo;
    
    $stmt = $pdo->prepare("
        SELECT c.*, COUNT(e.student_id) as student_count 
        FROM classes c 
        LEFT JOIN enrollments e ON c.class_id = e.class_id 
        WHERE c.teacher_id = ? 
        GROUP BY c.class_id 
        ORDER BY c.created_at DESC
    ");
    $stmt->execute([$teacher_id]);
    return $stmt->fetchAll();
}

function getStudentClasses($student_id) {
    global $pdo;
    
    $stmt = $pdo->prepare("
        SELECT c.*, 
               COUNT(a.attendance_id) as total_days,
               SUM(CASE WHEN a.status = 'present' THEN 1 ELSE 0 END) as present_days
        FROM classes c 
        JOIN enrollments e ON c.class_id = e.class_id 
        LEFT JOIN attendance a ON c.class_id = a.class_id AND e.student_id = a.student_id
        WHERE e.student_id = ? 
        GROUP BY c.class_id 
        ORDER BY c.class_name
    ");
    $stmt->execute([$student_id]);
    return $stmt->fetchAll();
}
?> 