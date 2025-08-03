-- Create database
CREATE DATABASE IF NOT EXISTS attendance_system;
USE attendance_system;

-- Users table
CREATE TABLE users (
    user_id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    role ENUM('teacher', 'student') NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Classes table
CREATE TABLE classes (
    class_id INT AUTO_INCREMENT PRIMARY KEY,
    teacher_id INT NOT NULL,
    class_name VARCHAR(100) NOT NULL,
    class_code VARCHAR(20) UNIQUE NOT NULL,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (teacher_id) REFERENCES users(user_id) ON DELETE CASCADE
);

-- Class enrollments
CREATE TABLE enrollments (
    enrollment_id INT AUTO_INCREMENT PRIMARY KEY,
    class_id INT NOT NULL,
    student_id INT NOT NULL,
    enrolled_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (class_id) REFERENCES classes(class_id) ON DELETE CASCADE,
    FOREIGN KEY (student_id) REFERENCES users(user_id) ON DELETE CASCADE,
    UNIQUE KEY (class_id, student_id)
);

-- Attendance records
CREATE TABLE attendance (
    attendance_id INT AUTO_INCREMENT PRIMARY KEY,
    class_id INT NOT NULL,
    student_id INT NOT NULL,
    date DATE NOT NULL,
    status ENUM('present', 'absent', 'late', 'excused') NOT NULL,
    recorded_by INT NOT NULL,
    recorded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (class_id) REFERENCES classes(class_id) ON DELETE CASCADE,
    FOREIGN KEY (student_id) REFERENCES users(user_id) ON DELETE CASCADE,
    FOREIGN KEY (recorded_by) REFERENCES users(user_id) ON DELETE CASCADE,
    UNIQUE KEY (class_id, student_id, date)
);

-- Attendance audit log
CREATE TABLE attendance_audit (
    audit_id INT AUTO_INCREMENT PRIMARY KEY,
    attendance_id INT NOT NULL,
    changed_by INT NOT NULL,
    old_status ENUM('present', 'absent', 'late', 'excused'),
    new_status ENUM('present', 'absent', 'late', 'excused'),
    changed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (attendance_id) REFERENCES attendance(attendance_id) ON DELETE CASCADE,
    FOREIGN KEY (changed_by) REFERENCES users(user_id) ON DELETE CASCADE
);

-- Insert sample data
-- Sample teachers (password: password123)
INSERT INTO users (username, password, email, role, full_name) VALUES
-- Teachers
('teacher1', '$2y$10$QLNxsdx8CsLIG.EfJ4qDVO6n/i3BPsiTmpkcz7CCx6MNDSSstEqsG', 't1@school.com', 'teacher', 'John Smith'),
('teacher2', '$2y$10$QLNxsdx8CsLIG.EfJ4qDVO6n/i3BPsiTmpkcz7CCx6MNDSSstEqsG', 't2@school.com', 'teacher', 'Sarah Johnson'),
('teacher3', '$2y$10$QLNxsdx8CsLIG.EfJ4qDVO6n/i3BPsiTmpkcz7CCx6MNDSSstEqsG', 't3@school.com', 'teacher', 'Mike Green'),
('teacher4', '$2y$10$QLNxsdx8CsLIG.EfJ4qDVO6n/i3BPsiTmpkcz7CCx6MNDSSstEqsG', 't4@school.com', 'teacher', 'Linda White'),
('teacher5', '$2y$10$QLNxsdx8CsLIG.EfJ4qDVO6n/i3BPsiTmpkcz7CCx6MNDSSstEqsG', 't5@school.com', 'teacher', 'Robert Black'),

-- Students
('student1', '$2y$10$QLNxsdx8CsLIG.EfJ4qDVO6n/i3BPsiTmpkcz7CCx6MNDSSstEqsG', 's1@school.com', 'student', 'Alice Brown'),
('student2', '$2y$10$QLNxsdx8CsLIG.EfJ4qDVO6n/i3BPsiTmpkcz7CCx6MNDSSstEqsG', 's2@school.com', 'student', 'Bob Wilson'),
('student3', '$2y$10$QLNxsdx8CsLIG.EfJ4qDVO6n/i3BPsiTmpkcz7CCx6MNDSSstEqsG', 's3@school.com', 'student', 'Charlie Davis'),
('student4', '$2y$10$QLNxsdx8CsLIG.EfJ4qDVO6n/i3BPsiTmpkcz7CCx6MNDSSstEqsG', 's4@school.com', 'student', 'Diana Miller'),
('student5', '$2y$10$QLNxsdx8CsLIG.EfJ4qDVO6n/i3BPsiTmpkcz7CCx6MNDSSstEqsG', 's5@school.com', 'student', 'Eve Garcia'),
('student6', '$2y$10$QLNxsdx8CsLIG.EfJ4qDVO6n/i3BPsiTmpkcz7CCx6MNDSSstEqsG', 's6@school.com', 'student', 'Frank Adams'),
('student7', '$2y$10$QLNxsdx8CsLIG.EfJ4qDVO6n/i3BPsiTmpkcz7CCx6MNDSSstEqsG', 's7@school.com', 'student', 'Grace Lee'),
('student8', '$2y$10$QLNxsdx8CsLIG.EfJ4qDVO6n/i3BPsiTmpkcz7CCx6MNDSSstEqsG', 's8@school.com', 'student', 'Henry Clark'),
('student9', '$2y$10$QLNxsdx8CsLIG.EfJ4qDVO6n/i3BPsiTmpkcz7CCx6MNDSSstEqsG', 's9@school.com', 'student', 'Ivy Scott'),
('student10','$2y$10$QLNxsdx8CsLIG.EfJ4qDVO6n/i3BPsiTmpkcz7CCx6MNDSSstEqsG', 's10@school.com','student','Jake Young');

-- Sample classes
INSERT INTO classes (teacher_id, class_name, class_code, description) VALUES
(1, 'Mathematics 101', 'MATH101', 'Basic Algebra'),
(1, 'Geometry Basics', 'GEO101', 'Geometry Introduction'),
(2, 'English Literature', 'ENG101', 'Shakespeare and More'),
(2, 'Creative Writing', 'WRIT101', 'Imaginative writing'),
(3, 'Physics Fundamentals', 'PHY101', 'Newton and motion'),
(3, 'Advanced Physics', 'PHY201', 'Kinematics and Dynamics'),
(4, 'World History', 'HIS101', 'Ancient to Modern'),
(4, 'Modern Civics', 'CIV101', 'Government structures'),
(5, 'Computer Basics', 'CS101', 'Intro to Computing'),
(5, 'Web Development', 'WEB101', 'HTML, CSS, JS');


-- Sample enrollments
INSERT INTO enrollments (class_id, student_id) VALUES
(1, 6), (1, 7), (1, 8), (1, 9), (1, 10),
(2, 1), (2, 2), (2, 3), (2, 4), (2, 5),
(3, 1), (3, 3), (3, 6), (3, 7), (3, 9),
(4, 2), (4, 4), (4, 5), (4, 8), (4, 10),
(5, 1), (5, 2), (5, 6), (5, 9), (5, 10),
(6, 3), (6, 5), (6, 7), (6, 8), (6, 10),
(7, 1), (7, 4), (7, 5), (7, 9), (7, 10),
(8, 2), (8, 3), (8, 6), (8, 7), (8, 10),
(9, 1), (9, 2), (9, 3), (9, 4), (9, 5),
(10,6), (10,7), (10,8), (10,9), (10,10);


INSERT INTO attendance (class_id, student_id, date, status, recorded_by) VALUES
(1, 6, CURDATE() - INTERVAL 1 DAY, 'present', 1),
(1, 7, CURDATE() - INTERVAL 1 DAY, 'late', 1),
(1, 8, CURDATE() - INTERVAL 1 DAY, 'absent', 1),
(2, 1, CURDATE() - INTERVAL 1 DAY, 'present', 1),
(2, 2, CURDATE() - INTERVAL 1 DAY, 'excused', 1),
(3, 3, CURDATE() - INTERVAL 2 DAY, 'present', 2),
(3, 6, CURDATE() - INTERVAL 2 DAY, 'absent', 2),
(5, 9, CURDATE() - INTERVAL 3 DAY, 'present', 5),
(6, 3, CURDATE() - INTERVAL 3 DAY, 'late', 3),
(10,10, CURDATE() - INTERVAL 1 DAY, 'present', 5);


-- Create indexes for better performance
CREATE INDEX idx_attendance_class_date ON attendance(class_id, date);
CREATE INDEX idx_attendance_student_date ON attendance(student_id, date);
CREATE INDEX idx_enrollments_class ON enrollments(class_id);
CREATE INDEX idx_enrollments_student ON enrollments(student_id);
CREATE INDEX idx_classes_teacher ON classes(teacher_id); 