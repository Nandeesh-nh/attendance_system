<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';

// Redirect if already logged in
if (isLoggedIn()) {
    if ($_SESSION['role'] === 'teacher') {
        header("Location: teacher/dashboard.php");
    } else {
        header("Location: student/dashboard.php");
    }
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Attendance System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
        }
        
        .hero-section {
            padding: 4rem 0;
            color: white;
        }
        
        .feature-card {
            background: white;
            border-radius: 1rem;
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15);
            transition: transform 0.3s ease;
        }
        
        .feature-card:hover {
            transform: translateY(-5px);
        }
        
        .feature-icon {
            font-size: 3rem;
            color: #667eea;
            margin-bottom: 1rem;
        }
        
        .cta-section {
            background: rgba(255, 255, 255, 0.1);
            border-radius: 1rem;
            padding: 3rem;
            margin: 2rem 0;
        }
        
        .btn-custom {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            border-radius: 0.5rem;
            padding: 0.75rem 2rem;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        
        .btn-custom:hover {
            transform: translateY(-2px);
            box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15);
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container">
            <a class="navbar-brand" href="#">
                <i class="bi bi-calendar-check me-2"></i>
                Attendance System
            </a>
            <div class="navbar-nav ms-auto">
                <a class="nav-link" href="auth/login.php">Login</a>
                <a class="nav-link" href="auth/register.php">Register</a>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <section class="hero-section">
        <div class="container text-center">
            <h1 class="display-4 fw-bold mb-4">
                Modern Student Attendance Tracking
            </h1>
            <p class="lead mb-4">
                Streamline attendance management with our comprehensive web-based system. 
                Perfect for teachers and students alike.
            </p>
            <div class="d-flex justify-content-center gap-3">
                <a href="auth/login.php" class="btn btn-custom btn-lg">
                    <i class="bi bi-box-arrow-in-right me-2"></i>Get Started
                </a>
                <a href="#features" class="btn btn-outline-light btn-lg">
                    <i class="bi bi-info-circle me-2"></i>Learn More
                </a>
            </div>
        </div>
    </section>

    <!-- Features Section -->
    <section id="features" class="py-5">
        <div class="container">
            <div class="row">
                <div class="col-lg-4">
                    <div class="feature-card text-center">
                        <div class="feature-icon">
                            <i class="bi bi-person-check"></i>
                        </div>
                        <h4>For Teachers</h4>
                        <p class="text-muted">
                            Create classes, take attendance, generate reports, and manage student enrollment with ease.
                        </p>
                        <ul class="list-unstyled text-start">
                            <li><i class="bi bi-check text-success me-2"></i>Create and manage classes</li>
                            <li><i class="bi bi-check text-success me-2"></i>Take attendance quickly</li>
                            <li><i class="bi bi-check text-success me-2"></i>Generate detailed reports</li>
                            <li><i class="bi bi-check text-success me-2"></i>Track student progress</li>
                        </ul>
                    </div>
                </div>
                
                <div class="col-lg-4">
                    <div class="feature-card text-center">
                        <div class="feature-icon">
                            <i class="bi bi-graph-up"></i>
                        </div>
                        <h4>For Students</h4>
                        <p class="text-muted">
                            View your attendance records, track your progress, and stay informed about your attendance status.
                        </p>
                        <ul class="list-unstyled text-start">
                            <li><i class="bi bi-check text-success me-2"></i>View attendance history</li>
                            <li><i class="bi bi-check text-success me-2"></i>Track attendance percentage</li>
                            <li><i class="bi bi-check text-success me-2"></i>Filter by date range</li>
                            <li><i class="bi bi-check text-success me-2"></i>Export attendance data</li>
                        </ul>
                    </div>
                </div>
                
                <div class="col-lg-4">
                    <div class="feature-card text-center">
                        <div class="feature-icon">
                            <i class="bi bi-shield-check"></i>
                        </div>
                        <h4>Security & Features</h4>
                        <p class="text-muted">
                            Built with modern security practices and user-friendly features for the best experience.
                        </p>
                        <ul class="list-unstyled text-start">
                            <li><i class="bi bi-check text-success me-2"></i>Secure authentication</li>
                            <li><i class="bi bi-check text-success me-2"></i>Role-based access control</li>
                            <li><i class="bi bi-check text-success me-2"></i>Responsive design</li>
                            <li><i class="bi bi-check text-success me-2"></i>Real-time updates</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- CTA Section -->
    <section class="cta-section">
        <div class="container text-center">
            <h2 class="text-white mb-4">Ready to Get Started?</h2>
            <p class="text-white-50 mb-4">
                Join thousands of teachers and students who trust our attendance system.
            </p>
            <div class="d-flex justify-content-center gap-3">
                <a href="auth/register.php" class="btn btn-custom btn-lg">
                    <i class="bi bi-person-plus me-2"></i>Create Account
                </a>
                <a href="auth/login.php" class="btn btn-outline-light btn-lg">
                    <i class="bi bi-box-arrow-in-right me-2"></i>Sign In
                </a>
            </div>
        </div>
    </section>

    <!-- Demo Credentials -->
    <section class="py-5">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-8">
                    <div class="card">
                        <div class="card-header">
                            <h5 class="mb-0"><i class="bi bi-info-circle me-2"></i>Demo Credentials</h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6">
                                    <h6>Teachers:</h6>
                                    <ul class="list-unstyled">
                                        <li><strong>Username:</strong> teacher1</li>
                                        <li><strong>Password:</strong> password123</li>
                                        <li><strong>Username:</strong> teacher2</li>
                                        <li><strong>Password:</strong> password123</li>
                                    </ul>
                                </div>
                                <div class="col-md-6">
                                    <h6>Students:</h6>
                                    <ul class="list-unstyled">
                                        <li><strong>Username:</strong> student1</li>
                                        <li><strong>Password:</strong> password123</li>
                                        <li><strong>Username:</strong> student2</li>
                                        <li><strong>Password:</strong> password123</li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="bg-dark text-white py-4">
        <div class="container text-center">
            <p class="mb-0">&copy; 2024 Student Attendance System. All rights reserved.</p>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html> 