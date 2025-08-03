<?php
// Simple database connection test
require_once 'includes/config.php';

try {
    // Test the connection
    $stmt = $pdo->query("SELECT COUNT(*) as user_count FROM users");
    $result = $stmt->fetch();
    
    echo "<h2>✅ Database Connection Successful!</h2>";
    echo "<p>Connected to database: " . DB_NAME . "</p>";
    echo "<p>Total users in database: " . $result['user_count'] . "</p>";
    
    // Test if tables exist
    $tables = ['users', 'classes', 'enrollments', 'attendance', 'attendance_audit'];
    echo "<h3>Database Tables:</h3><ul>";
    
    foreach ($tables as $table) {
        $stmt = $pdo->query("SHOW TABLES LIKE '$table'");
        if ($stmt->rowCount() > 0) {
            echo "<li>✅ $table - <span style='color: green;'>Exists</span></li>";
        } else {
            echo "<li>❌ $table - <span style='color: red;'>Missing</span></li>";
        }
    }
    echo "</ul>";
    
    echo "<p><a href='index.php'>Go to Attendance System</a></p>";
    
} catch (PDOException $e) {
    echo "<h2>❌ Database Connection Failed!</h2>";
    echo "<p>Error: " . $e->getMessage() . "</p>";
    echo "<p>Please check your database configuration in includes/config.php</p>";
}
?> 