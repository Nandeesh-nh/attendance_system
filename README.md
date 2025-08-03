# Student Attendance Tracking System

A modern, web-based student attendance tracking system built with PHP, MySQL, HTML5, CSS3, and JavaScript. Features a responsive design with Bootstrap 5 and includes role-based access control for teachers and students.

## 🚀 Features

### For Teachers
- **Class Management**: Create, edit, and delete classes with unique class codes
- **Attendance Taking**: Mark attendance for entire classes with bulk actions
- **Student Management**: View and manage enrolled students
- **Reports & Analytics**: Generate detailed attendance reports and statistics
- **Audit Trail**: Track changes to attendance records with full audit logging

### For Students
- **Attendance Overview**: View attendance percentage for all enrolled classes
- **Detailed Records**: Access complete attendance history with filtering
- **Progress Tracking**: Monitor attendance trends and statistics
- **Data Export**: Export attendance records to CSV format

### System Features
- **Secure Authentication**: Password hashing and session management
- **Role-Based Access**: Separate interfaces for teachers and students
- **Responsive Design**: Works on desktop, tablet, and mobile devices
- **Modern UI**: Clean interface with Bootstrap 5 and custom styling
- **Real-time Updates**: Live attendance statistics and charts
- **Data Validation**: Input sanitization and validation

## 📋 Requirements

- PHP 7.4 or higher
- MySQL 5.7 or higher
- Web server (Apache/Nginx)
- Modern web browser

## 🛠️ Installation

### 1. Database Setup

1. Create a MySQL database:
```sql
CREATE DATABASE attendance_system;
```

2. Import the database schema:
```bash
mysql -u your_username -p attendance_system < database_setup.sql
```

### 2. Configuration

1. Edit `includes/config.php` and update database credentials:
```php
define('DB_HOST', 'localhost');
define('DB_USER', 'your_username');
define('DB_PASS', 'your_password');
define('DB_NAME', 'attendance_system');
```

2. Ensure your web server has write permissions for session management.

### 3. Web Server Setup

1. Place the project files in your web server directory
2. Configure your web server to serve the application
3. Access the application through your web browser

## 👥 Demo Accounts

The system comes with pre-configured demo accounts:

### Teachers
- **Username**: teacher1, **Password**: password123
- **Username**: teacher2, **Password**: password123

### Students
- **Username**: student1, **Password**: password123
- **Username**: student2, **Password**: password123

## 📁 File Structure

```
attendance-system/
│
├── assets/                 # Static assets (CSS, JS, images)
├── includes/              # Core PHP files
│   ├── config.php        # Database configuration
│   ├── auth.php          # Authentication functions
│   ├── functions.php     # Helper functions
│   ├── header.php        # Common header
│   └── footer.php        # Common footer
│
├── teacher/              # Teacher-specific pages
│   ├── dashboard.php     # Teacher dashboard
│   ├── classes.php       # Class management
│   ├── take_attendance.php
│   ├── view_attendance.php
│   └── reports.php
│
├── student/              # Student-specific pages
│   ├── dashboard.php     # Student dashboard
│   ├── attendance.php    # Attendance records
│   └── profile.php
│
├── auth/                 # Authentication pages
│   ├── login.php
│   ├── register.php
│   └── logout.php
│
├── database_setup.sql    # Database schema and sample data
├── index.php            # Landing page
└── README.md           # This file
```

## 🔧 Usage

### For Teachers

1. **Login** with teacher credentials
2. **Create Classes** in the "My Classes" section
3. **Take Attendance** by selecting a class and marking student status
4. **View Reports** to analyze attendance patterns
5. **Manage Students** by enrolling them in classes

### For Students

1. **Login** with student credentials
2. **View Dashboard** to see attendance overview
3. **Check Attendance** for detailed records
4. **Filter Records** by date range or class
5. **Export Data** for personal records

## 🎨 Customization

### Styling
- Modify CSS in `includes/header.php` for custom styling
- Update Bootstrap theme colors in the CSS variables
- Customize the gradient backgrounds and button styles

### Features
- Add new attendance statuses in the database schema
- Implement email notifications for low attendance
- Add calendar integration for scheduling
- Create API endpoints for mobile app integration

## 🔒 Security Features

- **Password Hashing**: Uses PHP's `password_hash()` with bcrypt
- **SQL Injection Prevention**: Prepared statements for all database queries
- **XSS Protection**: Input sanitization and output escaping
- **CSRF Protection**: Token-based form validation
- **Session Management**: Secure session handling with timeout
- **Role-Based Access**: Strict access control for different user types

## 📊 Database Schema

The system uses the following main tables:

- **users**: User accounts and authentication
- **classes**: Class information and teacher assignments
- **enrollments**: Student-class relationships
- **attendance**: Daily attendance records
- **attendance_audit**: Change tracking for attendance records

## 🚀 Performance Optimization

- Database indexes on frequently queried columns
- Efficient SQL queries with proper joins
- Responsive design for mobile devices
- Optimized CSS and JavaScript loading

## 🔧 Troubleshooting

### Common Issues

1. **Database Connection Error**
   - Verify database credentials in `config.php`
   - Ensure MySQL service is running
   - Check database permissions

2. **Session Issues**
   - Verify web server write permissions
   - Check PHP session configuration
   - Clear browser cookies if needed

3. **Page Not Found**
   - Verify web server configuration
   - Check file permissions
   - Ensure proper URL routing

## 🤝 Contributing

1. Fork the repository
2. Create a feature branch
3. Make your changes
4. Test thoroughly
5. Submit a pull request

## 📄 License

This project is open source and available under the MIT License.

## 📞 Support

For support or questions:
- Create an issue in the repository
- Check the troubleshooting section
- Review the code comments for implementation details

## 🔄 Updates

### Version 1.0.0
- Initial release with core attendance tracking features
- Teacher and student dashboards
- Basic reporting and analytics
- Responsive design with Bootstrap 5

---

**Built with ❤️ using modern web technologies** 