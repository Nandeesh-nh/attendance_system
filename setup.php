<?php
// Setup script for Student Attendance System
// This script helps configure the database connection and test the setup

$config_file = 'includes/config.php';
$setup_complete = false;
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $db_host = trim($_POST['db_host'] ?? '');
    $db_user = trim($_POST['db_user'] ?? '');
    $db_pass = $_POST['db_pass'] ?? '';
    $db_name = trim($_POST['db_name'] ?? '');
    
    // Validate inputs
    if (empty($db_host) || empty($db_user) || empty($db_name)) {
        $errors[] = 'Database host, username, and database name are required.';
    } else {
        // Test database connection
        try {
            $pdo = new PDO("mysql:host=$db_host;dbname=$db_name", $db_user, $db_pass);
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            
            // Test if tables exist
            $stmt = $pdo->query("SHOW TABLES LIKE 'users'");
            if ($stmt->rowCount() == 0) {
                // Import database schema
                $sql_file = 'database_setup.sql';
                if (file_exists($sql_file)) {
                    $sql = file_get_contents($sql_file);
                    $pdo->exec($sql);
                    $setup_complete = true;
                } else {
                    $errors[] = 'Database setup file not found.';
                }
            } else {
                $setup_complete = true;
            }
            
            // Update config file
            if ($setup_complete) {
                $config_content = "<?php
// Database configuration
define('DB_HOST', '" . addslashes($db_host) . "');
define('DB_USER', '" . addslashes($db_user) . "');
define('DB_PASS', '" . addslashes($db_pass) . "');
define('DB_NAME', '" . addslashes($db_name) . "');

// Create connection
try {
    \$pdo = new PDO(\"mysql:host=\".DB_HOST.\";dbname=\".DB_NAME, DB_USER, DB_PASS);
    \$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException \$e) {
    die(\"Connection failed: \" . \$e->getMessage());
}

// Start session
if(session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Set timezone
date_default_timezone_set('UTC');
?>";
                
                if (file_put_contents($config_file, $config_content)) {
                    $setup_complete = true;
                } else {
                    $errors[] = 'Could not write to config file. Please check permissions.';
                }
            }
            
        } catch (PDOException $e) {
            $errors[] = 'Database connection failed: ' . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Setup - Student Attendance System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem 0;
        }
        
        .setup-card {
            background: white;
            border-radius: 1rem;
            box-shadow: 0 1rem 3rem rgba(0, 0, 0, 0.175);
            overflow: hidden;
            max-width: 600px;
            width: 100%;
        }
        
        .setup-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 2rem;
            text-align: center;
        }
        
        .setup-body {
            padding: 2rem;
        }
        
        .form-control {
            border-radius: 0.5rem;
            border: 2px solid #e9ecef;
            padding: 0.75rem 1rem;
            transition: all 0.3s ease;
        }
        
        .form-control:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
        }
        
        .btn-setup {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            border-radius: 0.5rem;
            padding: 0.75rem 2rem;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        
        .btn-setup:hover {
            transform: translateY(-2px);
            box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15);
        }
    </style>
</head>
<body>
    <div class="setup-card">
        <div class="setup-header">
            <h2><i class="bi bi-gear me-2"></i>System Setup</h2>
            <p class="mb-0">Student Attendance System Configuration</p>
        </div>
        
        <div class="setup-body">
            <?php if ($setup_complete): ?>
                <div class="alert alert-success" role="alert">
                    <i class="bi bi-check-circle me-2"></i>
                    <strong>Setup Complete!</strong> Your attendance system has been configured successfully.
                </div>
                
                <div class="text-center">
                    <h5 class="mb-3">What's Next?</h5>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="card mb-3">
                                <div class="card-body">
                                    <h6>Demo Accounts</h6>
                                    <p class="small text-muted">Use these accounts to test the system:</p>
                                    <ul class="list-unstyled small">
                                        <li><strong>Teachers:</strong> teacher1/password123</li>
                                        <li><strong>Students:</strong> student1/password123</li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="card mb-3">
                                <div class="card-body">
                                    <h6>Quick Start</h6>
                                    <p class="small text-muted">Get started with the system:</p>
                                    <a href="index.php" class="btn btn-primary btn-sm">
                                        <i class="bi bi-arrow-right me-1"></i>Go to Homepage
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="mt-3">
                        <a href="index.php" class="btn btn-setup">
                            <i class="bi bi-house me-2"></i>Go to Homepage
                        </a>
                    </div>
                </div>
                
            <?php else: ?>
                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger" role="alert">
                        <i class="bi bi-exclamation-triangle me-2"></i>
                        <strong>Setup Errors:</strong>
                        <ul class="mb-0 mt-2">
                            <?php foreach ($errors as $error): ?>
                                <li><?= htmlspecialchars($error) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>
                
                <form method="POST">
                    <div class="mb-3">
                        <label for="db_host" class="form-label">Database Host</label>
                        <input type="text" class="form-control" id="db_host" name="db_host" 
                               value="<?= htmlspecialchars($_POST['db_host'] ?? 'localhost') ?>" required>
                        <div class="form-text">Usually 'localhost' or '127.0.0.1'</div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="db_user" class="form-label">Database Username</label>
                        <input type="text" class="form-control" id="db_user" name="db_user" 
                               value="<?= htmlspecialchars($_POST['db_user'] ?? '') ?>" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="db_pass" class="form-label">Database Password</label>
                        <input type="password" class="form-control" id="db_pass" name="db_pass" 
                               value="<?= htmlspecialchars($_POST['db_pass'] ?? '') ?>">
                        <div class="form-text">Leave empty if no password is set</div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="db_name" class="form-label">Database Name</label>
                        <input type="text" class="form-control" id="db_name" name="db_name" 
                               value="<?= htmlspecialchars($_POST['db_name'] ?? 'attendance_system') ?>" required>
                        <div class="form-text">The database will be created if it doesn't exist</div>
                    </div>
                    
                    <div class="d-grid">
                        <button type="submit" class="btn btn-setup">
                            <i class="bi bi-gear me-2"></i>Run Setup
                        </button>
                    </div>
                </form>
                
                <div class="mt-4">
                    <h6>Requirements:</h6>
                    <ul class="small text-muted">
                        <li>PHP 7.4 or higher</li>
                        <li>MySQL 5.7 or higher</li>
                        <li>Web server (Apache/Nginx)</li>
                        <li>Write permissions for config file</li>
                    </ul>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html> 